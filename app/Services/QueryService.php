<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Employee;
use App\Models\Office;
use App\Models\Order;
use App\Models\Product;
use App\Models\ProductLine;
use App\Models\Vendor;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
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
     * Jumlah slice untuk chart "top-N".
     */
    private const TOP_LIMIT = 10;

    /**
     * Jumlah sales rep yang tampil terpisah di pie chart.
     */
    private const SALES_REP_SLICES = 10;

    /**
     * `employees.jobTitle` yang dianggap sales rep pada halaman Sales Rep.
     *
     * Dump classicmodels punya 23 employee: 1 President, 1 VP Sales, 1 VP
     * Marketing, 3 Sales Manager, dan 17 `Sales Rep`. Manajer tetap punya
     * performance (melalui `reportsTo`) tapi tidak punya customer yang
     * ditugaskan langsung, jadi tidak masuk tabel utama.
     */
    private const SALES_REP_JOB_TITLE = 'Sales Rep';

    /**
     * Pengaman agar loop pengisi bulan tidak berjalan tanpa batas.
     */
    private const MAX_MONTHS = 240;

    /**
     * List customer (pencarian + pagination).
     *
     * @param  array{search?: string|null, perPage?: int}  $filters
     */
    public function customers(array $filters = []): LengthAwarePaginator
    {
        $search = trim((string) ($filters['search'] ?? ''));

        return $this->customerScope($search)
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
            ->when($productLine !== '', fn($query) => $query->where('productLine', $productLine))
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
            ->when($search !== '', fn($query) => $query->where('productVendor', 'like', "%{$search}%"))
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
            ->when($stock === 'low', fn($query) => $query->whereBetween('quantityInStock', [1, 20]))
            ->when($stock === 'out', fn($query) => $query->where('quantityInStock', 0))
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

    public function dashboardYears(): array
    {
        return DB::table('orders')
            ->selectRaw('YEAR(orderDate) AS year')
            ->whereNotNull('orderDate')
            ->distinct()
            ->orderByDesc('year')
            ->pluck('year')
            ->map(fn($year) => (int) $year)
            ->toArray();
    }

    public function kpis(?int $year = null): array
    {
        $orders = Order::query()
            ->when($year, fn($query) => $query->whereYear('orderDate', $year));

        $totalOrders = (clone $orders)->count();

        $totalRevenue = (float) DB::table('orders')
            ->join('orderdetails', 'orders.orderNumber', '=', 'orderdetails.orderNumber')
            ->when($year, fn($query) => $query->whereYear('orders.orderDate', $year))
            ->selectRaw('COALESCE(SUM(quantityOrdered * priceEach), 0) AS revenue')
            ->value('revenue');

        $totalCustomers = (clone $orders)
            ->distinct()
            ->count('customerNumber');

        return [
            'total_customers' => (int) $totalCustomers,
            'total_orders' => $totalOrders,
            'total_revenue' => round($totalRevenue, 2),
            'avg_order_value' => $totalOrders > 0 ? round($totalRevenue / $totalOrders, 2) : 0.0,
        ];
    }

    public function salesTrend(?int $year = null): array
    {
        return DB::table('orders')
            ->join('orderdetails', 'orders.orderNumber', '=', 'orderdetails.orderNumber')
            ->when($year, fn($query) => $query->whereYear('orders.orderDate', $year))
            ->selectRaw("DATE_FORMAT(orders.orderDate, '%Y-%m') AS month")
            ->selectRaw('SUM(orderdetails.quantityOrdered * orderdetails.priceEach) AS revenue')
            ->groupByRaw("DATE_FORMAT(orders.orderDate, '%Y-%m')")
            ->orderBy('month')
            ->get()
            ->map(fn($item) => [
                'month' => $item->month,
                'revenue' => round((float) $item->revenue, 2),
            ])
            ->toArray();
    }

    public function orderTrend(?int $year = null): array
    {
        return DB::table('orders')
            ->when($year, fn($query) => $query->whereYear('orderDate', $year))
            ->selectRaw("DATE_FORMAT(orderDate, '%Y-%m') AS month")
            ->selectRaw('COUNT(*) AS total_orders')
            ->groupByRaw("DATE_FORMAT(orderDate, '%Y-%m')")
            ->orderBy('month')
            ->get()
            ->map(fn($item) => [
                'month' => $item->month,
                'total_orders' => (int) $item->total_orders,
            ])
            ->toArray();
    }

    public function orderStatus(?int $year = null): array
    {
        return DB::table('orders')
            ->when(
                $year,
                fn($query) => $query->whereYear('orderDate', $year)
            )
            ->select('status')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('status')
            ->orderByDesc('total')
            ->get()
            ->map(fn($item) => [
                'status' => $item->status,
                'total' => (int) $item->total,
            ])
            ->toArray();
    }

    public function topProducts(?int $year = null): array
    {
        return DB::table('orderdetails')
            ->join(
                'products',
                'orderdetails.productCode',
                '=',
                'products.productCode'
            )
            ->join(
                'orders',
                'orderdetails.orderNumber',
                '=',
                'orders.orderNumber'
            )
            ->when($year, fn($query) => $query->whereYear('orders.orderDate', $year))
            ->select('products.productName')
            ->selectRaw('SUM(orderdetails.quantityOrdered) AS total_quantity')
            ->selectRaw('SUM(orderdetails.quantityOrdered * orderdetails.priceEach) AS revenue')
            ->groupBy('products.productCode', 'products.productName')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get()
            ->map(fn($item) => [
                'product_name' => $item->productName,
                'total_quantity' => (int) $item->total_quantity,
                'revenue' => (float) $item->revenue,
            ])
            ->toArray();
    }

    public function paymentKpis(): array
    {
        $totalPayments = (int) DB::table('payments')->count();

        $totalAmount = (float) DB::table('payments')
            ->sum('amount');

        return [
            'total_payments' => $totalPayments,
            'total_amount' => round($totalAmount, 2),
            'average_payment' => $totalPayments > 0
                ? round($totalAmount / $totalPayments, 2)
                : 0.0,
        ];
    }

    public function paymentTrend(): array
    {
        return DB::table('payments')
            ->selectRaw("DATE_FORMAT(paymentDate, '%Y-%m') AS month")
            ->selectRaw('SUM(amount) AS total_amount')
            ->groupByRaw("DATE_FORMAT(paymentDate, '%Y-%m')")
            ->orderBy('month')
            ->get()
            ->map(fn($item) => [
                'month' => $item->month,
                'total_amount' => round((float) $item->total_amount, 2),
            ])
            ->toArray();
    }

    public function paymentTransactionsTrend(): array
    {
        return DB::table('payments')
            ->selectRaw("DATE_FORMAT(paymentDate, '%Y-%m') AS month")
            ->selectRaw('COUNT(*) AS total_transactions')
            ->groupByRaw("DATE_FORMAT(paymentDate, '%Y-%m')")
            ->orderBy('month')
            ->get()
            ->map(fn($item) => [
                'month' => $item->month,
                'total_transactions' => (int) $item->total_transactions,
            ])
            ->toArray();
    }

    public function fulfillmentKpis(): array
    {
        $totalOrders = (int) DB::table('orders')->count();

        $shippedOrders = (int) DB::table('orders')
            ->where('status', 'Shipped')
            ->count();

        $pendingShipment = (int) DB::table('orders')
            ->whereNull('shippedDate')
            ->count();

        return [
            'total_orders' => $totalOrders,
            'shipped_orders' => $shippedOrders,
            'pending_shipment' => $pendingShipment,
        ];
    }

    public function fulfillmentStatus(): array
    {
        return DB::table('orders')
            ->select('status')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('status')
            ->orderByDesc('total')
            ->get()
            ->map(fn($item) => [
                'status' => $item->status,
                'total' => (int) $item->total,
            ])
            ->toArray();
    }

    public function shipmentTrend(): array
    {
        return DB::table('orders')
            ->whereNotNull('shippedDate')
            ->selectRaw("DATE_FORMAT(shippedDate, '%Y-%m') AS month")
            ->selectRaw('COUNT(*) AS total_shipments')
            ->groupByRaw("DATE_FORMAT(shippedDate, '%Y-%m')")
            ->orderBy('month')
            ->get()
            ->map(fn($item) => [
                'month' => $item->month,
                'total_shipments' => (int) $item->total_shipments,
            ])
            ->toArray();
    }

    public function orderDetail(int $orderNumber): ?array
    {
        $order = DB::table('orders')
            ->join(
                'customers',
                'orders.customerNumber',
                '=',
                'customers.customerNumber'
            )
            ->where('orders.orderNumber', $orderNumber)
            ->select(
                'orders.orderNumber',
                'orders.orderDate',
                'orders.requiredDate',
                'orders.shippedDate',
                'orders.status',
                'orders.comments',
                'customers.customerName'
            )
            ->first();

        if (!$order) {
            return null;
        }

        $items = DB::table('orderdetails')
            ->join(
                'products',
                'orderdetails.productCode',
                '=',
                'products.productCode'
            )
            ->where('orderdetails.orderNumber', $orderNumber)
            ->select(
                'orderdetails.productCode',
                'products.productName',
                'orderdetails.quantityOrdered',
                'orderdetails.priceEach',
                'orderdetails.orderLineNumber'
            )
            ->orderBy('orderdetails.orderLineNumber')
            ->get()
            ->map(fn($item) => [
                'product_code' => $item->productCode,
                'product_name' => $item->productName,
                'quantity_ordered' => (int) $item->quantityOrdered,
                'price_each' => (float) $item->priceEach,
                'subtotal' => round(
                    (int) $item->quantityOrdered * (float) $item->priceEach,
                    2
                ),
            ])
            ->toArray();

        return [
            'order' => [
                'order_number' => $order->orderNumber,
                'order_date' => $order->orderDate,
                'required_date' => $order->requiredDate,
                'shipped_date' => $order->shippedDate,
                'status' => $order->status,
                'comments' => $order->comments,
                'customer_name' => $order->customerName,
            ],
            'items' => $items,
            'total_amount' => round(
                collect($items)->sum('subtotal'),
                2
            ),
        ];
    }


    public function orderDetails(int $perPage = 10, ?string $search = null)
    {
        $query = DB::table('orders')
            ->join(
                'customers',
                'orders.customerNumber',
                '=',
                'customers.customerNumber'
            )
            ->select(
                'orders.orderNumber',
                'orders.orderDate',
                'orders.requiredDate',
                'orders.shippedDate',
                'orders.status',
                'customers.customerName'
            );

        if ($search !== null && $search !== '') {
            $query->where('orders.orderNumber', 'like', '%' . $search . '%');
        }

        $orders = $query
            ->orderByDesc('orders.orderDate')
            ->paginate($perPage)
            ->withQueryString();

        $orders->getCollection()->transform(function ($order) {
            $items = DB::table('orderdetails')
                ->join(
                    'products',
                    'orderdetails.productCode',
                    '=',
                    'products.productCode'
                )
                ->where('orderdetails.orderNumber', $order->orderNumber)
                ->select(
                    'products.productName',
                    'orderdetails.quantityOrdered',
                    'orderdetails.priceEach'
                )
                ->get()
                ->map(fn($item) => [
                    'product_name' => $item->productName,
                    'quantity' => (int) $item->quantityOrdered,
                    'price' => (float) $item->priceEach,
                    'subtotal' => (float) (
                        $item->quantityOrdered * $item->priceEach
                    ),
                ])
                ->toArray();

            return [
                'order_number' => (int) $order->orderNumber,
                'order_date' => $order->orderDate,
                'required_date' => $order->requiredDate,
                'shipped_date' => $order->shippedDate,
                'status' => $order->status,
                'customer_name' => $order->customerName,
                'items' => $items,
                'total_amount' => array_sum(
                    array_column($items, 'subtotal')
                ),
            ];
        });

        return $orders;
    }



    /**
     * Data agregat untuk chart halaman customer (bar / pie / line).
     *
     * Semua chart memakai filter pencarian yang sama dengan tabel supaya URL
     * tetap shareable — lihat docs/ARCHITECTURE.md §3.2.
     *
     * @param  array{search?: string|null}  $filters
     * @return array{
     *     top_countries: array{labels: list<string>, data: list<int>},
     *     credit_limit_segments: array{labels: list<string>, data: list<int>},
     *     sales_reps: array{labels: list<string>, data: list<int>},
     *     top_spenders: array{labels: list<string>, data: list<float>},
     *     order_trend: array{labels: list<string>, orders: list<int>, revenue: list<float>},
     *     customer_growth: array{labels: list<string>, data: list<int>}
     * }
     */
    public function customerCharts(array $filters = []): array
    {
        $search = trim((string) ($filters['search'] ?? ''));

        return [
            'top_countries' => $this->topCountries($search),
            'credit_limit_segments' => $this->creditLimitSegments($search),
            'sales_reps' => $this->salesRepDistribution($search),
            'top_spenders' => $this->topSpenders($search),
            ...$this->monthlySeries($search),
        ];
    }

    /**
     * Detail satu customer untuk modal: profil, agregat order, riwayat order.
     *
     * @return array{
     *     customer: array<string, mixed>,
     *     stats: array<string, mixed>,
     *     orders: list<array<string, mixed>>
     * }|null
     */
    public function customerDetail(int $customerNumber): ?array
    {
        $customer = Customer::query()
            ->with('salesRep')
            ->find($customerNumber);

        if (! $customer instanceof Customer) {
            return null;
        }

        $orders = Order::query()
            ->leftJoin('orderdetails', 'orderdetails.orderNumber', '=', 'orders.orderNumber')
            ->where('orders.customerNumber', $customerNumber)
            ->groupBy('orders.orderNumber')
            ->orderByDesc('orders.orderDate')
            ->orderByDesc('orders.orderNumber')
            ->select([
                'orders.orderNumber',
                'orders.orderDate',
                'orders.requiredDate',
                'orders.shippedDate',
                'orders.status',
            ])
            ->selectRaw('COUNT(orderdetails.productCode) AS item_count')
            ->selectRaw('COALESCE(SUM(orderdetails.quantityOrdered), 0) AS total_quantity')
            ->selectRaw('COALESCE(SUM(orderdetails.quantityOrdered * orderdetails.priceEach), 0) AS order_total')
            ->get();

        $totalSpent = (float) $orders->sum('order_total');
        $totalOrders = $orders->count();
        $creditLimit = (float) $customer->creditLimit;
        $orderDates = $orders->map(fn(Order $order) => $order->orderDate)->sort();

        return [
            'customer' => [
                'customerNumber' => $customer->customerNumber,
                'customerName' => $customer->customerName,
                'contactFirstName' => $customer->contactFirstName,
                'contactLastName' => $customer->contactLastName,
                'phone' => $customer->phone,
                'addressLine1' => $customer->addressLine1,
                'addressLine2' => $customer->addressLine2,
                'city' => $customer->city,
                'state' => $customer->state,
                'postalCode' => $customer->postalCode,
                'country' => $customer->country,
                'creditLimit' => round($creditLimit, 2),
                'salesRep' => $customer->salesRep === null ? null : [
                    'name' => trim($customer->salesRep->firstName . ' ' . $customer->salesRep->lastName),
                    'jobTitle' => $customer->salesRep->jobTitle,
                    'email' => $customer->salesRep->email,
                    'officeCode' => $customer->salesRep->officeCode,
                ],
            ],
            'stats' => [
                'total_orders' => $totalOrders,
                'total_spent' => round($totalSpent, 2),
                'avg_order_value' => $totalOrders > 0 ? round($totalSpent / $totalOrders, 2) : 0.0,
                'total_items' => (int) $orders->sum('item_count'),
                'total_quantity' => (int) $orders->sum('total_quantity'),
                'first_order_date' => $orderDates->first()?->format('Y-m-d'),
                'last_order_date' => $orderDates->last()?->format('Y-m-d'),
                'credit_limit' => round($creditLimit, 2),
                'credit_used_percent' => $creditLimit > 0
                    ? round(min($totalSpent / $creditLimit, 1) * 100, 1)
                    : null,
            ],
            'orders' => $orders->map(fn(Order $order) => [
                'orderNumber' => $order->orderNumber,
                'orderDate' => $order->orderDate?->format('Y-m-d'),
                'requiredDate' => $order->requiredDate?->format('Y-m-d'),
                'shippedDate' => $order->shippedDate?->format('Y-m-d'),
                'status' => $order->status,
                'item_count' => (int) $order->getAttribute('item_count'),
                'total_quantity' => (int) $order->getAttribute('total_quantity'),
                'order_total' => round((float) $order->getAttribute('order_total'), 2),
            ])->all(),
        ];
    }

    /**
     * List sales rep (pencarian + filter kantor/territory + pagination).
     *
     * Agregat per rep diambil lewat subquery korelasi supaya tidak ada fan-out:
     * `withCount('customers')` untuk jumlah customer, sedangkan revenue, order,
     * dan order terakhir dihitung dari `customers → orders → orderdetails`.
     * Rep tanpa customer tetap ikut tampil (nilai 0) supaya terlihat.
     *
     * Kolom base ditulis dalam satu `select([...])`: `select()` menimpa kolom
     * sebelumnya, sedangkan `selectRaw()`/`withCount()` menempel. Kalau base
     * kolom dipecah jadi beberapa `select()`, hanya kolom terakhir yang hidup.
     *
     * @param  array{search?: string|null, office?: string|null, territory?: string|null, perPage?: int}  $filters
     */
    public function salesReps(array $filters = []): LengthAwarePaginator
    {
        return $this->salesRepScope($filters)
            ->select([
                'employees.*',
                'offices.city AS office_city',
                'offices.country AS office_country',
                'offices.territory AS office_territory',
            ])
            ->selectRaw(
                '(SELECT COALESCE(SUM(od.quantityOrdered * od.priceEach), 0)
                  FROM orderdetails od
                  INNER JOIN orders o ON o.orderNumber = od.orderNumber
                  INNER JOIN customers c2 ON c2.customerNumber = o.customerNumber
                  WHERE c2.salesRepEmployeeNumber = employees.employeeNumber) AS total_revenue'
            )
            ->selectRaw(
                '(SELECT COUNT(*)
                  FROM orders o
                  INNER JOIN customers c2 ON c2.customerNumber = o.customerNumber
                  WHERE c2.salesRepEmployeeNumber = employees.employeeNumber) AS orders_count'
            )
            ->selectRaw(
                '(SELECT MAX(o.orderDate)
                  FROM orders o
                  INNER JOIN customers c2 ON c2.customerNumber = o.customerNumber
                  WHERE c2.salesRepEmployeeNumber = employees.employeeNumber) AS last_order_date'
            )
            ->withCount('customers')
            ->orderByDesc('total_revenue')
            ->orderBy('employees.lastName')
            ->paginate((int) ($filters['perPage'] ?? 15))
            ->withQueryString();
    }

    /**
     * KPI halaman sales rep.
     *
     * Semua angka mengikuti filter yang sama dengan tabel, kecuali
     * `unassigned_customers` yang memang status global (22 customer di dump
     * tidak punya salesRepEmployeeNumber) — tidak berubah oleh filter apa pun.
     *
     * @param  array{search?: string|null, office?: string|null, territory?: string|null}  $filters
     * @return array{
     *     total_reps: int,
     *     active_reps: int,
     *     idle_reps: int,
     *     covered_customers: int,
     *     total_orders: int,
     *     total_revenue: float,
     *     avg_revenue_per_rep: float,
     *     avg_order_value: float,
     *     unassigned_customers: int
     * }
     */
    public function salesRepKpis(array $filters = []): array
    {
        $totalReps = (int) $this->salesRepScope($filters)->count();
        $activeReps = (int) $this->salesRepScope($filters)->whereHas('customers')->count();

        $coveredCustomers = (int) Customer::query()
            ->whereIn('salesRepEmployeeNumber', $this->salesRepNumbers($filters))
            ->count();

        $orderStats = DB::table('orders')
            ->join('customers', 'customers.customerNumber', '=', 'orders.customerNumber')
            ->leftJoin('orderdetails', 'orderdetails.orderNumber', '=', 'orders.orderNumber')
            ->whereIn('customers.salesRepEmployeeNumber', $this->salesRepNumbers($filters))
            ->selectRaw('COUNT(DISTINCT orders.orderNumber) AS total_orders')
            ->selectRaw('COALESCE(SUM(orderdetails.quantityOrdered * orderdetails.priceEach), 0) AS total_revenue')
            ->first();

        $totalRevenue = (float) ($orderStats->total_revenue ?? 0);
        $totalOrders = (int) ($orderStats->total_orders ?? 0);

        return [
            'total_reps' => $totalReps,
            'active_reps' => $activeReps,
            'idle_reps' => max($totalReps - $activeReps, 0),
            'covered_customers' => $coveredCustomers,
            'total_orders' => $totalOrders,
            'total_revenue' => round($totalRevenue, 2),
            'avg_revenue_per_rep' => $activeReps > 0 ? round($totalRevenue / $activeReps, 2) : 0.0,
            'avg_order_value' => $totalOrders > 0 ? round($totalRevenue / $totalOrders, 2) : 0.0,
            'unassigned_customers' => (int) Customer::query()
                ->whereNull('salesRepEmployeeNumber')
                ->count(),
        ];
    }

    /**
     * Data agregat untuk chart halaman sales rep (bar / pie / line).
     *
     * Semua chart memakai filter yang sama dengan tabel supaya URL tetap
     * shareable — lihat docs/ARCHITECTURE.md §3.2.
     *
     * @param  array{search?: string|null, office?: string|null, territory?: string|null}  $filters
     * @return array{
     *     top_reps_by_revenue: array{labels: list<string>, data: list<float>},
     *     top_reps_by_customers: array{labels: list<string>, data: list<int>},
     *     revenue_by_territory: array{labels: list<string>, data: list<float>},
     *     revenue_by_product_line: array{labels: list<string>, data: list<float>},
     *     orders_by_status: array{labels: list<string>, data: list<int>},
     *     monthly_trend: array{labels: list<string>, orders: list<int>, revenue: list<float>}
     * }
     */
    public function salesRepCharts(array $filters = []): array
    {
        return [
            'top_reps_by_revenue' => $this->topRepsByRevenue($filters),
            'top_reps_by_customers' => $this->topRepsByCustomers($filters),
            'revenue_by_territory' => $this->revenueByTerritory($filters),
            'revenue_by_product_line' => $this->revenueByProductLine($filters),
            'orders_by_status' => $this->ordersByStatus($filters),
            'monthly_trend' => $this->salesRepMonthlySeries($filters),
        ];
    }

    /**
     * Opsi dropdown filter (kantor & territory) untuk form filter.
     *
     * @return array{
     *     offices: list<array{value: string, label: string, city: string, country: string, territory: string|null}>,
     *     territories: list<string>
     * }
     */
    public function salesRepFilterOptions(): array
    {
        return [
            'offices' => Office::query()
                ->orderBy('officeCode')
                ->get(['officeCode', 'city', 'country', 'territory'])
                ->map(fn(Office $office) => [
                    'value' => (string) $office->officeCode,
                    'label' => "{$office->officeCode} — {$office->city}, {$office->country}",
                    'city' => (string) $office->city,
                    'country' => (string) $office->country,
                    'territory' => $office->territory === null ? null : (string) $office->territory,
                ])->all(),
            'territories' => Office::query()
                ->orderBy('territory')
                ->distinct()
                ->pluck('territory')
                ->filter(fn($territory) => $territory !== null && $territory !== '')
                ->map(fn($territory) => (string) $territory)
                ->values()
                ->all(),
        ];
    }

    /**
     * Detail satu sales rep untuk modal: profil, agregat, customer, top produk.
     *
     * @return array{
     *     rep: array<string, mixed>,
     *     stats: array<string, mixed>,
     *     customers: list<array<string, mixed>>,
     *     top_products: list<array<string, mixed>>
     * }|null
     */
    public function salesRepDetail(int $employeeNumber): ?array
    {
        $rep = Employee::query()
            ->with(['office', 'manager'])
            ->find($employeeNumber);

        if (! $rep instanceof Employee) {
            return null;
        }

        $customers = Customer::query()
            ->where('customers.salesRepEmployeeNumber', $employeeNumber)
            ->select('customers.*')
            ->selectRaw(
                '(SELECT COUNT(*) FROM orders o WHERE o.customerNumber = customers.customerNumber) AS orders_count'
            )
            ->selectRaw(
                '(SELECT COALESCE(SUM(od.quantityOrdered * od.priceEach), 0)
                  FROM orderdetails od
                  INNER JOIN orders o ON o.orderNumber = od.orderNumber
                  WHERE o.customerNumber = customers.customerNumber) AS total_spent'
            )
            ->orderByDesc('total_spent')
            ->orderBy('customers.customerName')
            ->get();

        $orderStats = DB::table('orders')
            ->join('customers', 'customers.customerNumber', '=', 'orders.customerNumber')
            ->leftJoin('orderdetails', 'orderdetails.orderNumber', '=', 'orders.orderNumber')
            ->where('customers.salesRepEmployeeNumber', $employeeNumber)
            ->selectRaw('COUNT(DISTINCT orders.orderNumber) AS total_orders')
            ->selectRaw('COALESCE(SUM(orderdetails.quantityOrdered * orderdetails.priceEach), 0) AS total_revenue')
            ->selectRaw('COALESCE(SUM(orderdetails.quantityOrdered), 0) AS total_quantity')
            ->selectRaw('MIN(orders.orderDate) AS first_order_date')
            ->selectRaw('MAX(orders.orderDate) AS last_order_date')
            ->first();

        $topProducts = DB::table('orderdetails')
            ->join('orders', 'orders.orderNumber', '=', 'orderdetails.orderNumber')
            ->join('customers', 'customers.customerNumber', '=', 'orders.customerNumber')
            ->join('products', 'products.productCode', '=', 'orderdetails.productCode')
            ->where('customers.salesRepEmployeeNumber', $employeeNumber)
            ->select('products.productCode', 'products.productName', 'products.productLine')
            ->selectRaw('COALESCE(SUM(orderdetails.quantityOrdered * orderdetails.priceEach), 0) AS total_revenue')
            ->selectRaw('COALESCE(SUM(orderdetails.quantityOrdered), 0) AS total_quantity')
            ->groupBy('products.productCode', 'products.productName', 'products.productLine')
            ->orderByDesc('total_revenue')
            ->orderBy('products.productName')
            ->limit(self::TOP_LIMIT)
            ->get();

        $totalRevenue = (float) ($orderStats->total_revenue ?? 0);
        $totalOrders = (int) ($orderStats->total_orders ?? 0);
        $customerCount = $customers->count();
        $creditLimit = (float) $customers->sum(fn(Customer $customer) => (float) $customer->creditLimit);

        return [
            'rep' => [
                'employeeNumber' => $rep->employeeNumber,
                'name' => trim($rep->firstName . ' ' . $rep->lastName),
                'firstName' => $rep->firstName,
                'lastName' => $rep->lastName,
                'jobTitle' => $rep->jobTitle,
                'email' => $rep->email,
                'extension' => $rep->extension,
                'officeCode' => $rep->officeCode,
                'office' => $rep->office === null ? null : [
                    'city' => $rep->office->city,
                    'country' => $rep->office->country,
                    'territory' => $rep->office->territory,
                    'phone' => $rep->office->phone,
                ],
                'manager' => $rep->manager === null ? null : [
                    'name' => trim($rep->manager->firstName . ' ' . $rep->manager->lastName),
                    'jobTitle' => $rep->manager->jobTitle,
                    'email' => $rep->manager->email,
                ],
            ],
            'stats' => [
                'total_customers' => $customerCount,
                'total_orders' => $totalOrders,
                'total_revenue' => round($totalRevenue, 2),
                'avg_order_value' => $totalOrders > 0 ? round($totalRevenue / $totalOrders, 2) : 0.0,
                'avg_revenue_per_customer' => $customerCount > 0
                    ? round($totalRevenue / $customerCount, 2)
                    : 0.0,
                'total_quantity' => (int) ($orderStats->total_quantity ?? 0),
                'total_credit_limit' => round($creditLimit, 2),
                'credit_used_percent' => $creditLimit > 0
                    ? round(min($totalRevenue / $creditLimit, 1) * 100, 1)
                    : null,
                'first_order_date' => $orderStats->first_order_date ?? null,
                'last_order_date' => $orderStats->last_order_date ?? null,
            ],
            'customers' => $customers->map(fn(Customer $customer) => [
                'customerNumber' => $customer->customerNumber,
                'customerName' => $customer->customerName,
                'city' => $customer->city,
                'country' => $customer->country,
                'creditLimit' => round((float) $customer->creditLimit, 2),
                'orders_count' => (int) $customer->getAttribute('orders_count'),
                'total_spent' => round((float) $customer->getAttribute('total_spent'), 2),
            ])->all(),
            'top_products' => $topProducts->map(fn($product) => [
                'productCode' => $product->productCode,
                'productName' => $product->productName,
                'productLine' => $product->productLine,
                'total_quantity' => (int) $product->total_quantity,
                'total_revenue' => round((float) $product->total_revenue, 2),
            ])->all(),
        ];
    }

    /**
     * Bar chart: sales rep dengan revenue terbesar.
     *
     * @param  array<string, mixed>  $filters
     * @return array{labels: list<string>, data: list<float>}
     */
    private function topRepsByRevenue(array $filters): array
    {
        $rows = $this->salesRepScope($filters)
            ->leftJoin('customers as c2', 'c2.salesRepEmployeeNumber', '=', 'employees.employeeNumber')
            ->leftJoin('orders as o2', 'o2.customerNumber', '=', 'c2.customerNumber')
            ->leftJoin('orderdetails as od2', 'od2.orderNumber', '=', 'o2.orderNumber')
            ->selectRaw("CONCAT(employees.firstName, ' ', employees.lastName) AS label")
            ->selectRaw('COALESCE(SUM(od2.quantityOrdered * od2.priceEach), 0) AS total')
            ->groupBy('employees.employeeNumber', 'label')
            ->orderByDesc('total')
            ->orderBy('label')
            ->limit(self::TOP_LIMIT)
            ->get();

        return [
            'labels' => $rows->map(fn(Employee $row) => (string) $row->getAttribute('label'))->all(),
            'data' => $rows
                ->map(fn(Employee $row) => round((float) $row->getAttribute('total'), 2))
                ->all(),
        ];
    }

    /**
     * Bar chart: sales rep dengan customer terbanyak.
     *
     * @param  array<string, mixed>  $filters
     * @return array{labels: list<string>, data: list<int>}
     */
    private function topRepsByCustomers(array $filters): array
    {
        $rows = $this->salesRepScope($filters)
            ->leftJoin('customers as c2', 'c2.salesRepEmployeeNumber', '=', 'employees.employeeNumber')
            ->selectRaw("CONCAT(employees.firstName, ' ', employees.lastName) AS label")
            ->selectRaw('COUNT(c2.customerNumber) AS total')
            ->groupBy('employees.employeeNumber', 'label')
            ->orderByDesc('total')
            ->orderBy('label')
            ->limit(self::TOP_LIMIT)
            ->get();

        return [
            'labels' => $rows->map(fn(Employee $row) => (string) $row->getAttribute('label'))->all(),
            'data' => $rows->map(fn(Employee $row) => (int) $row->getAttribute('total'))->all(),
        ];
    }

    /**
     * Pie chart: sebaran revenue per territory kantor.
     *
     * Berbeda dari chart customer yang memakai bucket "Tanpa …" (lihat
     * docs/DATA_PIPELINE.md §8.3), territory kosong di sini **dibuang** — slice
     * placeholder cuma menambah kategori yang isinya bukan data. Tujuh office
     * pada dump semuanya punya territory, jadi tidak ada yang terbuang.
     *
     * @param  array<string, mixed>  $filters
     * @return array{labels: list<string>, data: list<float>}
     */
    private function revenueByTerritory(array $filters): array
    {
        $rows = $this->salesRepScope($filters)
            ->leftJoin('customers as c2', 'c2.salesRepEmployeeNumber', '=', 'employees.employeeNumber')
            ->leftJoin('orders as o2', 'o2.customerNumber', '=', 'c2.customerNumber')
            ->leftJoin('orderdetails as od2', 'od2.orderNumber', '=', 'o2.orderNumber')
            ->whereNotNull('offices.territory')
            ->where('offices.territory', '<>', '')
            ->select('offices.territory AS label')
            ->selectRaw('COALESCE(SUM(od2.quantityOrdered * od2.priceEach), 0) AS total')
            ->groupBy('offices.territory')
            ->orderByDesc('total')
            ->orderBy('offices.territory')
            ->get();

        return [
            'labels' => $rows->map(fn(Employee $row) => (string) $row->getAttribute('label'))->all(),
            'data' => $rows
                ->map(fn(Employee $row) => round((float) $row->getAttribute('total'), 2))
                ->all(),
        ];
    }

    /**
     * Pie chart: sebaran revenue per product line dari order milik sales rep.
     *
     * @param  array<string, mixed>  $filters
     * @return array{labels: list<string>, data: list<float>}
     */
    private function revenueByProductLine(array $filters): array
    {
        $rows = $this->repOrderScope($filters)
            ->join('orderdetails', 'orderdetails.orderNumber', '=', 'orders.orderNumber')
            ->join('products', 'products.productCode', '=', 'orderdetails.productCode')
            ->select('products.productLine')
            ->selectRaw('COALESCE(SUM(orderdetails.quantityOrdered * orderdetails.priceEach), 0) AS total')
            ->groupBy('products.productLine')
            ->orderByDesc('total')
            ->orderBy('products.productLine')
            ->get();

        return [
            'labels' => $rows->map(fn($row) => (string) $row->productLine)->all(),
            'data' => $rows
                ->map(fn($row) => round((float) $row->getAttribute('total'), 2))
                ->all(),
        ];
    }

    /**
     * Pie chart: sebaran order per status.
     *
     * @param  array<string, mixed>  $filters
     * @return array{labels: list<string>, data: list<int>}
     */
    private function ordersByStatus(array $filters): array
    {
        $rows = $this->repOrderScope($filters)
            ->select('orders.status')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('orders.status')
            ->orderByDesc('total')
            ->orderBy('orders.status')
            ->get();

        return [
            'labels' => $rows->map(fn(Order $row) => (string) $row->status)->all(),
            'data' => $rows->map(fn(Order $row) => (int) $row->getAttribute('total'))->all(),
        ];
    }

    /**
     * Line chart: tren order + revenue bulanan milik sales rep terpilih.
     *
     * @param  array<string, mixed>  $filters
     * @return array{labels: list<string>, orders: list<int>, revenue: list<float>}
     */
    private function salesRepMonthlySeries(array $filters): array
    {
        $ordersByMonth = [];

        $this->repOrderScope($filters)
            ->leftJoin('orderdetails', 'orderdetails.orderNumber', '=', 'orders.orderNumber')
            ->select('orders.orderDate')
            ->selectRaw('COUNT(DISTINCT orders.orderNumber) AS total_orders')
            ->selectRaw('COALESCE(SUM(orderdetails.quantityOrdered * orderdetails.priceEach), 0) AS revenue')
            ->groupBy('orders.orderDate')
            ->orderBy('orders.orderDate')
            ->get()
            ->each(function (Order $order) use (&$ordersByMonth): void {
                $month = substr((string) $order->getRawOriginal('orderDate'), 0, 7);

                $ordersByMonth[$month] ??= ['orders' => 0, 'revenue' => 0.0];
                $ordersByMonth[$month]['orders'] += (int) $order->getAttribute('total_orders');
                $ordersByMonth[$month]['revenue'] += (float) $order->getAttribute('revenue');
            });

        $months = $this->monthRange(array_keys($ordersByMonth));

        return [
            'labels' => $months,
            'orders' => array_map(
                fn(string $month): int => $ordersByMonth[$month]['orders'] ?? 0,
                $months,
            ),
            'revenue' => array_map(
                fn(string $month): float => round($ordersByMonth[$month]['revenue'] ?? 0.0, 2),
                $months,
            ),
        ];
    }

    /**
     * Base query sales rep + filter pencarian / kantor / territory.
     *
     * Hanya employee ber-`jobTitle` = Sales Rep yang masuk; sales manager tetap
     * bisa dibaca lewat relasi `manager()` di detail, tapi tidak punya customer
     * yang ditugaskan langsung.
     *
     * @param  array<string, mixed>  $filters
     */
    private function salesRepScope(array $filters): Builder
    {
        $search = trim((string) ($filters['search'] ?? ''));
        $office = trim((string) ($filters['office'] ?? ''));
        $territory = trim((string) ($filters['territory'] ?? ''));

        $query = Employee::query()
            ->where('employees.jobTitle', self::SALES_REP_JOB_TITLE)
            ->leftJoin('offices', 'offices.officeCode', '=', 'employees.officeCode');

        if ($search !== '') {
            $query->where(function (Builder $query) use ($search) {
                $query->where('employees.firstName', 'like', "%{$search}%")
                    ->orWhere('employees.lastName', 'like', "%{$search}%")
                    ->orWhere('employees.email', 'like', "%{$search}%")
                    ->orWhere('offices.city', 'like', "%{$search}%")
                    ->orWhere('offices.country', 'like', "%{$search}%")
                    ->orWhere('offices.territory', 'like', "%{$search}%");
            });
        }

        if ($office !== '') {
            $query->where('employees.officeCode', $office);
        }

        if ($territory !== '') {
            $query->where('offices.territory', $territory);
        }

        return $query;
    }

    /**
     * Subquery `employeeNumber` sales rep yang lolos filter — dipakai sebagai
     * `WHERE ... IN (...)` supaya agregat order hanya menghitung customer milik
     * rep yang sedang difilter.
     *
     * @param  array<string, mixed>  $filters
     */
    private function salesRepNumbers(array $filters): Builder
    {
        return $this->salesRepScope($filters)->select('employees.employeeNumber');
    }

    /**
     * Base query order milik customer yang ditugaskan ke sales rep terpilih.
     *
     * @param  array<string, mixed>  $filters
     */
    private function repOrderScope(array $filters): Builder
    {
        return Order::query()
            ->join('customers', 'customers.customerNumber', '=', 'orders.customerNumber')
            ->whereIn('customers.salesRepEmployeeNumber', $this->salesRepNumbers($filters));
    }

    /**
     * Bar chart: negara dengan customer terbanyak.
     *
     * @return array{labels: list<string>, data: list<int>}
     */
    private function topCountries(string $search): array
    {
        $rows = $this->customerScope($search)
            ->select('customers.country')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('customers.country')
            ->orderByDesc('total')
            ->orderBy('customers.country')
            ->limit(self::TOP_LIMIT)
            ->get();

        return [
            'labels' => $rows->map(fn(Customer $row) => (string) $row->country)->all(),
            'data' => $rows->map(fn(Customer $row) => (int) $row->getAttribute('total'))->all(),
        ];
    }

    /**
     * Pie chart: sebaran customer per segment credit limit.
     *
     * `ELSE` wajib ada — tanpa itu bucket NULL hilang dari chart, lihat
     * docs/DATA_PIPELINE.md §8.3.
     *
     * @return array{labels: list<string>, data: list<int>}
     */
    private function creditLimitSegments(string $search): array
    {
        $segments = $this->customerScope($search)
            ->selectRaw(
                "CASE
                    WHEN creditLimit IS NULL THEN 'Tanpa credit limit'
                    WHEN creditLimit < 50000 THEN '< 50.000'
                    WHEN creditLimit <= 100000 THEN '50.000 - 100.000'
                    ELSE '> 100.000'
                END AS segment"
            )
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('segment')
            ->get();

        $buckets = [];

        foreach ($segments as $segment) {
            $buckets[(string) $segment->getAttribute('segment')] = (int) $segment->getAttribute('total');
        }

        $buckets = array_filter($buckets, fn(int $total) => $total > 0);

        return [
            'labels' => array_keys($buckets),
            'data' => array_values($buckets),
        ];
    }

    /**
     * Pie chart: distribusi customer per sales rep (tanpa sales rep jadi slice sendiri).
     *
     * @return array{labels: list<string>, data: list<int>}
     */
    private function salesRepDistribution(string $search): array
    {
        $rows = $this->customerScope($search)
            ->leftJoin('employees', 'employees.employeeNumber', '=', 'customers.salesRepEmployeeNumber')
            ->selectRaw("COALESCE(CONCAT(employees.firstName, ' ', employees.lastName), 'Tanpa sales rep') AS label")
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('label')
            ->orderByDesc('total')
            ->orderBy('label')
            ->get();

        return $this->withOtherSlice($rows, self::SALES_REP_SLICES);
    }

    /**
     * Bar chart: customer dengan total belanja terbesar.
     *
     * @return array{labels: list<string>, data: list<float>}
     */
    private function topSpenders(string $search): array
    {
        $rows = $this->customerScope($search)
            ->leftJoin('orders', 'orders.customerNumber', '=', 'customers.customerNumber')
            ->leftJoin('orderdetails', 'orderdetails.orderNumber', '=', 'orders.orderNumber')
            ->select('customers.customerNumber', 'customers.customerName')
            ->selectRaw('COALESCE(SUM(orderdetails.quantityOrdered * orderdetails.priceEach), 0) AS total_spent')
            ->groupBy('customers.customerNumber', 'customers.customerName')
            ->orderByDesc('total_spent')
            ->orderBy('customers.customerName')
            ->limit(self::TOP_LIMIT)
            ->get();

        return [
            'labels' => $rows->map(fn(Customer $row) => (string) $row->customerName)->all(),
            'data' => $rows
                ->map(fn(Customer $row) => round((float) $row->getAttribute('total_spent'), 2))
                ->all(),
        ];
    }

    /**
     * Dua line chart berbagi sumbu bulan: tren order (jumlah + revenue) dan
     * tren registrasi customer (berdasarkan order pertama).
     *
     * @return array{
     *     order_trend: array{labels: list<string>, orders: list<int>, revenue: list<float>},
     *     customer_growth: array{labels: list<string>, data: list<int>}
     * }
     */
    private function monthlySeries(string $search): array
    {
        $ordersByMonth = [];
        $growthByMonth = [];

        $this->orderScope($search)
            ->leftJoin('orderdetails', 'orderdetails.orderNumber', '=', 'orders.orderNumber')
            ->select('orders.orderDate')
            ->selectRaw('COUNT(DISTINCT orders.orderNumber) AS total_orders')
            ->selectRaw('COALESCE(SUM(orderdetails.quantityOrdered * orderdetails.priceEach), 0) AS revenue')
            ->groupBy('orders.orderDate')
            ->orderBy('orders.orderDate')
            ->get()
            ->each(function (Order $order) use (&$ordersByMonth): void {
                $month = substr((string) $order->getRawOriginal('orderDate'), 0, 7);

                $ordersByMonth[$month] ??= ['orders' => 0, 'revenue' => 0.0];
                $ordersByMonth[$month]['orders'] += (int) $order->getAttribute('total_orders');
                $ordersByMonth[$month]['revenue'] += (float) $order->getAttribute('revenue');
            });

        $this->orderScope($search)
            ->select('orders.customerNumber')
            ->selectRaw('MIN(orders.orderDate) AS first_order_date')
            ->groupBy('orders.customerNumber')
            ->get()
            ->each(function (Order $order) use (&$growthByMonth): void {
                $month = substr((string) $order->getAttribute('first_order_date'), 0, 7);

                $growthByMonth[$month] = ($growthByMonth[$month] ?? 0) + 1;
            });

        $months = $this->monthRange([
            ...array_keys($ordersByMonth),
            ...array_keys($growthByMonth),
        ]);

        return [
            'order_trend' => [
                'labels' => $months,
                'orders' => array_map(
                    fn(string $month): int => $ordersByMonth[$month]['orders'] ?? 0,
                    $months,
                ),
                'revenue' => array_map(
                    fn(string $month): float => round($ordersByMonth[$month]['revenue'] ?? 0.0, 2),
                    $months,
                ),
            ],
            'customer_growth' => [
                'labels' => $months,
                'data' => array_map(
                    fn(string $month): int => $growthByMonth[$month] ?? 0,
                    $months,
                ),
            ],
        ];
    }

    /**
     * Potong slice setelah $limit dan jumlahkan sisanya jadi satu label.
     *
     * @param  Collection<int, mixed>  $rows
     * @return array{labels: list<string>, data: list<int>}
     */
    private function withOtherSlice(Collection $rows, int $limit): array
    {
        $top = $rows->take($limit);
        $rest = $rows->slice($limit);

        $labels = $top->map(fn($row) => (string) $row->getAttribute('label'))->all();
        $data = $top->map(fn($row) => (int) $row->getAttribute('total'))->all();

        if ($rest->isNotEmpty()) {
            $labels[] = 'Lainnya';
            $data[] = (int) $rest->sum('total');
        }

        return [
            'labels' => $labels,
            'data' => $data,
        ];
    }

    /**
     * Base query customer + filter pencarian.
     */
    private function customerScope(string $search): Builder
    {
        return $this->searchScope(Customer::query(), $search);
    }

    /**
     * Base query order yang sudahjoined ke customer, supaya filter pencarian
     * tetap bisa dipakai pada agregat order.
     */
    private function orderScope(string $search): Builder
    {
        return $this->searchScope(
            Order::query()->join('customers', 'customers.customerNumber', '=', 'orders.customerNumber'),
            $search,
        );
    }

    /**
     * Filter pencarian global (nama, contact, kota, negara). Dipakai tabel dan
     * chart sekaligus supaya keduanya menolak input yang sama.
     */
    private function searchScope(Builder $query, string $search): Builder
    {
        if ($search === '') {
            return $query;
        }

        return $query->where(function (Builder $query) use ($search) {
            $query->where('customers.customerName', 'like', "%{$search}%")
                ->orWhere('customers.contactFirstName', 'like', "%{$search}%")
                ->orWhere('customers.contactLastName', 'like', "%{$search}%")
                ->orWhere('customers.city', 'like', "%{$search}%")
                ->orWhere('customers.country', 'like', "%{$search}%");
        });
    }

    /**
     * Deret bulan (YYYY-MM) dari bulan pertama sampai terakhir, termasuk bulan
     * yang tidak ada order supaya garis line chart tidak terputus.
     *
     * @param  list<string>  $months
     * @return list<string>
     */
    private function monthRange(array $months): array
    {
        $months = array_values(array_unique(array_filter($months)));

        if ($months === []) {
            return [];
        }

        sort($months);

        $last = end($months);
        $cursor = reset($months);
        $range = [];

        while ($cursor <= $last && count($range) < self::MAX_MONTHS) {
            $range[] = $cursor;
            $cursor = date('Y-m', strtotime($cursor . '-01 +1 month'));
        }

        return $range;
    }
}
