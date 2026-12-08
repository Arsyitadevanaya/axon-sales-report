<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import ChartCard from '@/Components/ChartCard.vue';
import { computed } from 'vue';

const props = defineProps({
    filters: { type: Object, required: true },
    availableYears: { type: Array, required: true },
    kpis: { type: Object, required: true },
    salesTrend: { type: Array, required: true },
    orderStatus: { type: Array, required: true },
    topProducts: { type: Array, required: true },
});

const chartData = computed(() => ({
    labels: props.salesTrend.map((item) => item.month),
    datasets: [
        {
            label: 'Revenue',
            data: props.salesTrend.map((item) => item.revenue),
            borderColor: '#6366f1',
            backgroundColor: 'rgba(99, 102, 241, 0.12)',
            pointBackgroundColor: '#6366f1',
            pointBorderColor: '#ffffff',
            pointBorderWidth: 3,
            pointRadius: 5,
            pointHoverRadius: 8,
            borderWidth: 3,
            fill: true,
            tension: 0.4,
        },
    ],
}));

console.log('Sales Trend:', props.salesTrend);
console.log('Chart Data:', chartData.value);

const orderStatusChartData = computed(() => ({
    labels: props.orderStatus.map((item) => item.status),
        datasets: [
            {
                data: props.orderStatus.map((item) => item.total),
                backgroundColor: [
                    '#6366f1',
                    '#06b6d4',
                    '#10b981',
                    '#f59e0b',
                    '#f43f5e',
                    '#8b5cf6',
                ],
                borderColor: '#ffffff',
                borderWidth: 3,
                hoverOffset: 10,
            },
        ],
}));

const chartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            display: false,
        },
    },
    scales: {
        y: {
            beginAtZero: true,
            ticks: {
                callback: (value) => `$${Number(value).toLocaleString()}`,
            },
        },
    },
};

const orderStatusChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'bottom',
        },
    },
};
</script>

<template>

    <Head title="Overview" />

    <AuthenticatedLayout>
        <div class="py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-6">
                    <h1 class="text-2xl font-bold text-gray-900">
                        Overview
                    </h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Ringkasan performa penjualan Axon.
                    </p>
                </div>

        <div class="flex items-center gap-3 mb-6">
            <label for="year" class="text-sm font-medium text-gray-700">
                Filter Tahun:
            </label>

            <select
                id="year"
                :value="filters.year ?? ''"
                @change="$inertia.get(route('dashboard'), { year: $event.target.value || null }, { preserveState: true, preserveScroll: true })"
                class="rounded-lg border-gray-300 text-sm shadow-sm focus:border-indigo-500 focus:ring-indigo-500"
            >
                <option value="">Semua Tahun</option>
                <option
                    v-for="year in availableYears"
                    :key="year"
                    :value="year"
                >
                    {{ year }}
                </option>
            </select>
        </div>

                <div class="grid grid-cols-1 gap-5 sm:grid-cols-2 xl:grid-cols-4">
                    <!-- Total Customers -->
                    <div class="group rounded-2xl border border-blue-100 bg-gradient-to-br from-white to-blue-50/70 p-5 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:shadow-lg">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Total Customers</p>
                                <p class="mt-3 text-3xl font-bold tracking-tight text-gray-900">
                                    {{ Number(kpis.total_customers).toLocaleString('en-US') }}
                                </p>
                                <p class="mt-2 text-xs text-gray-500">Jumlah seluruh customer</p>
                            </div>
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-blue-100 text-blue-600 transition-transform group-hover:scale-110">
                                <i class="pi pi-users text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-5 h-1 w-12 rounded-full bg-blue-500"></div>
                    </div>

                    <!-- Total Orders -->
                    <div class="group rounded-2xl border border-violet-100 bg-gradient-to-br from-white to-violet-50/70 p-5 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:shadow-lg">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Total Orders</p>
                                <p class="mt-3 text-3xl font-bold tracking-tight text-gray-900">
                                    {{ Number(kpis.total_orders).toLocaleString('en-US') }}
                                </p>
                                <p class="mt-2 text-xs text-gray-500">Jumlah seluruh pesanan</p>
                            </div>
                            <div class="flex h-12 w-12 items-center justify-center rounded-xl bg-violet-100 text-violet-600 transition-transform group-hover:scale-110">
                                <i class="pi pi-shopping-cart text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-5 h-1 w-12 rounded-full bg-violet-500"></div>
                    </div>

                    <!-- Total Revenue -->
                    <div class="group rounded-2xl border border-emerald-100 bg-gradient-to-br from-white to-emerald-50/70 p-5 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:shadow-lg">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Total Revenue</p>
                                <p class="mt-3 break-words text-2xl font-bold tracking-tight text-gray-900">
                                    ${{ Number(kpis.total_revenue).toLocaleString('en-US', { maximumFractionDigits: 2 }) }}
                                </p>
                                <p class="mt-2 text-xs text-gray-500">Total pendapatan penjualan</p>
                            </div>
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-emerald-100 text-emerald-600 transition-transform group-hover:scale-110">
                                <i class="pi pi-dollar text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-5 h-1 w-12 rounded-full bg-emerald-500"></div>
                    </div>

                    <!-- Average Order Value -->
                    <div class="group rounded-2xl border border-orange-100 bg-gradient-to-br from-white to-orange-50/70 p-5 shadow-sm transition-all duration-200 hover:-translate-y-1 hover:shadow-lg">
                        <div class="flex items-start justify-between">
                            <div>
                                <p class="text-sm font-medium text-gray-500">Average Order Value</p>
                                <p class="mt-3 break-words text-2xl font-bold tracking-tight text-gray-900">
                                    ${{ Number(kpis.avg_order_value).toLocaleString('en-US', { maximumFractionDigits: 2 }) }}
                                </p>
                                <p class="mt-2 text-xs text-gray-500">Rata-rata nilai per pesanan</p>
                            </div>
                            <div class="flex h-12 w-12 shrink-0 items-center justify-center rounded-xl bg-orange-100 text-orange-600 transition-transform group-hover:scale-110">
                                <i class="pi pi-chart-line text-xl"></i>
                            </div>
                        </div>
                        <div class="mt-5 h-1 w-12 rounded-full bg-orange-500"></div>
                    </div>
                </div>

                <div class="mt-6">
                    <ChartCard
                        title="Monthly Revenue Trend"
                        subtitle="Tren pendapatan penjualan setiap bulan"
                        type="line"
                        :data="chartData"
                        :options="chartOptions"
                        height="h-80"
                    />
                </div>

                <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <!-- Order Status -->
                    <ChartCard
                        title="Order Status"
                        subtitle="Distribusi status pesanan."
                        type="doughnut"
                        :data="orderStatusChartData"
                        height="h-80"
                        :options="orderStatusChartOptions"
                    />

                    <!-- Top Products -->
                    <div class="rounded-lg bg-white p-4 shadow-sm sm:p-5">
                        <div class="mb-4">
                            <h3 class="text-sm font-semibold text-gray-900">
                                Top Products
                            </h3>
                            <p class="mt-0.5 text-xs text-gray-500">
                                Produk dengan revenue tertinggi.
                            </p>
                        </div>

                        <div class="overflow-x-auto">
                            <table class="w-full border-collapse text-left text-sm text-gray-700">
                                <thead class="bg-gray-50/90">
                                    <tr class="border-b border-gray-200">
                                        <th class="whitespace-nowrap px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-gray-500">Product</th>
                                        <th class="whitespace-nowrap px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-gray-500">Qty</th>
                                        <th class="whitespace-nowrap px-5 py-3.5 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">Revenue</th>
                                    </tr>
                                </thead>

                                <tbody class="divide-y divide-gray-100 bg-white">
                                    <tr
                                        v-for="(product, index) in topProducts"
                                        :key="product.product_name"
                                        class="transition-colors hover:bg-gray-50/80"
                                    >
                                        <td class="px-5 py-3.5 align-middle">
                                            <div class="flex items-center gap-3">
                                                <span
                                                    class="flex h-8 w-8 shrink-0 items-center justify-center rounded-lg bg-indigo-50 text-xs font-bold text-indigo-600"
                                                >
                                                    {{ index + 1 }}
                                                </span>
                                                <span class="font-medium text-gray-800">
                                                    {{ product.product_name }}
                                                </span>
                                            </div>
                                        </td>

                                        <td class="px-5 py-3.5 align-middle text-gray-600">
                                            {{ Number(product.total_quantity).toLocaleString('en-US') }}
                                        </td>

                                        <td class="px-5 py-3.5 text-right align-middle font-semibold text-emerald-600">
                                            ${{ Number(product.revenue).toLocaleString('en-US', { maximumFractionDigits: 2 }) }}
                                        </td>
                                    </tr>

                                    <tr v-if="topProducts.length === 0">
                                        <td colspan="3" class="px-5 py-10 text-center text-sm text-gray-400">
                                            Belum ada data produk.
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
