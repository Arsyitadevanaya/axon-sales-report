<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ChartCard from '@/Components/ChartCard.vue';
import { Head } from '@inertiajs/vue3';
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

const formatNumber = (value) => new Intl.NumberFormat('en-US').format(Number(value) || 0);

const statusColors = {
    Shipped: '#10b981',
    Resolved: '#06b6d4',
    'In Process': '#f59e0b',
    'On Hold': '#f97316',
    Disputed: '#ef4444',
    Cancelled: '#64748b',
};

const totalOrders = computed(() =>
    props.orderStatus.reduce((total, item) => total + (Number(item.total) || 0), 0),
);

const shippedOrders = computed(
    () => props.orderStatus.find((item) => item.status === 'Shipped')?.total ?? 0,
);

const cancelledOrders = computed(
    () => props.orderStatus.find((item) => item.status === 'Cancelled')?.total ?? 0,
);

const inProcessOrders = computed(
    () => props.orderStatus.find((item) => item.status === 'In Process')?.total ?? 0,
);

const kpiCards = computed(() => [
    { label: 'Total Orders', value: formatNumber(totalOrders.value) },
    { label: 'Shipped', value: formatNumber(shippedOrders.value) },
    { label: 'In Process', value: formatNumber(inProcessOrders.value) },
    { label: 'Cancelled', value: formatNumber(cancelledOrders.value) },
]);

const orderTrendChartData = computed(() => ({
    labels: props.orderTrend.map((item) => item.month),
    datasets: [
        {
            label: 'Total Orders',
            data: props.orderTrend.map((item) => Number(item.total_orders) || 0),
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

const orderTrendChartOptions = {
    scales: {
        y: {
            ticks: { precision: 0 },
        },
    },
};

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
</script>

<template>
    <Head title="Order Trends" />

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

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-3">
                    <ChartCard
                        class="lg:col-span-2"
                        title="Order Trend"
                        subtitle="Jumlah pesanan per bulan"
                        type="line"
                        height="h-80"
                        :data="orderTrendChartData"
                        :options="orderTrendChartOptions"
                    />

                    <ChartCard
                        title="Order Status"
                        subtitle="Distribusi pesanan berdasarkan status"
                        type="doughnut"
                        height="h-80"
                        :data="orderStatusChartData"
                    />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
