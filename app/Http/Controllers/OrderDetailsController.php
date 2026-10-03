<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use App\Services\QueryService;
use Inertia\Inertia;
use Inertia\Response;

class OrderDetailsController extends Controller
{
    public function __construct(private readonly QueryService $query) {}

    public function index(): Response
    {
        return Inertia::render('OrderDetails/Index', [
            'orders' => $this->query->orderDetails(),
        ]);
    }
}
