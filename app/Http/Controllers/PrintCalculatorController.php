<?php

namespace App\Http\Controllers;

use Illuminate\View\View;

class PrintCalculatorController extends Controller
{
    public function index(): View
    {
        $breadcrumbs = [
            ['link' => '/', 'name' => 'الرئيسية'],
            ['name' => 'حاسبة تكلفة الطباعة'],
        ];

        return view('content.apps.print-calculator', [
            'breadcrumbs' => $breadcrumbs,
        ]);
    }
}
