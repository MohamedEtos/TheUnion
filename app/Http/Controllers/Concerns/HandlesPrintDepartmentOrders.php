<?php

namespace App\Http\Controllers\Concerns;

use App\Models\PrintInvoice;
use App\Models\PrintInvoiceItem;
use App\Models\PrintMaterial;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

trait HandlesPrintDepartmentOrders
{
    abstract protected function departmentKey(): string;

    abstract protected function applyDepartmentFilter(Builder|HasMany $query): void;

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
        DB::transaction(function () use ($item) {
            $nextStatus = $item->status === 'completed' ? 'pending' : 'completed';
            $item->update(['status' => $nextStatus]);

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
        $query = $invoice->items();
        $this->applyDepartmentFilter($query);
        $query->update(['is_confirmed' => true]);

        return response()->json([
            'orders' => $this->getActiveOrders(),
        ]);
    }

    public function startPrinting(PrintInvoice $invoice): JsonResponse
    {
        DB::transaction(function () use ($invoice) {
            $query = $invoice->items()->where('status', 'pending');
            $this->applyDepartmentFilter($query);
            $query->update(['status' => 'printing']);

            if ($invoice->status === 'in_queue') {
                $invoice->update([
                    'status' => 'printing',
                    'started_at' => now(),
                ]);
            }
        });

        return response()->json([
            'orders' => $this->getActiveOrders(),
        ]);
    }

    public function completePrinting(PrintInvoice $invoice): JsonResponse
    {
        if (in_array($invoice->status, ['in_queue', 'printing'], true)) {
            $hasIncompleteItems = $invoice->items()
                ->where('status', '!=', 'completed')
                ->exists();

            if (! $hasIncompleteItems) {
                $invoice->update([
                    'status' => 'completed',
                    'completed_at' => now(),
                ]);
            }
        }

        return response()->json([
            'orders' => $this->getActiveOrders(),
        ]);
    }

    protected function recalculateItemAndInvoice(PrintInvoiceItem $item, int $quantity, float $pressCost): void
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

    protected function resolvePressCostForItem(PrintInvoiceItem $item): float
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

    protected function getActiveOrders()
    {
        return PrintInvoice::with([
            'customer',
            'items' => function ($query) {
                $this->applyDepartmentFilter($query);
                $query->orderBy('id');
            },
        ])
            ->whereIn('status', ['in_queue', 'printing'])
            ->whereHas('items', function ($query) {
                $this->applyDepartmentFilter($query);
                $query->where('status', '!=', 'completed');
            })
            ->orderByRaw("FIELD(status, 'printing', 'in_queue')")
            ->orderBy('id')
            ->get();
    }
}
