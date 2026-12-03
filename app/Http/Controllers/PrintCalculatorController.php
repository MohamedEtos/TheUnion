<?php

namespace App\Http\Controllers;

use App\Models\Customer;
use App\Models\PrintInvoice;
use App\Models\PrintInvoiceItem;
use App\Models\PrintMaterial;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

class PrintCalculatorController extends Controller
{
    private const DEFAULT_MATERIALS = [
        ['name' => 'DTF', 'meter_price' => 200, 'paper_width' => 60],
        ['name' => 'فينيل', 'meter_price' => 250, 'paper_width' => 60],
        ['name' => 'فوم', 'meter_price' => 300, 'paper_width' => 60],
        ['name' => 'ربر', 'meter_price' => 280, 'paper_width' => 60],
        ['name' => 'سبليميشن', 'meter_price' => 150, 'paper_width' => 60],
        ['name' => 'UV', 'meter_price' => 350, 'paper_width' => 60],
    ];

    public function index(): View
    {
        $this->ensureDefaultMaterials();
        $draft = $this->getOrCreateDraft();

        $breadcrumbs = [
            ['link' => '/', 'name' => 'الرئيسية'],
            ['name' => 'حاسبة تكلفة الطباعة'],
        ];

        return view('content.apps.print-calculator', [
            'breadcrumbs' => $breadcrumbs,
            'initialState' => $this->buildState($draft),
        ]);
    }

    public function storeMaterial(Request $request): JsonResponse
    {
        $validated = $request->validate([
            'name' => ['required', 'string', 'max:100'],
            'meter_price' => ['required', 'numeric', 'min:0'],
            'paper_width' => ['nullable', 'numeric', 'min:1'],
            'waste_percent' => ['nullable', 'numeric', 'min:0'],
            'enable_press' => ['nullable', 'boolean'],
            'press_condition_type' => ['nullable', 'in:area,maxSide'],
            'press_threshold' => ['nullable', 'numeric', 'min:0'],
            'press_price_above' => ['nullable', 'numeric', 'min:0'],
            'press_price_below' => ['nullable', 'numeric', 'min:0'],
        ]);

        $material = PrintMaterial::updateOrCreate(
            ['name' => trim($validated['name'])],
            [
                'meter_price' => $validated['meter_price'],
                'paper_width' => $validated['paper_width'] ?? 60,
            ]
        );

        $material->setting()->updateOrCreate(
            ['print_material_id' => $material->id],
            [
                'meter_price' => $validated['meter_price'],
                'paper_width' => $validated['paper_width'] ?? 60,
                'waste_percent' => $validated['waste_percent'] ?? 10,
                'enable_press' => $validated['enable_press'] ?? true,
                'press_condition_type' => $validated['press_condition_type'] ?? 'area',
                'press_threshold' => $validated['press_threshold'] ?? 250,
                'press_price_above' => $validated['press_price_above'] ?? 15,
                'press_price_below' => $validated['press_price_below'] ?? 1,
            ]
        );

        return response()->json([
            'material' => $material->load('setting'),
            'materials' => PrintMaterial::with('setting')->orderBy('id')->get(),
        ]);
    }

    public function updateMaterial(Request $request, PrintMaterial $material): JsonResponse
    {
        $validated = $request->validate([
            'meter_price' => ['sometimes', 'required', 'numeric', 'min:0'],
            'paper_width' => ['sometimes', 'required', 'numeric', 'min:1'],
            'waste_percent' => ['sometimes', 'required', 'numeric', 'min:0'],
            'enable_press' => ['sometimes', 'required', 'boolean'],
            'press_condition_type' => ['sometimes', 'required', 'in:area,maxSide'],
            'press_threshold' => ['sometimes', 'required', 'numeric', 'min:0'],
            'press_price_above' => ['sometimes', 'required', 'numeric', 'min:0'],
            'press_price_below' => ['sometimes', 'required', 'numeric', 'min:0'],
        ]);

        $materialFields = array_intersect_key($validated, array_flip(['meter_price', 'paper_width']));
        if ($materialFields !== []) {
            $material->update($materialFields);
        }

        $material->setting()->updateOrCreate(
            ['print_material_id' => $material->id],
            $validated
        );

        return response()->json([
            'material' => $material->load('setting'),
            'materials' => PrintMaterial::with('setting')->orderBy('id')->get(),
        ]);
    }

    public function updateDraftMeta(Request $request): JsonResponse
    {
        $draft = $this->getOrCreateDraft();

        $validated = $request->validate([
            'operation_number' => [
                'required',
                'integer',
                'min:1',
                Rule::unique('print_invoices', 'operation_number')->ignore($draft->id),
            ],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'model_code' => ['nullable', 'string', 'max:100'],
        ], [
            'operation_number.unique' => 'رقم العملية مستخدم بالفعل في فاتورة أخرى.',
        ]);

        $customerId = $this->resolveCustomerId($validated['customer_name'] ?? null);

        $draft->update([
            'operation_number' => $validated['operation_number'],
            'customer_id' => $customerId,
            'model_code' => isset($validated['model_code']) ? trim($validated['model_code']) ?: null : null,
        ]);

        return response()->json($this->buildState($draft->fresh(['customer', 'items'])));
    }

    public function addDraftItem(Request $request): JsonResponse
    {
        $draft = $this->getOrCreateDraft();

        $validated = $request->validate([
            'operation_number' => [
                'nullable',
                'integer',
                'min:1',
                Rule::unique('print_invoices', 'operation_number')->ignore($draft->id),
            ],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'model_code' => ['nullable', 'string', 'max:100'],
            'print_type' => ['required', 'string', 'max:100'],
            'meter_price' => ['required', 'numeric', 'min:0'],
            'paper_width' => ['required', 'numeric', 'min:1'],
            'waste_percent' => ['required', 'numeric', 'min:0'],
            'length' => ['required', 'numeric', 'gt:0'],
            'width' => ['required', 'numeric', 'gt:0'],
            'piece_area' => ['required', 'numeric', 'gt:0'],
            'quantity' => ['required', 'integer', 'min:1'],
            'print_with_waste' => ['required', 'numeric', 'min:0'],
            'press_cost' => ['required', 'numeric', 'min:0'],
            'unit_total' => ['required', 'numeric', 'min:0'],
            'grand_total' => ['required', 'numeric', 'min:0'],
            'image' => ['nullable', 'image', 'mimes:jpeg,png,jpg,gif,webp', 'max:5120'],
            'notes' => ['nullable', 'string', 'max:1000'],
        ], [
            'operation_number.unique' => 'رقم العملية مستخدم بالفعل في فاتورة أخرى.',
        ]);

        $imagePath = $request->hasFile('image')
            ? $request->file('image')->store('print-items', 'public')
            : null;

        DB::transaction(function () use ($draft, $validated, $imagePath) {
            if (array_key_exists('customer_name', $validated)) {
                $draft->customer_id = $this->resolveCustomerId($validated['customer_name']);
            }
            if (!empty($validated['operation_number'])) {
                $draft->operation_number = $validated['operation_number'];
            }
            if (array_key_exists('model_code', $validated)) {
                $draft->model_code = trim((string) $validated['model_code']) ?: null;
            }
            $draft->save();

            $draft->items()->create([
                'print_type' => $validated['print_type'],
                'meter_price' => $validated['meter_price'],
                'paper_width' => $validated['paper_width'],
                'waste_percent' => $validated['waste_percent'],
                'length' => $validated['length'],
                'width' => $validated['width'],
                'piece_area' => $validated['piece_area'],
                'quantity' => $validated['quantity'],
                'print_with_waste' => $validated['print_with_waste'],
                'press_cost' => $validated['press_cost'],
                'unit_total' => $validated['unit_total'],
                'grand_total' => $validated['grand_total'],
                'image_path' => $imagePath,
                'notes' => isset($validated['notes']) ? (trim($validated['notes']) ?: null) : null,
            ]);

            $this->recalculateInvoiceTotal($draft);
        });

        return response()->json($this->buildState($draft->fresh(['customer', 'items'])));
    }

    public function deleteItem(PrintInvoiceItem $item): JsonResponse
    {
        $invoice = $item->invoice;

        DB::transaction(function () use ($item, $invoice) {
            if ($item->image_path) {
                Storage::disk('public')->delete($item->image_path);
            }
            $item->delete();

            if ($invoice->status === 'saved' && $invoice->items()->count() === 0) {
                $invoice->delete();
            } else {
                $this->recalculateInvoiceTotal($invoice);
            }
        });

        return response()->json($this->buildState($this->getOrCreateDraft()));
    }

    public function clearDraftItems(): JsonResponse
    {
        $draft = $this->getOrCreateDraft();
        $draft->items()->delete();
        $draft->update(['total' => 0]);

        return response()->json($this->buildState($draft->fresh(['customer', 'items'])));
    }

    public function finalizeDraft(Request $request): JsonResponse
    {
        $draft = $this->getOrCreateDraft();

        $validated = $request->validate([
            'operation_number' => [
                'nullable',
                'integer',
                'min:1',
                Rule::unique('print_invoices', 'operation_number')->ignore($draft->id),
            ],
            'customer_name' => ['nullable', 'string', 'max:255'],
            'model_code' => ['nullable', 'string', 'max:100'],
        ], [
            'operation_number.unique' => 'رقم العملية مستخدم بالفعل في فاتورة أخرى.',
        ]);

        $newDraft = DB::transaction(function () use ($draft, $validated) {
            if (!empty($validated['operation_number'])) {
                $draft->operation_number = $validated['operation_number'];
            }
            if (array_key_exists('customer_name', $validated)) {
                $draft->customer_id = $this->resolveCustomerId($validated['customer_name']);
            }
            if (array_key_exists('model_code', $validated)) {
                $draft->model_code = trim((string) $validated['model_code']) ?: null;
            }

            if ($draft->items()->count() > 0) {
                $this->recalculateInvoiceTotal($draft);
                $draft->status = 'saved';
                $draft->save();

                return $this->getOrCreateDraft();
            }

            // No items yet: just reset customer/model and bump operation number
            $nextNumber = $this->nextOperationNumber();
            $draft->update([
                'operation_number' => $nextNumber,
                'customer_id' => null,
                'model_code' => null,
                'total' => 0,
            ]);

            return $draft->fresh(['customer', 'items']);
        });

        return response()->json($this->buildState($newDraft));
    }

    public function deleteInvoice(PrintInvoice $invoice): JsonResponse
    {
        if ($invoice->status === 'saved') {
            $invoice->delete();
        }

        return response()->json($this->buildState($this->getOrCreateDraft()));
    }

    public function sendToPrint(PrintInvoice $invoice): JsonResponse
    {
        if ($invoice->status === 'saved') {
            $invoice->update([
                'status' => 'in_queue',
                'queued_at' => now(),
            ]);
        }

        return response()->json($this->buildState($this->getOrCreateDraft()));
    }

    public function clearSavedInvoices(): JsonResponse
    {
        PrintInvoice::where('status', 'saved')->delete();

        return response()->json($this->buildState($this->getOrCreateDraft()));
    }

    private function ensureDefaultMaterials(): void
    {
        if (PrintMaterial::count() === 0) {
            foreach (self::DEFAULT_MATERIALS as $mat) {
                $material = PrintMaterial::create($mat);
                $material->setting()->create([
                    'meter_price' => $mat['meter_price'],
                    'paper_width' => $mat['paper_width'],
                ]);
            }
            return;
        }

        PrintMaterial::doesntHave('setting')->each(function (PrintMaterial $material) {
            $material->setting()->create([
                'meter_price' => $material->meter_price ?? 200,
                'paper_width' => $material->paper_width ?? 60,
            ]);
        });
    }

    private function nextOperationNumber(): int
    {
        $max = PrintInvoice::max('operation_number');
        return $max ? ((int) $max + 1) : 1;
    }

    private function getOrCreateDraft(): PrintInvoice
    {
        $draft = PrintInvoice::with(['customer', 'items'])
            ->where('status', 'draft')
            ->latest('id')
            ->first();

        if ($draft) {
            return $draft;
        }

        return PrintInvoice::create([
            'operation_number' => $this->nextOperationNumber(),
            'status' => 'draft',
            'total' => 0,
        ])->load(['customer', 'items']);
    }

    private function resolveCustomerId(?string $name): ?int
    {
        $trimmed = trim((string) $name);
        if ($trimmed === '') {
            return null;
        }

        $customer = Customer::firstOrCreate(['name' => $trimmed]);
        return $customer->id;
    }

    private function recalculateInvoiceTotal(PrintInvoice $invoice): void
    {
        $sum = $invoice->items()->sum('grand_total');
        $invoice->update(['total' => $sum]);
    }

    private function buildState(PrintInvoice $draft): array
    {
        $savedInvoices = PrintInvoice::with(['customer', 'items'])
            ->where('status', 'saved')
            ->latest('id')
            ->get();

        return [
            'materials' => PrintMaterial::with('setting')->orderBy('id')->get(),
            'customers' => Customer::orderBy('name')->get(['id', 'name']),
            'draft' => $draft->load(['customer', 'items']),
            'savedInvoices' => $savedInvoices,
        ];
    }
}
