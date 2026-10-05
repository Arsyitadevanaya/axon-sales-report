<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductLine;
use App\Models\Vendor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Support\Facades\DB;

/**
 * Tempat semua query agregat dashboard ditaruh — jangan di controller.
 *
 * Lihat docs/ARCHITECTURE.md §2 ("Query Service"): per modul punya satu method
 * yang menerima filter, mengembalikan data siap-render (KPI + list/paginator).
 */
class QueryService
{
    /**
     * List customer (pencarian + pagination) beserta KPI ringkas.
     *
     * @param  array{search?: string|null, perPage?: int}  $filters
     * @return array{
     *     customers: LengthAwarePaginator,
     *     kpis: array{total_customers: int, total_orders: int, total_revenue: float, avg_order_value: float}
     * }
     */
    public function customers(array $filters = []): array
    {
        $search = trim((string) ($filters['search'] ?? ''));

        $customers = Customer::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('customerName', 'like', "%{$search}%")
                        ->orWhere('contactFirstName', 'like', "%{$search}%")
                        ->orWhere('contactLastName', 'like', "%{$search}%")
                        ->orWhere('city', 'like', "%{$search}%")
                        ->orWhere('country', 'like', "%{$search}%");
                });
            })
            ->select('customers.*')
            ->selectRaw(
                '(SELECT COALESCE(SUM(od.quantityOrdered * od.priceEach), 0)
                  FROM orderdetails od
                  INNER JOIN orders o ON o.orderNumber = od.orderNumber
                  WHERE o.customerNumber = customers.customerNumber) AS total_spent'
            )
            ->withCount('orders')
            ->orderBy('customerName')
            ->paginate((int) ($filters['perPage'] ?? 15))
            ->withQueryString();

        return [
            'customers' => $customers,
            'kpis' => $this->kpis(),
        ];
    }

    public function productLines(array $filters = []): array
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $sort = (string) ($filters['sort'] ?? '');
        $direction = strtolower((string) ($filters['direction'] ?? ''));
        $perPage = min(max((int) ($filters['perPage'] ?? 15), 1), 100);
        $sortColumns = [
            'productLine' => 'productLine',
            'products_count' => 'products_count',
            'total_stock' => 'total_stock',
        ];
        $sortColumn = $sortColumns[$sort] ?? 'productLine';
        $sortDirection = in_array($direction, ['asc', 'desc'], true) ? $direction : 'asc';

        $productLines = ProductLine::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('productLine', 'like', "%{$search}%")
                        ->orWhere('textDescription', 'like', "%{$search}%");
                });
            })
            ->select('productlines.*')
            ->withCount('products')
            ->selectSub(
                Product::query()
                    ->selectRaw('COALESCE(SUM(quantityInStock), 0)')
                    ->whereColumn('products.productLine', 'productlines.productLine'),
                'total_stock',
            )
            ->orderBy($sortColumn, $sortDirection)
            ->paginate($perPage)
            ->withQueryString();

        return [
            'productLines' => $productLines,
            'filters' => [
                'sort' => $sortColumn,
                'direction' => $sortDirection,
            ],
            'kpis' => [
                'total_product_lines' => (int) ProductLine::query()->count(),
                'total_products' => (int) Product::query()->count(),
                'total_stock' => (int) Product::query()->sum('quantityInStock'),
            ],
        ];
    }

    public function products(array $filters = []): array
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $productLine = trim((string) ($filters['productLine'] ?? ''));
        $sort = (string) ($filters['sort'] ?? '');
        $direction = strtolower((string) ($filters['direction'] ?? ''));
        $perPage = min(max((int) ($filters['perPage'] ?? 15), 1), 100);
        $sortColumns = [
            'productCode' => 'productCode',
            'productName' => 'productName',
            'productLine' => 'productLine',
            'productVendor' => 'productVendor',
            'productScale' => 'productScale',
            'quantityInStock' => 'quantityInStock',
            'buyPrice' => 'buyPrice',
            'MSRP' => 'MSRP',
        ];
        $sortColumn = $sortColumns[$sort] ?? 'productName';
        $sortDirection = in_array($direction, ['asc', 'desc'], true) ? $direction : 'asc';

        $products = Product::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('productCode', 'like', "%{$search}%")
                        ->orWhere('productName', 'like', "%{$search}%")
                        ->orWhere('productVendor', 'like', "%{$search}%")
                        ->orWhere('productLine', 'like', "%{$search}%")
                        ->orWhere('productDescription', 'like', "%{$search}%")
                        ->orWhere('productScale', 'like', "%{$search}%");
                });
            })
            ->when($productLine !== '', fn ($query) => $query->where('productLine', $productLine))
            ->orderBy($sortColumn, $sortDirection)
            ->paginate($perPage)
            ->withQueryString();

        return [
            'products' => $products,
            'productLines' => ProductLine::query()->orderBy('productLine')->pluck('productLine')->values(),
            'filters' => [
                'sort' => $sortColumn,
                'direction' => $sortDirection,
            ],
            'topProducts' => DB::table('orderdetails')
                ->join('products', 'products.productCode', '=', 'orderdetails.productCode')
                ->select('products.productCode', 'products.productName', 'products.productLine')
                ->selectRaw('SUM(orderdetails.quantityOrdered) AS units_sold')
                ->selectRaw('SUM(orderdetails.quantityOrdered * orderdetails.priceEach) AS revenue')
                ->groupBy('products.productCode', 'products.productName', 'products.productLine')
                ->orderByDesc('units_sold')
                ->limit(10)
                ->get(),
            'topProductLines' => DB::table('orderdetails')
                ->join('products', 'products.productCode', '=', 'orderdetails.productCode')
                ->select('products.productLine')
                ->selectRaw('SUM(orderdetails.quantityOrdered) AS units_sold')
                ->selectRaw('SUM(orderdetails.quantityOrdered * orderdetails.priceEach) AS revenue')
                ->groupBy('products.productLine')
                ->orderByDesc('units_sold')
                ->limit(10)
                ->get(),
            'kpis' => [
                'total_products' => (int) Product::query()->count(),
                'total_stock' => (int) Product::query()->sum('quantityInStock'),
                'total_value' => (float) Product::query()
                    ->selectRaw('COALESCE(SUM(quantityInStock * buyPrice), 0) AS value')
                    ->value('value'),
            ],
        ];
    }

    public function vendors(array $filters = []): array
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $sort = (string) ($filters['sort'] ?? '');
        $direction = strtolower((string) ($filters['direction'] ?? ''));
        $perPage = min(max((int) ($filters['perPage'] ?? 15), 1), 100);
        $sortColumns = [
            'products_count' => 'products_count',
            'total_stock' => 'total_stock',
            'total_revenue' => 'total_revenue',
        ];
        $sortColumn = $sortColumns[$sort] ?? 'productVendor';
        $sortDirection = in_array($direction, ['asc', 'desc'], true) ? $direction : 'asc';

        $vendors = Vendor::query()
            ->when($search !== '', fn ($query) => $query->where('productVendor', 'like', "%{$search}%"))
            ->select('productVendor AS vendor')
            ->selectRaw('COUNT(*) AS products_count')
            ->selectRaw('COALESCE(SUM(quantityInStock), 0) AS total_stock')
            ->selectSub(
                \Illuminate\Support\Facades\DB::table('orderdetails')
                    ->join('products AS revenue_products', 'revenue_products.productCode', '=', 'orderdetails.productCode')
                    ->whereColumn('revenue_products.productVendor', 'products.productVendor')
                    ->selectRaw('COALESCE(SUM(orderdetails.quantityOrdered * orderdetails.priceEach), 0)'),
                'total_revenue',
            )
            ->groupBy('productVendor')
            ->orderBy($sortColumn, $sortDirection)
            ->paginate($perPage)
            ->withQueryString();

        return [
            'vendors' => $vendors,
            'topVendors' => Vendor::query()
                ->select('productVendor AS vendor')
                ->selectRaw('COUNT(*) AS products_count')
                ->selectRaw('COALESCE(SUM(quantityInStock), 0) AS total_stock')
                ->selectSub(
                    DB::table('orderdetails')
                        ->join('products AS revenue_products', 'revenue_products.productCode', '=', 'orderdetails.productCode')
                        ->whereColumn('revenue_products.productVendor', 'products.productVendor')
                        ->selectRaw('COALESCE(SUM(orderdetails.quantityOrdered * orderdetails.priceEach), 0)'),
                    'total_revenue',
                )
                ->groupBy('productVendor')
                ->orderByDesc('total_revenue')
                ->limit(10)
                ->get(),
            'filters' => [
                'sort' => $sortColumn,
                'direction' => $sortDirection,
            ],
            'kpis' => [
                'total_vendors' => (int) Product::query()->distinct('productVendor')->count('productVendor'),
                'total_products' => (int) Product::query()->count(),
                'total_stock' => (int) Product::query()->sum('quantityInStock'),
            ],
        ];
    }

    public function inventory(array $filters = []): array
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $stock = trim((string) ($filters['stock'] ?? ''));
        $sort = (string) ($filters['sort'] ?? '');
        $direction = strtolower((string) ($filters['direction'] ?? ''));
        $perPage = min(max((int) ($filters['perPage'] ?? 15), 1), 100);
        $sortColumns = [
            'quantityInStock' => 'quantityInStock',
            'buyPrice' => 'buyPrice',
            'MSRP' => 'MSRP',
        ];
        $sortColumn = $sortColumns[$sort] ?? 'quantityInStock';
        $sortDirection = in_array($direction, ['asc', 'desc'], true) ? $direction : 'asc';

        $inventory = Product::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('productCode', 'like', "%{$search}%")
                        ->orWhere('productName', 'like', "%{$search}%")
                        ->orWhere('productVendor', 'like', "%{$search}%")
                        ->orWhere('productLine', 'like', "%{$search}%");
                });
            })
            ->when($stock === 'low', fn ($query) => $query->whereBetween('quantityInStock', [1, 20]))
            ->when($stock === 'out', fn ($query) => $query->where('quantityInStock', 0))
            ->orderBy($sortColumn, $sortDirection)
            ->orderBy('productName')
            ->paginate($perPage)
            ->withQueryString();

        return [
            'inventory' => $inventory,
            'stockBreakdown' => Product::query()
                ->select('productName', 'quantityInStock')
                ->orderByDesc('quantityInStock')
                ->limit(10)
                ->get(),
            'stockTrend' => $this->inventoryStockTrend(),
            'filters' => [
                'sort' => $sortColumn,
                'direction' => $sortDirection,
            ],
            'kpis' => [
                'total_products' => (int) Product::query()->count(),
                'total_stock' => (int) Product::query()->sum('quantityInStock'),
                'low_stock' => (int) Product::query()->whereBetween('quantityInStock', [1, 20])->count(),
                'out_of_stock' => (int) Product::query()->where('quantityInStock', 0)->count(),
            ],
        ];
    }

    /**
     * Estimates historical ending stock from the current snapshot and recorded sales.
     * The source data has no stock snapshot history or replenishment records.
     */
    private function inventoryStockTrend(): array
    {
        $currentStock = (int) Product::query()->sum('quantityInStock');
        $monthlySales = DB::table('orderdetails')
            ->join('orders', 'orders.orderNumber', '=', 'orderdetails.orderNumber')
            ->selectRaw("DATE_FORMAT(orders.orderDate, '%Y-%m') AS month")
            ->selectRaw('SUM(orderdetails.quantityOrdered) AS units_sold')
            ->groupByRaw("DATE_FORMAT(orders.orderDate, '%Y-%m')")
            ->orderBy('month')
            ->get();

        $salesAfterMonth = 0;
        $trend = [];

        foreach ($monthlySales->reverse() as $month) {
            $salesAfterMonth += (int) $month->units_sold;
            $trend[] = [
                'month' => $month->month,
                'ending_stock' => max(0, $currentStock + $salesAfterMonth),
                'units_sold' => (int) $month->units_sold,
            ];
        }

        return array_reverse($trend);
    }

    /**
     * KPI global dashboard.
     *
     * Revenue dihitung dari orderdetails (qty × price), konsisten dengan baseline
     * dataset setelah dibersihkan — lihat docs/DATA_PIPELINE.md.
     *
     * @return array{total_customers: int, total_orders: int, total_revenue: float, avg_order_value: float}
     */
    public function kpis(): array
    {
        $totalRevenue = (float) DB::table('orderdetails')
            ->selectRaw('COALESCE(SUM(quantityOrdered * priceEach), 0) AS revenue')
            ->value('revenue');

        $totalOrders = (int) Order::query()->count();

        return [
            'total_customers' => (int) Customer::query()->count(),
            'total_orders' => $totalOrders,
            'total_revenue' => round($totalRevenue, 2),
            'avg_order_value' => $totalOrders > 0 ? round($totalRevenue / $totalOrders, 2) : 0.0,
        ];
    }
}
