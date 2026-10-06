<?php

namespace App\Http\Controllers;

use App\Services\QueryService;
use Illuminate\Http\Request;
use Inertia\Inertia;
use Inertia\Response;

class ProductController extends Controller
{
    public function __construct(private readonly QueryService $query) {}

    public function index(Request $request): Response
    {
        $data = $this->query->products([
            'search' => $request->string('search')->trim()->toString() ?: null,
            'productLine' => $request->string('productLine')->trim()->toString() ?: null,
            'sort' => $request->string('sort')->trim()->toString() ?: null,
            'direction' => $request->string('direction')->trim()->toString() ?: null,
            'perPage' => $request->integer('perPage', 15),
        ]);

        return Inertia::render('Products/index', $data);
    }
}
