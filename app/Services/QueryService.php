<?php

namespace App\Services;

use App\Models\Customer;
use App\Models\Order;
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
        $orderDates = $orders->map(fn (Order $order) => $order->orderDate)->sort();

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
                    'name' => trim($customer->salesRep->firstName.' '.$customer->salesRep->lastName),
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
            'orders' => $orders->map(fn (Order $order) => [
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
            'labels' => $rows->map(fn (Customer $row) => (string) $row->country)->all(),
            'data' => $rows->map(fn (Customer $row) => (int) $row->getAttribute('total'))->all(),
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

        $buckets = array_filter($buckets, fn (int $total) => $total > 0);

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
            'labels' => $rows->map(fn (Customer $row) => (string) $row->customerName)->all(),
            'data' => $rows
                ->map(fn (Customer $row) => round((float) $row->getAttribute('total_spent'), 2))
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
                    fn (string $month): int => $ordersByMonth[$month]['orders'] ?? 0,
                    $months,
                ),
                'revenue' => array_map(
                    fn (string $month): float => round($ordersByMonth[$month]['revenue'] ?? 0.0, 2),
                    $months,
                ),
            ],
            'customer_growth' => [
                'labels' => $months,
                'data' => array_map(
                    fn (string $month): int => $growthByMonth[$month] ?? 0,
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

        $labels = $top->map(fn ($row) => (string) $row->getAttribute('label'))->all();
        $data = $top->map(fn ($row) => (int) $row->getAttribute('total'))->all();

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
            $cursor = date('Y-m', strtotime($cursor.'-01 +1 month'));
        }

        return $range;
    }
}
