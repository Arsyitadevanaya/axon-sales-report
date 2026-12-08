<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import Chart from 'primevue/chart';
import { computed } from 'vue';

const props = defineProps({
    orderTrend: {
        type: Array,
        required: true,
    },
    orderStatus: {
        type: Array,
        required: true,
    },
});

const totalOrders = computed(() =>
    props.orderStatus.reduce((total, item) => total + item.total, 0)
);

const shippedOrders = computed(() =>
    props.orderStatus.find((item) => item.status === 'Shipped')?.total ?? 0
);

const cancelledOrders = computed(() =>
    props.orderStatus.find((item) => item.status === 'Cancelled')?.total ?? 0
);

const inProcessOrders = computed(() =>
    props.orderStatus.find((item) => item.status === 'In Process')?.total ?? 0
);

const orderTrendChartData = computed(() => ({
    labels: props.orderTrend.map((item) => item.month),
    datasets: [
        {
            label: 'Total Orders',
            data: props.orderTrend.map((item) => item.total_orders),
            fill: false,
            tension: 0.4,
        },
    ],
}));

const orderTrendChartOptions = {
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
                precision: 0,
            },
        },
    },
};

const orderStatusChartData = computed(() => ({
    labels: props.orderStatus.map((item) => item.status),
    datasets: [
        {
            data: props.orderStatus.map((item) => item.total),
        },
    ],
}));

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

    <Head title="Order Trends" />

    <AuthenticatedLayout>
        <div class="py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-6">
                    <h1 class="text-2xl font-bold text-gray-900">
                        Order Trends
                    </h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Ringkasan tren dan status pesanan.
                    </p>
                </div>

                <!-- KPI -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-2 lg:grid-cols-4">
                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Total Orders</p>
                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            {{ totalOrders }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Shipped</p>
                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            {{ shippedOrders }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">Cancelled</p>
                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            {{ cancelledOrders }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">In Process</p>
                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            {{ inProcessOrders }}
                        </p>
                    </div>
                </div>

                <!-- Order Trend -->
                <div class="mt-6 rounded-xl bg-white p-5 shadow-sm">
                    <div class="mb-4">
                        <h2 class="text-lg font-semibold text-gray-900">
                            Order Trend
                        </h2>
                        <p class="text-sm text-gray-500">
                            Jumlah pesanan per bulan.
                        </p>
                    </div>

                    <div class="h-80">
                        <Chart type="line" :data="orderTrendChartData" :options="orderTrendChartOptions"
                            class="h-full" />
                    </div>
                </div>

                <!-- Order Status -->
                <div class="mt-6 rounded-xl bg-white p-5 shadow-sm">
                    <div class="mb-4">
                        <h2 class="text-lg font-semibold text-gray-900">
                            Order Status
                        </h2>
                        <p class="text-sm text-gray-500">
                            Distribusi pesanan berdasarkan status.
                        </p>
                    </div>

                    <div class="mx-auto h-80 max-w-xl">
                        <Chart type="doughnut" :data="orderStatusChartData" :options="orderStatusChartOptions"
                            class="h-full" />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
