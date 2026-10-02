<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import Chart from 'primevue/chart';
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

const chartData = computed(() => ({
    labels: props.salesTrend.map((item) => item.month),
    datasets: [
        {
            label: 'Revenue',
            data: props.salesTrend.map((item) => item.revenue),
            fill: false,
            tension: 0.4,
        },
    ],
}));

const orderStatusChartData = computed(() => ({
    labels: props.orderStatus.map((item) => item.status),
    datasets: [
        {
            data: props.orderStatus.map((item) => item.total),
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

                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Total Customers</p>
                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            {{ kpis.total_customers }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Total Orders</p>
                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            {{ kpis.total_orders }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Total Revenue</p>
                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            ${{ kpis.total_revenue.toLocaleString() }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Average Order Value</p>
                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            ${{ kpis.avg_order_value.toLocaleString() }}
                        </p>
                    </div>
                </div>

                <div class="mt-6 rounded-xl bg-white p-5 shadow-sm">
                    <div class="mb-4">
                        <h2 class="text-lg font-semibold text-gray-900">
                            Monthly Revenue Trend
                        </h2>
                        <p class="text-sm text-gray-500">
                            Revenue penjualan per bulan.
                        </p>
                    </div>

                    <div class="h-80">
                        <Chart type="line" :data="chartData" :options="chartOptions" class="h-full" />
                    </div>
                    <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">
                        <!-- Order Status -->
                        <div class="rounded-xl bg-white p-5 shadow-sm">
                            <div class="mb-4">
                                <h2 class="text-lg font-semibold text-gray-900">
                                    Order Status
                                </h2>
                                <p class="text-sm text-gray-500">
                                    Distribusi status pesanan.
                                </p>
                            </div>

                            <div class="h-80">
                                <Chart type="doughnut" :data="orderStatusChartData" :options="orderStatusChartOptions"
                                    class="h-full" />
                            </div>
                        </div>

                        <!-- Top Products -->
                        <div class="rounded-xl bg-white p-5 shadow-sm">
                            <div class="mb-4">
                                <h2 class="text-lg font-semibold text-gray-900">
                                    Top Products
                                </h2>
                                <p class="text-sm text-gray-500">
                                    Produk dengan revenue tertinggi.
                                </p>
                            </div>

                            <div class="overflow-x-auto">
                                <table class="w-full text-left text-sm">
                                    <thead>
                                        <tr class="border-b text-gray-500">
                                            <th class="px-3 py-3 font-medium">
                                                Product
                                            </th>
                                            <th class="px-3 py-3 font-medium">
                                                Qty
                                            </th>
                                            <th class="px-3 py-3 font-medium">
                                                Revenue
                                            </th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <tr v-for="product in topProducts" :key="product.product_name"
                                            class="border-b last:border-b-0">
                                            <td class="px-3 py-3 font-medium text-gray-900">
                                                {{ product.product_name }}
                                            </td>

                                            <td class="px-3 py-3 text-gray-600">
                                                {{ product.total_quantity }}
                                            </td>

                                            <td class="px-3 py-3 text-gray-600">
                                                ${{ Number(product.revenue).toLocaleString() }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
