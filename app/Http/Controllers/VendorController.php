<?php

namespace App\Http\Controllers;

use App\Services\QueryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class VendorController extends Controller
{
    public function __construct(private readonly QueryService $query) {}

    public function index(Request $request): Response
    {
        $data = $this->query->vendors([
            'search' => $request->string('search')->trim()->toString() ?: null,
            'sort' => $request->string('sort')->trim()->toString() ?: null,
            'direction' => $request->string('direction')->trim()->toString() ?: null,
            'perPage' => $request->integer('perPage', 15),
        ]);

        return Inertia::render('Vendors/index', $data);
    }
}
