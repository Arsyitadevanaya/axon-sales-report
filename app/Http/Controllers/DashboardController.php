<?php

namespace App\Http\Controllers;

use App\Services\QueryService;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly QueryService $query) {}

    public function index(): Response
    {
        return Inertia::render('Dashboard', [
            'kpis' => $this->query->kpis(),
            'salesTrend' => $this->query->salesTrend(),
            'orderStatus' => $this->query->orderStatus(),
            'topProducts' => $this->query->topProducts(),
        ]);
    }
}
