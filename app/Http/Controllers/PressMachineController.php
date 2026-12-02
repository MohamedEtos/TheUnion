<?php

namespace App\Http\Controllers;

use App\Models\PrintInvoice;
use App\Models\PrintInvoiceItem;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class PressMachineController extends Controller
{
    public function index(): View
    {
        $breadcrumbs = [
            ['link' => '/', 'name' => 'الرئيسية'],
            ['name' => 'قسم الكبس - ماكينات الطباعة'],
        ];

        return view('content.apps.press-machines', [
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

    public function startPressing(PrintInvoice $invoice): JsonResponse
    {
        $hasUnprintedItems = $invoice->items()
            ->where('press_cost', '>', 0)
            ->where('status', '!=', 'completed')
            ->exists();

        if ($hasUnprintedItems) {
            return response()->json([
                'message' => 'يجب انتهاء مراحل الطباعة أولاً قبل بدء الكبس.',
            ], 422);
        }

        DB::transaction(function () use ($invoice) {
            $invoice->items()
                ->where('press_cost', '>', 0)
                ->where('press_status', 'pending')
                ->update(['press_status' => 'pressing']);

            if ($invoice->status === 'in_queue') {
                $invoice->update([
                    'status' => 'printing',
                    'started_at' => $invoice->started_at ?? now(),
                ]);
            }
        });

        return response()->json([
            'orders' => $this->getActiveOrders(),
        ]);
    }

    public function toggleItemPressStatus(PrintInvoiceItem $item): JsonResponse
    {
        if ($item->press_status !== 'completed' && $item->status !== 'completed') {
            return response()->json([
                'message' => 'يجب انتهاء الطباعة أولاً قبل تأكيد الكبس.',
            ], 422);
        }

        DB::transaction(function () use ($item) {
            $nextStatus = $item->press_status === 'completed' ? 'pending' : 'completed';
            $item->update(['press_status' => $nextStatus]);

            $invoice = $item->invoice;
            if ($invoice) {
                $hasIncompleteItems = $invoice->items()
                    ->where(function ($q) {
                        $q->where('status', '!=', 'completed')
                            ->orWhere(function ($q2) {
                                $q2->where('press_cost', '>', 0)
                                    ->where('press_status', '!=', 'completed');
                            });
                    })
                    ->exists();

                if (! $hasIncompleteItems) {
                    $invoice->update([
                        'status' => 'completed',
                        'completed_at' => now(),
                    ]);
                } elseif ($invoice->status === 'completed') {
                    $invoice->update([
                        'status' => $invoice->started_at ? 'printing' : 'in_queue',
                        'completed_at' => null,
                    ]);
                }
            }
        });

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
            $quantity = (int) $validated['quantity'];
            $unitTotal = round((float) $item->print_with_waste + (float) $item->press_cost, 2);
            $grandTotal = round($unitTotal * $quantity, 2);

            $item->update([
                'quantity' => $quantity,
                'unit_total' => $unitTotal,
                'grand_total' => $grandTotal,
            ]);

            if ($item->invoice) {
                $sum = $item->invoice->items()->sum('grand_total');
                $item->invoice->update(['total' => $sum]);
            }
        });

        return response()->json([
            'orders' => $this->getActiveOrders(),
        ]);
    }

    private function getActiveOrders()
    {
        return PrintInvoice::with([
            'customer',
            'items' => function ($query) {
                $query->where('press_cost', '>', 0)->orderBy('id');
            },
        ])
            ->whereIn('status', ['in_queue', 'printing', 'completed'])
            ->whereHas('items', function ($query) {
                $query->where('press_cost', '>', 0)
                    ->where('press_status', '!=', 'completed');
            })
            ->orderByDesc('operation_number')
            ->get();
    }
}
