<?php

namespace App\Http\Controllers;

use App\Models\PrintInvoice;
use App\Models\PrintInvoiceItem;
use Illuminate\Http\JsonResponse;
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
