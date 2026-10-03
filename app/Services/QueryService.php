<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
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

    public function salesTrend(): array{
        return DB::table('orders')
        ->join('orderdetails', 'orders.orderNumber', '=', 'orderdetails.orderNumber')
        ->selectRaw("DATE_FORMAT(orders.orderDate, '%Y-%m') AS month")
        ->selectRaw('SUM(orderdetails.quantityOrdered * orderdetails.priceEach) AS revenue')
        ->groupByRaw("DATE_FORMAT(orders.orderDate, '%Y-%m')")
        ->orderBy('month')
        ->get()
        ->map(fn ($item) => [
            'month' => $item->month,
            'revenue' => round((float) $item->revenue, 2),
        ])
        ->toArray();
    }

    public function orderTrend(): array
    {
        return DB::table('orders')
            ->selectRaw("DATE_FORMAT(orderDate, '%Y-%m') AS month")
            ->selectRaw('COUNT(*) AS total_orders')
            ->groupByRaw("DATE_FORMAT(orderDate, '%Y-%m')")
            ->orderBy('month')
            ->get()
            ->map(fn ($item) => [
                'month' => $item->month,
                'total_orders' => (int) $item->total_orders,
            ])
            ->toArray();
    }

    public function orderStatus(): array
    {
        return DB::table('orders')
            ->select('status')
            ->selectRaw('COUNT(*) AS total')
            ->groupBy('status')
            ->orderByDesc('total')
            ->get()
            ->map(fn ($item) => [
                'status' => $item->status,
                'total' => (int) $item->total,
            ])
            ->toArray();
    }

    public function topProducts(): array
    {
        return DB::table('orderdetails')
            ->join(
                'products',
                'orderdetails.productCode',
                '=',
                'products.productCode'
            )
            ->select(
                'products.productName'
            )
            ->selectRaw('SUM(orderdetails.quantityOrdered) AS total_quantity')
            ->selectRaw('SUM(orderdetails.quantityOrdered * orderdetails.priceEach) AS revenue')
            ->groupBy('products.productCode', 'products.productName')
            ->orderByDesc('revenue')
            ->limit(5)
            ->get()
            ->map(fn ($item) => [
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
            ->map(fn ($item) => [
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
            ->map(fn ($item) => [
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
            ->map(fn ($item) => [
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
            ->map(fn ($item) => [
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
        ->map(fn ($item) => [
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
        public function orderDetails(): array
    {
        return DB::table('orders')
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
            )
            ->orderByDesc('orders.orderDate')
            ->get()
            ->map(function ($order) {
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
                    ->map(fn ($item) => [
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
            })
            ->toArray();
    }
}
