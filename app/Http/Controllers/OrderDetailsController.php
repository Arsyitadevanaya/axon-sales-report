<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\QueryService;
use Inertia\Inertia;
use Inertia\Response;

class OrderDetailsController extends Controller
{
    public function __construct(private readonly QueryService $query) {}


    public function index(Request $request): Response
    {
        $search = $request->query('search', '');

        $orders = $this->query->orderDetails(
            10,
            $search !== '' ? $search : null
        );

        return Inertia::render('OrderDetails/Index', [
            'orders' => $orders->items(),
            'pagination' => [
                'current_page' => $orders->currentPage(),
                'last_page' => $orders->lastPage(),
                'per_page' => $orders->perPage(),
                'total' => $orders->total(),
                'from' => $orders->firstItem(),
                'to' => $orders->lastItem(),
                'links' => $orders->linkCollection(),
            ],
            'filters' => [
                'search' => $search,
            ],
        ]);
    }
}
