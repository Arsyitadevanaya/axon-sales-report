<?php

namespace App\Http\Controllers;

use App\Services\QueryService;
use Inertia\Inertia;
use Inertia\Response;
use Illuminate\Http\Request;

class OrderTrendsController extends Controller
{
     public function __construct(private readonly QueryService $query) {}

    public function index(): Response
    {
        return Inertia::render('OrderTrends/Index', [
            'orderTrend' => $this->query->orderTrend(),
            'orderStatus' => $this->query->orderStatus(),
        ]);
    }
}
