<?php

namespace App\Http\Controllers;

use App\Http\Controllers\Concerns\HandlesPrintDepartmentOrders;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\View\View;

class LazerMachineController extends Controller
{
    use HandlesPrintDepartmentOrders;

    public function index(): View
    {
        $breadcrumbs = [
            ['link' => '/', 'name' => 'الرئيسية'],
            ['name' => 'قسم الليزر -ماكينات'],
        ];

        return view('content.apps.lazer-machines', [
            'breadcrumbs' => $breadcrumbs,
            'initialOrders' => $this->getActiveOrders(),
        ]);
    }

    protected function departmentKey(): string
    {
        return 'lazer';
    }

    protected function applyDepartmentFilter(Builder|HasMany $query): void
    {
        $query->whereRaw('LOWER(TRIM(print_type)) NOT IN (?, ?, ?)', ['dtf', 'سبليميشن', 'sublimation']);
    }
}
