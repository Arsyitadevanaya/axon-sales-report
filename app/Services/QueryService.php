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
        $perPage = min(max((int) ($filters['perPage'] ?? 15), 1), 100);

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
            ->orderBy('productLine')
            ->paginate($perPage)
            ->withQueryString();

        return [
            'productLines' => $productLines,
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
        $perPage = min(max((int) ($filters['perPage'] ?? 15), 1), 100);

        $products = Product::query()
            ->when($search !== '', function ($query) use ($search) {
                $query->where(function ($query) use ($search) {
                    $query->where('productCode', 'like', "%{$search}%")
                        ->orWhere('productName', 'like', "%{$search}%")
                        ->orWhere('productVendor', 'like', "%{$search}%")
                        ->orWhere('productLine', 'like', "%{$search}%");
                });
            })
            ->when($productLine !== '', fn ($query) => $query->where('productLine', $productLine))
            ->orderBy('productName')
            ->paginate($perPage)
            ->withQueryString();

        return [
            'products' => $products,
            'productLines' => ProductLine::query()->orderBy('productLine')->pluck('productLine')->values(),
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
        $perPage = min(max((int) ($filters['perPage'] ?? 15), 1), 100);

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
            ->orderBy('productVendor')
            ->paginate($perPage)
            ->withQueryString();

        return [
            'vendors' => $vendors,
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
        $perPage = min(max((int) ($filters['perPage'] ?? 15), 1), 100);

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
            ->orderBy('quantityInStock')
            ->orderBy('productName')
            ->paginate($perPage)
            ->withQueryString();

        return [
            'inventory' => $inventory,
            'kpis' => [
                'total_products' => (int) Product::query()->count(),
                'total_stock' => (int) Product::query()->sum('quantityInStock'),
                'low_stock' => (int) Product::query()->whereBetween('quantityInStock', [1, 20])->count(),
                'out_of_stock' => (int) Product::query()->where('quantityInStock', 0)->count(),
            ],
        ];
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
