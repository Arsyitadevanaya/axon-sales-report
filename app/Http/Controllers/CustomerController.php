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
        $data = $this->query->customers([
            'search' => $request->string('search')->trim()->toString() ?: null,
            'perPage' => $request->integer('perPage', 15),
        ]);

        return Inertia::render('Customers/Index', [
            'customers' => $data['customers'],
            'kpis' => $data['kpis'],
            'filters' => [
                'search' => $request->string('search')->trim()->toString() ?: null,
            ],
        ]);
    }
}
