<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import Chart from 'primevue/chart';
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

const paymentTrendChartData = computed(() => ({
    labels: props.paymentTrend.map((item) => item.month),
    datasets: [
        {
            label: 'Payment Amount',
            data: props.paymentTrend.map((item) => item.total_amount),
            fill: false,
            tension: 0.4,
        },
    ],
}));

const paymentTrendChartOptions = {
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

const transactionTrendChartData = computed(() => ({
    labels: props.paymentTransactionsTrend.map((item) => item.month),
    datasets: [
        {
            label: 'Transactions',
            data: props.paymentTransactionsTrend.map(
                (item) => item.total_transactions
            ),
            fill: false,
            tension: 0.4,
        },
    ],
}));

const transactionTrendChartOptions = {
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
    <Head title="Payments" />

    <AuthenticatedLayout>
        <div class="py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="mb-6">
                    <h1 class="text-2xl font-bold text-gray-900">
                        Payments
                    </h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Ringkasan transaksi dan penerimaan pembayaran.
                    </p>
                </div>

                <!-- KPI -->
                <div class="grid grid-cols-1 gap-4 md:grid-cols-3">
                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">
                            Total Payments
                        </p>
                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            {{ paymentKpis.total_payments }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">
                            Total Payment Amount
                        </p>
                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            ${{ paymentKpis.total_amount.toLocaleString() }}
                        </p>
                    </div>

                    <div class="rounded-xl bg-white p-5 shadow-sm">
                        <p class="text-sm text-gray-500">
                            Average Payment
                        </p>
                        <p class="mt-2 text-2xl font-bold text-gray-900">
                            ${{ paymentKpis.average_payment.toLocaleString() }}
                        </p>
                    </div>
                </div>

                <!-- Payment Amount Trend -->
                <div class="mt-6 rounded-xl bg-white p-5 shadow-sm">
                    <div class="mb-4">
                        <h2 class="text-lg font-semibold text-gray-900">
                            Payment Amount Trend
                        </h2>
                        <p class="text-sm text-gray-500">
                            Total nominal pembayaran per bulan.
                        </p>
                    </div>

                    <div class="h-80">
                        <Chart
                            type="line"
                            :data="paymentTrendChartData"
                            :options="paymentTrendChartOptions"
                            class="h-full"
                        />
                    </div>
                </div>

                <!-- Transaction Trend -->
                <div class="mt-6 rounded-xl bg-white p-5 shadow-sm">
                    <div class="mb-4">
                        <h2 class="text-lg font-semibold text-gray-900">
                            Payment Transaction Trend
                        </h2>
                        <p class="text-sm text-gray-500">
                            Jumlah transaksi pembayaran per bulan.
                        </p>
                    </div>

                    <div class="h-80">
                        <Chart
                            type="line"
                            :data="transactionTrendChartData"
                            :options="transactionTrendChartOptions"
                            class="h-full"
                        />
                    </div>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>
