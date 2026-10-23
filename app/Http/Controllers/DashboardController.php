<?php

namespace App\Http\Controllers;

use App\Services\QueryService;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\Request;

class DashboardController extends Controller
{
    public function __construct(private readonly QueryService $query) {}

    public function index(Request $request): Response
    {
        $validated = $request->validate([
        'year' => ['nullable', 'integer', 'in:' . implode(',', $this->query->dashboardYears())],
        ]);

        $year = $validated['year'] ?? null;

        return Inertia::render('Dashboard', [
        'filters' => [
            'year' => $year,
        ],
        'availableYears' => $this->query->dashboardYears(),
        'kpis' => $this->query->kpis(
            $year ? (int) $year : null
        ),
        'salesTrend' => $this->query->salesTrend(
            $year ? (int) $year : null
        ),
        'orderStatus' => $this->query->orderStatus(
            $year ? (int) $year : null
        ),
        'topProducts' => $this->query->topProducts(
            $year ? (int) $year : null
        ),
    ]);
    }
}
