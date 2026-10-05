<?php

namespace App\Http\Controllers;

use App\Services\QueryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class CustomerController extends Controller
{
    public function __construct(private readonly QueryService $query) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString() ?: null;
        $detail = $request->integer('detail') ?: null;

        $filters = [
            'search' => $search,
            'perPage' => $request->integer('perPage', 15),
        ];

        return Inertia::render('Customers/Index', [
            // Closure = lazy: partial reload `only: ['detail']` untuk modal
            // detail tidak ikut menghitung ulang tabel, KPI, dan chart.
            'customers' => fn () => $this->query->customers($filters),
            'kpis' => fn () => $this->query->kpis(),
            'charts' => fn () => $this->query->customerCharts($filters),
            'detail' => fn () => $detail === null ? null : $this->query->customerDetail($detail),
            'filters' => Inertia::always([
                'search' => $search,
                'detail' => $detail,
            ]),
        ]);
    }
}
