<?php

namespace App\Http\Controllers;

use App\Models\PrintInvoice;
use App\Models\PrintInvoiceItem;
use App\Models\PrintMaterial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PrintMachineController extends Controller
{
    public function index(): View
    {
        $breadcrumbs = [
            ['link' => '/', 'name' => 'الرئيسية'],
            ['name' => 'ماكينات الطباعة'],
        ];

        return view('content.apps.print-machines', [
            'breadcrumbs' => $breadcrumbs,
            'initialOrders' => $this->getActiveOrders(),
        ]);
    }

    public function list(): JsonResponse
    {
        return response()->json([
            'orders' => $this->getActiveOrders(),
        ]);
    }

    public function toggleConfirm(PrintInvoiceItem $item): JsonResponse
    {
        $item->update(['is_confirmed' => ! $item->is_confirmed]);

        return response()->json([
            'orders' => $this->getActiveOrders(),
        ]);
    }

    public function toggleItemStatus(PrintInvoiceItem $item): JsonResponse
    {
        $nextStatus = $item->status === 'completed' ? 'pending' : 'completed';
        $item->update(['status' => $nextStatus]);

        return response()->json([
            'orders' => $this->getActiveOrders(),
        ]);
    }

    public function updateItemQuantity(Request $request, PrintInvoiceItem $item): JsonResponse
    {
        $validated = $request->validate([
            'quantity' => ['required', 'integer', 'min:1'],
        ]);

        DB::transaction(function () use ($item, $validated) {
            $this->recalculateItemAndInvoice($item, (int) $validated['quantity'], (float) $item->press_cost);
        });

        return response()->json([
            'orders' => $this->getActiveOrders(),
        ]);
    }

    public function toggleItemPress(PrintInvoiceItem $item): JsonResponse
    {
        $nextPressCost = (float) $item->press_cost > 0
            ? 0.0
            : $this->resolvePressCostForItem($item);

        DB::transaction(function () use ($item, $nextPressCost) {
            $this->recalculateItemAndInvoice($item, (int) $item->quantity, $nextPressCost);
        });

        return response()->json([
            'orders' => $this->getActiveOrders(),
        ]);
    }

    public function confirmAll(PrintInvoice $invoice): JsonResponse
    {
        $invoice->items()->update(['is_confirmed' => true]);

        return response()->json([
            'orders' => $this->getActiveOrders(),
        ]);
    }

    public function startPrinting(PrintInvoice $invoice): JsonResponse
    {
        if ($invoice->status === 'in_queue') {
            $invoice->update([
                'status' => 'printing',
                'started_at' => now(),
            ]);
        }

        return response()->json([
            'orders' => $this->getActiveOrders(),
        ]);
    }

    public function completePrinting(PrintInvoice $invoice): JsonResponse
    {
        if (in_array($invoice->status, ['in_queue', 'printing'], true)) {
            $invoice->update([
                'status' => 'completed',
                'completed_at' => now(),
            ]);
        }

        return response()->json([
            'orders' => $this->getActiveOrders(),
        ]);
    }

    private function recalculateItemAndInvoice(PrintInvoiceItem $item, int $quantity, float $pressCost): void
    {
        $unitTotal = round((float) $item->print_with_waste + $pressCost, 2);
        $grandTotal = round($unitTotal * $quantity, 2);

        $item->update([
            'quantity' => $quantity,
            'press_cost' => $pressCost,
            'unit_total' => $unitTotal,
            'grand_total' => $grandTotal,
        ]);

        if ($item->invoice) {
            $sum = $item->invoice->items()->sum('grand_total');
            $item->invoice->update(['total' => $sum]);
        }
    }

    private function resolvePressCostForItem(PrintInvoiceItem $item): float
    {
        $material = PrintMaterial::with('setting')->where('name', $item->print_type)->first();
        $setting = $material?->setting;

        if ($setting) {
            $metricValue = $setting->press_condition_type === 'maxSide'
                ? max((float) $item->length, (float) $item->width)
                : (float) $item->piece_area;

            return $metricValue > (float) $setting->press_threshold
                ? (float) $setting->press_price_above
                : (float) $setting->press_price_below;
        }

        return ((float) $item->piece_area > 250) ? 15.0 : 1.0;
    }

    private function getActiveOrders()
    {
        return PrintInvoice::with(['customer', 'items'])
            ->whereIn('status', ['in_queue', 'printing'])
            ->whereHas('items', function ($query) {
                $query->where('status', '!=', 'completed');
            })
            ->orderByRaw("FIELD(status, 'printing', 'in_queue')")
            ->orderBy('id')
            ->get();
    }
}
