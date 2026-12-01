<?php

namespace App\Http\Controllers;

use App\Models\PrintInvoice;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

class PrintAdminController extends Controller
{
    public function index(): View
    {
        $breadcrumbs = [
            ['link' => '/', 'name' => 'الرئيسية'],
            ['name' => 'متابعة الأوردرات - '],
        ];

        return view('content.apps.print-admin', [
            'breadcrumbs' => $breadcrumbs,
            'initialOrders' => $this->getAllTrackedOrders(),
        ]);
    }

    public function orders(): JsonResponse
    {
        return response()->json([
            'orders' => $this->getAllTrackedOrders(),
        ]);
    }

    private function getAllTrackedOrders()
    {
        return PrintInvoice::with([
            'customer',
            'items' => function ($query) {
                $query->orderBy('id');
            },
        ])
            ->whereIn('status', ['in_queue', 'printing', 'completed'])
            ->orderByDesc('operation_number')
            ->get();
    }
}
