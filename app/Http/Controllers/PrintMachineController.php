<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesPrintDepartmentOrders;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\View\View;

class PrintMachineController extends Controller
{
    use HandlesPrintDepartmentOrders;

    public function index(): View
    {
        $breadcrumbs = [
            ['link' => '/', 'name' => 'الرئيسية'],
            ['name' => 'قسم DTF - ماكينات '],
        ];

        return view('content.apps.print-machines', [
            'breadcrumbs' => $breadcrumbs,
            'initialOrders' => $this->getActiveOrders(),
        ]);
    }

    protected function departmentKey(): string
    {
        return 'dtf';
    }

    protected function applyDepartmentFilter(Builder|HasMany $query): void
    {
        $query->whereRaw('LOWER(TRIM(print_type)) = ?', ['dtf']);
    }
}
