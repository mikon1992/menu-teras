<?php

namespace App\Http\Controllers;

use App\Services\CashService;
use App\Services\StockService;
use Illuminate\View\View;

class DashboardOwnerController extends Controller
{
    public function __construct(
        private readonly StockService $stockService,
        private readonly CashService $cashService,
    ) {}

    public function index(): View
    {
        $bahanMenipis = $this->stockService->bahanMenipis();
        $sesiTerbuka = $this->cashService->sesiTerbuka();
        $saldoLaci = $sesiTerbuka !== null ? $this->cashService->saldoSeharusnya($sesiTerbuka) : null;

        return view('owner.dashboard', [
            'bahanMenipis' => $bahanMenipis,
            'sesiTerbuka' => $sesiTerbuka,
            'saldoLaci' => $saldoLaci,
        ]);
    }
}
