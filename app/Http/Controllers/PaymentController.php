<?php

namespace App\Http\Controllers;

use App\Services\QueryService;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\Request;

class PaymentController extends Controller
{
    public function __construct(private readonly QueryService $query) {}

    public function index(): Response
    {
        return Inertia::render('Payments/Index', [
            'paymentKpis' => $this->query->paymentKpis(),
            'paymentTrend' => $this->query->paymentTrend(),
            'paymentTransactionsTrend' => $this->query->paymentTransactionsTrend(),
        ]);
    }
}
