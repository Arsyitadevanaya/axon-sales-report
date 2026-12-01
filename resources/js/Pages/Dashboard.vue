<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ChartCard from '@/Components/ChartCard.vue';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    kpis: {
        type: Object,
        required: true,
    },
    salesTrend: {
        type: Array,
        required: true,
    },
    orderStatus: {
        type: Array,
        required: true,
    },
    topProducts: {
        type: Array,
        required: true,
    },
});

const formatNumber = (value) => new Intl.NumberFormat('en-US').format(Number(value) || 0);

const formatCurrency = (value) =>
    new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 0,
    }).format(Number(value) || 0);

const statusColors = {
    Shipped: '#10b981',
    Resolved: '#06b6d4',
    'In Process': '#f59e0b',
    'On Hold': '#f97316',
    Disputed: '#ef4444',
    Cancelled: '#64748b',
};

const kpiCards = computed(() => [
    { label: 'Total Customers', value: formatNumber(props.kpis.total_customers) },
    { label: 'Total Orders', value: formatNumber(props.kpis.total_orders) },
    { label: 'Total Revenue', value: formatCurrency(props.kpis.total_revenue) },
    { label: 'Average Order Value', value: formatCurrency(props.kpis.avg_order_value) },
]);

const chartData = computed(() => ({
    labels: props.salesTrend.map((item) => item.month),
    datasets: [
        {
            label: 'Revenue',
            data: props.salesTrend.map((item) => Number(item.revenue) || 0),
            borderColor: '#2563eb',
            backgroundColor: 'rgba(37, 99, 235, 0.1)',
            fill: true,
            tension: 0.35,
            borderWidth: 2,
            pointRadius: 2.5,
            pointHoverRadius: 4,
        },
    ],
}));

const orderStatusChartData = computed(() => ({
    labels: props.orderStatus.map((item) => item.status),
    datasets: [
        {
            data: props.orderStatus.map((item) => Number(item.total) || 0),
            backgroundColor: props.orderStatus.map((item) => statusColors[item.status] ?? '#94a3b8'),
            borderWidth: 0,
            hoverOffset: 6,
        },
    ],
}));

const chartOptions = {
    scales: {
        y: {
            ticks: {
                callback: (value) => formatCurrency(value),
            },
        },
    },
    plugins: {
        tooltip: {
            callbacks: {
                label: (context) => `Revenue: ${formatCurrency(context.parsed.y)}`,
            },
        },
    },
};
</script>

<template>
    <Head title="Overview" />

    <AuthenticatedLayout>
        <div class="py-6 sm:py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        v-for="card in kpiCards"
                        :key="card.label"
                        class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
                    >
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                            {{ card.label }}
                        </p>
                        <p class="mt-2 text-2xl font-semibold tabular-nums text-gray-900">
                            {{ card.value }}
                        </p>
                    </div>
                </div>

                <ChartCard
                    title="Monthly Revenue Trend"
                    subtitle="Pendapatan penjualan per bulan"
                    type="line"
                    height="h-80"
                    :data="chartData"
                    :options="chartOptions"
                />

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-5">
                    <ChartCard
                        class="lg:col-span-2"
                        title="Order Status"
                        subtitle="Distribusi status seluruh pesanan"
                        type="doughnut"
                        height="h-80"
                        :data="orderStatusChartData"
                    />

                    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm lg:col-span-3">
                        <div class="border-b border-gray-100 px-5 py-4">
                            <h3 class="text-sm font-semibold text-gray-900">
                                Top Products
                            </h3>
                            <p class="mt-0.5 text-xs text-gray-500">
                                Produk dengan kontribusi revenue tertinggi
                            </p>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse text-left text-sm text-gray-700">
                                <thead class="bg-gray-50/90">
                                    <tr class="border-b border-gray-200">
                                        <th class="w-12 px-5 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                            #
                                        </th>
                                        <th class="px-5 py-3 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                            Product
                                        </th>
                                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                            Qty
                                        </th>
                                        <th class="px-5 py-3 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                            Revenue
                                        </th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-gray-100">
                                    <tr
                                        v-for="(product, index) in topProducts"
                                        :key="product.product_name"
                                        class="transition-colors hover:bg-gray-50/80"
                                    >
                                        <td class="px-5 py-3.5 text-xs font-semibold text-gray-400">
                                            {{ index + 1 }}
                                        </td>
                                        <td class="px-5 py-3.5 font-medium text-gray-900">
                                            {{ product.product_name }}
                                        </td>
                                        <td class="px-5 py-3.5 text-right tabular-nums text-gray-600">
                                            {{ formatNumber(product.total_quantity) }}
                                        </td>
                                        <td class="px-5 py-3.5 text-right font-medium tabular-nums text-gray-900">
                                            {{ formatCurrency(product.revenue) }}
                                        </td>
                                    </tr>
                                </tbody>
                            </table>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
