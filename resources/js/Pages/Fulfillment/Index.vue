<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ChartCard from '@/Components/ChartCard.vue';
import { Head } from '@inertiajs/vue3';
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

const formatNumber = (value) => new Intl.NumberFormat('en-US').format(Number(value) || 0);

const statusColors = {
    Shipped: '#10b981',
    Resolved: '#06b6d4',
    'In Process': '#f59e0b',
    'On Hold': '#f97316',
    Disputed: '#ef4444',
    Cancelled: '#64748b',
};

const kpiCards = computed(() => [
    { label: 'Total Orders', value: formatNumber(props.fulfillmentKpis.total_orders) },
    { label: 'Shipped Orders', value: formatNumber(props.fulfillmentKpis.shipped_orders) },
    { label: 'Pending Shipment', value: formatNumber(props.fulfillmentKpis.pending_shipment) },
]);

const statusChartData = computed(() => ({
    labels: props.fulfillmentStatus.map((item) => item.status),
    datasets: [
        {
            data: props.fulfillmentStatus.map((item) => Number(item.total) || 0),
            backgroundColor: props.fulfillmentStatus.map((item) => statusColors[item.status] ?? '#94a3b8'),
            borderWidth: 0,
            hoverOffset: 6,
        },
    ],
}));

const shipmentTrendChartData = computed(() => ({
    labels: props.shipmentTrend.map((item) => item.month),
    datasets: [
        {
            label: 'Shipments',
            data: props.shipmentTrend.map((item) => Number(item.total_shipments) || 0),
            borderColor: '#7c3aed',
            backgroundColor: 'rgba(124, 58, 237, 0.1)',
            fill: true,
            tension: 0.35,
            borderWidth: 2,
            pointRadius: 2.5,
            pointHoverRadius: 4,
        },
    ],
}));

const shipmentTrendChartOptions = {
    scales: {
        y: {
            ticks: { precision: 0 },
        },
    },
};
</script>

<template>
    <Head title="Order Fulfillment" />

    <AuthenticatedLayout>
        <div class="py-6 sm:py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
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

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <ChartCard
                        title="Fulfillment Status"
                        subtitle="Distribusi status seluruh pesanan"
                        type="doughnut"
                        height="h-80"
                        :data="statusChartData"
                    />

                    <ChartCard
                        class="lg:col-span-2"
                        title="Shipment Trend"
                        subtitle="Jumlah pengiriman berdasarkan bulan"
                        type="line"
                        height="h-80"
                        :data="shipmentTrendChartData"
                        :options="shipmentTrendChartOptions"
                    />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
