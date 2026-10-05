<?php

namespace App\Http\Controllers;

use App\Services\QueryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class SalesRepController extends Controller
{
    public function __construct(private readonly QueryService $query) {}

    public function index(Request $request): Response
    {
        $search = $request->string('search')->trim()->toString() ?: null;
        $office = $request->string('office')->trim()->toString() ?: null;
        $territory = $request->string('territory')->trim()->toString() ?: null;
        $detail = $request->integer('detail') ?: null;

        $filters = [
            'search' => $search,
            'office' => $office,
            'territory' => $territory,
            'perPage' => $request->integer('perPage', 15),
        ];

        return Inertia::render('SalesRep/Index', [
            // Closure = lazy: partial reload `only: ['detail']` untuk modal
            // detail tidak ikut menghitung ulang tabel, KPI, dan chart.
            'reps' => fn () => $this->query->salesReps($filters),
            'kpis' => fn () => $this->query->salesRepKpis($filters),
            'charts' => fn () => $this->query->salesRepCharts($filters),
            'options' => fn () => $this->query->salesRepFilterOptions(),
            'detail' => fn () => $detail === null ? null : $this->query->salesRepDetail($detail),
            'filters' => Inertia::always([
                'search' => $search,
                'office' => $office,
                'territory' => $territory,
                'detail' => $detail,
            ]),
        ]);
    }
}
