<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ChartCard from '@/Components/ChartCard.vue';
import { Head } from '@inertiajs/vue3';
import { computed } from 'vue';

const props = defineProps({
    paymentKpis: {
        type: Object,
        required: true,
    },
    paymentTrend: {
        type: Array,
        required: true,
    },
    paymentTransactionsTrend: {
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

const kpiCards = computed(() => [
    { label: 'Total Payments', value: formatNumber(props.paymentKpis.total_payments) },
    { label: 'Total Payment Amount', value: formatCurrency(props.paymentKpis.total_amount) },
    { label: 'Average Payment', value: formatCurrency(props.paymentKpis.average_payment) },
]);

const paymentTrendChartData = computed(() => ({
    labels: props.paymentTrend.map((item) => item.month),
    datasets: [
        {
            label: 'Payment Amount',
            data: props.paymentTrend.map((item) => Number(item.total_amount) || 0),
            borderColor: '#10b981',
            backgroundColor: 'rgba(16, 185, 129, 0.12)',
            fill: true,
            tension: 0.35,
            borderWidth: 2,
            pointRadius: 2.5,
            pointHoverRadius: 4,
        },
    ],
}));

const paymentTrendChartOptions = {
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
                label: (context) => `Payment: ${formatCurrency(context.parsed.y)}`,
            },
        },
    },
};

const transactionTrendChartData = computed(() => ({
    labels: props.paymentTransactionsTrend.map((item) => item.month),
    datasets: [
        {
            label: 'Transactions',
            data: props.paymentTransactionsTrend.map((item) => Number(item.total_transactions) || 0),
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

const transactionTrendChartOptions = {
    scales: {
        y: {
            ticks: { precision: 0 },
        },
    },
};
</script>

<template>
    <Head title="Payments" />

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

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <ChartCard
                        title="Payment Amount Trend"
                        subtitle="Total nominal pembayaran per bulan"
                        type="line"
                        height="h-80"
                        :data="paymentTrendChartData"
                        :options="paymentTrendChartOptions"
                    />

                    <ChartCard
                        title="Payment Transaction Trend"
                        subtitle="Jumlah transaksi pembayaran per bulan"
                        type="line"
                        height="h-80"
                        :data="transactionTrendChartData"
                        :options="transactionTrendChartOptions"
                    />
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
