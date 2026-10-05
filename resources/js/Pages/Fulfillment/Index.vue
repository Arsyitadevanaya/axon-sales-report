<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import Chart from 'primevue/chart';
import { computed } from 'vue';

const props = defineProps({
    fulfillmentKpis: {
        type: Object,
        required: true,
    },
    fulfillmentStatus: {
        type: Array,
        required: true,
    },
    shipmentTrend: {
        type: Array,
        required: true,
    },
});

const statusChartData = computed(() => ({
    labels: props.fulfillmentStatus.map((item) => item.status),
    datasets: [
        {
            data: props.fulfillmentStatus.map((item) => item.total),
        },
    ],
}));

const statusChartOptions = {
    responsive: true,
    maintainAspectRatio: false,
    plugins: {
        legend: {
            position: 'bottom',
        },
    },
};

const shipmentTrendChartData = computed(() => ({
    labels: props.shipmentTrend.map((item) => item.month),
    datasets: [
        {
            label: 'Shipments',
            data: props.shipmentTrend.map(
                (item) => item.total_shipments
            ),
            fill: false,
            tension: 0.4,
        },
    ],
}));

const shipmentTrendChartOptions = {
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
</script>

<template>

    <Head title="Fulfillment" />

    <AuthenticatedLayout>
        <div class="py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

                <!-- Header -->
                <div class="mb-6">
                    <h1 class="text-2xl font-bold text-gray-900">
                        Fulfillment
                    </h1>

                    <p class="mt-1 text-sm text-gray-500">
                        Ringkasan status pesanan dan aktivitas pengiriman.
                    </p>
                </div>

                <!-- KPI -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">
                            Total Orders
                        </p>

                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            {{ fulfillmentKpis.total_orders }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">
                            Shipped Orders
                        </p>

                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            {{ fulfillmentKpis.shipped_orders }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">
                            Pending Shipment
                        </p>

                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            {{ fulfillmentKpis.pending_shipment }}
                        </p>
                    </div>

                </div>

                <!-- Charts -->
                <div class="mt-6 grid grid-cols-1 gap-6 lg:grid-cols-2">

                    <!-- Status Chart -->
                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <div class="mb-4">
                            <h2 class="text-lg font-semibold text-gray-900">
                                Fulfillment Status
                            </h2>

                            <p class="text-sm text-gray-500">
                                Distribusi status seluruh pesanan.
                            </p>
                        </div>

                        <div class="h-80">
                            <Chart type="doughnut" :data="statusChartData" :options="statusChartOptions"
                                class="h-full" />
                        </div>
                    </div>

                    <!-- Shipment Trend -->
                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <div class="mb-4">
                            <h2 class="text-lg font-semibold text-gray-900">
                                Shipment Trend
                            </h2>

                            <p class="text-sm text-gray-500">
                                Jumlah pengiriman berdasarkan bulan.
                            </p>
                        </div>

                        <div class="h-80">
                            <Chart type="line" :data="shipmentTrendChartData" :options="shipmentTrendChartOptions"
                                class="h-full" />
                        </div>
                    </div>

                </div>

            </div>
        </div>
    </AuthenticatedLayout>
</template>
