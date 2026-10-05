<?php

namespace App\Http\Controllers;

use App\Services\QueryService;
use Inertia\Inertia;
use Inertia\Response;

class FulfillmentController extends Controller
{
    public function __construct(private readonly QueryService $query) {}

    public function index(): Response
    {
        return Inertia::render('Fulfillment/Index', [
            'fulfillmentKpis' => $this->query->fulfillmentKpis(),
            'fulfillmentStatus' => $this->query->fulfillmentStatus(),
            'shipmentTrend' => $this->query->shipmentTrend(),
        ]);
    }
}
