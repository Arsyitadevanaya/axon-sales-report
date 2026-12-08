<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ChartCard from '@/Components/ChartCard.vue';
import DetailModal from '@/Pages/Customers/Partials/DetailModal.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

const emptySeries = () => ({ labels: [], data: [] });
const emptyCharts = () => ({
    top_countries: emptySeries(),
    credit_limit_segments: emptySeries(),
    sales_reps: emptySeries(),
    top_spenders: emptySeries(),
    order_trend: { labels: [], orders: [], revenue: [] },
    customer_growth: emptySeries(),
});

const props = defineProps({
    customers: {
        type: Object,
        required: true,
    },
    kpis: {
        type: Object,
        required: true,
    },
    charts: {
        type: Object,
        default: () => ({
            top_countries: { labels: [], data: [] },
            credit_limit_segments: { labels: [], data: [] },
            sales_reps: { labels: [], data: [] },
            top_spenders: { labels: [], data: [] },
            order_trend: { labels: [], orders: [], revenue: [] },
            customer_growth: { labels: [], data: [] },
        }),
    },
    detail: {
        type: Object,
        default: null,
    },
    filters: {
        type: Object,
        default: () => ({ search: null, detail: null }),
    },
});

const search = ref(props.filters.search ?? '');
const detailNumber = ref(props.filters.detail ?? null);

watch(
    () => props.filters.search,
    (value) => {
        search.value = value ?? '';
    },
);

const formatCurrency = (value) =>
    new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 0,
    }).format(Number(value) || 0);

const formatNumber = (value) => new Intl.NumberFormat('en-US').format(Number(value) || 0);

const formatCompactCurrency = (value) => {
    const number = Number(value) || 0;

    if (Math.abs(number) >= 1000000) {
        return `$${(number / 1000000).toFixed(1)}M`;
    }

    if (Math.abs(number) >= 1000) {
        return `$${(number / 1000).toFixed(0)}K`;
    }

    return `$${number.toFixed(0)}`;
};

const truncate = (value, max = 20) => {
    const text = String(value ?? '');

    return text.length > max ? `${text.slice(0, max - 1)}…` : text;
};

const kpiCards = computed(() => [
    { label: 'Total Customers', value: formatNumber(props.kpis.total_customers) },
    { label: 'Total Orders', value: formatNumber(props.kpis.total_orders) },
    { label: 'Total Revenue', value: formatCurrency(props.kpis.total_revenue) },
    { label: 'Avg Order Value', value: formatCurrency(props.kpis.avg_order_value) },
]);

const rangeLabel = computed(() => {
    const { from, to, total } = props.customers;

    if (!total) {
        return 'Tidak ada customer yang cocok';
    }

    return `Menampilkan ${formatNumber(from)}–${formatNumber(to)} dari ${formatNumber(total)} customer`;
});

const charts = computed(() => props.charts ?? emptyCharts());

const palette = [
    '#2563eb',
    '#7c3aed',
    '#db2777',
    '#f59e0b',
    '#10b981',
    '#06b6d4',
    '#ef4444',
    '#8b5cf6',
    '#14b8a6',
    '#f97316',
    '#64748b',
];

const pickPalette = (count) =>
    Array.from({ length: count }, (value, index) => palette[index % palette.length]);

const sumValues = (data = []) =>
    data.reduce((total, value) => total + (Number(value) || 0), 0);

const topCountriesChart = computed(() => ({
    labels: charts.value.top_countries.labels,
    datasets: [
        {
            label: 'Jumlah customer',
            data: charts.value.top_countries.data,
            backgroundColor: pickPalette(charts.value.top_countries.data.length),
            borderRadius: 4,
            maxBarThickness: 20,
        },
    ],
}));

const creditLimitChart = computed(() => ({
    labels: charts.value.credit_limit_segments.labels,
    datasets: [
        {
            label: 'Jumlah customer',
            data: charts.value.credit_limit_segments.data,
            backgroundColor: pickPalette(charts.value.credit_limit_segments.data.length),
            borderWidth: 0,
            hoverOffset: 6,
        },
    ],
}));

const salesRepChart = computed(() => ({
    labels: charts.value.sales_reps.labels,
    datasets: [
        {
            label: 'Jumlah customer',
            data: charts.value.sales_reps.data,
            backgroundColor: pickPalette(charts.value.sales_reps.data.length),
            borderWidth: 0,
            hoverOffset: 6,
        },
    ],
}));

const topSpendersChart = computed(() => ({
    labels: charts.value.top_spenders.labels,
    datasets: [
        {
            label: 'Total belanja',
            data: charts.value.top_spenders.data,
            backgroundColor: '#111827',
            borderRadius: 4,
            maxBarThickness: 20,
        },
    ],
}));

const monthFormatter = new Intl.DateTimeFormat('en-US', { month: 'short', year: '2-digit' });

const monthLabels = computed(() =>
    charts.value.order_trend.labels.map((month) => monthFormatter.format(new Date(`${month}-01`))),
);

const orderTrendChart = computed(() => ({
    labels: monthLabels.value,
    datasets: [
        {
            label: 'Jumlah order',
            data: charts.value.order_trend.orders,
            borderColor: '#2563eb',
            backgroundColor: 'rgba(37, 99, 235, 0.12)',
            fill: true,
            tension: 0.35,
            borderWidth: 2,
            pointRadius: 2,
            pointHoverRadius: 4,
        },
        {
            label: 'Revenue',
            data: charts.value.order_trend.revenue,
            borderColor: '#f59e0b',
            backgroundColor: 'rgba(245, 158, 11, 0.12)',
            fill: true,
            tension: 0.35,
            borderWidth: 2,
            pointRadius: 2,
            pointHoverRadius: 4,
            yAxisID: 'y1',
        },
    ],
}));

const customerGrowthChart = computed(() => ({
    labels: monthLabels.value,
    datasets: [
        {
            label: 'Customer baru',
            data: charts.value.customer_growth.data,
            borderColor: '#7c3aed',
            backgroundColor: 'rgba(124, 58, 237, 0.12)',
            fill: true,
            tension: 0.35,
            borderWidth: 2,
            pointRadius: 2,
            pointHoverRadius: 4,
        },
    ],
}));

const pieOptions = {
    plugins: {
        tooltip: {
            callbacks: {
                label: (context) => {
                    const total = sumValues(context.dataset.data);

                    return `${context.label}: ${formatNumber(context.parsed)} (${
                        total > 0 ? ((Number(context.parsed) / total) * 100).toFixed(1) : '0.0'
                    }%)`;
                },
            },
        },
    },
};

const topCountriesOptions = {
    indexAxis: 'y',
    scales: { x: { ticks: { precision: 0 } } },
};

const topSpendersOptions = {
    indexAxis: 'y',
    scales: {
        x: { ticks: { callback: (value) => formatCompactCurrency(value) } },
        y: { ticks: { callback: (value) => truncate(value, 24) } },
    },
    plugins: {
        tooltip: {
            callbacks: {
                label: (context) => formatCurrency(context.parsed.x),
            },
        },
    },
};

const orderTrendOptions = {
    scales: {
        y: {
            position: 'left',
            ticks: { precision: 0 },
        },
        y1: {
            position: 'right',
            grid: { drawOnChartArea: false },
            ticks: { callback: (value) => formatCompactCurrency(value) },
        },
    },
    plugins: {
        tooltip: {
            callbacks: {
                label: (context) =>
                    context.dataset.yAxisID === 'y1'
                        ? `Revenue: ${formatCurrency(context.parsed.y)}`
                        : `Jumlah order: ${formatNumber(context.parsed.y)}`,
            },
        },
    },
};

const customerGrowthOptions = {
    plugins: { legend: { display: false } },
    scales: { y: { ticks: { precision: 0 } } },
};

const detailState = computed(() => {
    if (detailNumber.value === null) {
        return 'closed';
    }

    if (props.detail?.customer?.customerNumber === detailNumber.value) {
        return 'ready';
    }

    if (props.filters.detail === detailNumber.value) {
        return 'missing';
    }

    return 'loading';
});

const isDetailLoading = (customerNumber) =>
    detailNumber.value === customerNumber && detailState.value === 'loading';

let searchTimer;

const onSearchInput = () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get(
            route('customer'),
            { search: search.value || undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }, 400);
};

const clearSearch = () => {
    search.value = '';
    clearTimeout(searchTimer);
    router.get(
        route('customer'),
        {},
        { preserveState: true, preserveScroll: true, replace: true },
    );
};

const openDetail = (customer) => {
    detailNumber.value = customer.customerNumber;

    router.get(
        route('customer'),
        {
            search: props.filters.search ?? undefined,
            detail: customer.customerNumber,
        },
        { only: ['detail'], preserveState: true, preserveScroll: true, replace: true },
    );
};

const closeDetail = () => {
    detailNumber.value = null;

    router.get(
        route('customer'),
        { search: props.filters.search ?? undefined },
        { only: ['detail'], preserveState: true, preserveScroll: true, replace: true },
    );
};

const decodeLabel = (label) => {
    const el = document.createElement('textarea');
    el.innerHTML = label;
    return el.value;
};

onBeforeUnmount(() => clearTimeout(searchTimer));

const dtPt = {
    root: { class: 'w-full' },
    table: { class: 'w-full border-collapse bg-white text-sm text-gray-800' },
    thead: { class: 'text-left' },
    headerRow: { class: 'border-b border-gray-200' },
    headerCell: { class: 'bg-gray-50 px-4 py-3 text-xs font-semibold uppercase tracking-wide text-gray-500' },
    bodyRow: { class: 'border-b border-gray-100 transition-colors hover:bg-gray-50' },
    bodyCell: { class: 'px-4 py-3 align-middle' },
    emptyMessage: { class: 'px-4 py-10 text-center text-sm text-gray-400' },
};
</script>

<template>
    <Head title="Customers" />

    <AuthenticatedLayout>
        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <!-- KPI Cards -->
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        v-for="card in kpiCards"
                        :key="card.label"
                        class="rounded-lg bg-white p-5 shadow-sm"
                    >
                        <p class="text-sm font-medium text-gray-500">
                            {{ card.label }}
                        </p>
                        <p class="mt-1 text-2xl font-bold text-gray-900">
                            {{ card.value }}
                        </p>
                    </div>
                </div>

                <!-- Charts -->
                <section aria-labelledby="charts-heading" class="space-y-4">
                    <div>
                        <h2 id="charts-heading" class="text-base font-semibold text-gray-900">
                            Grafik Customer
                        </h2>
                        <p class="text-sm text-gray-500">
                            <template v-if="filters.search">
                                Disesuaikan dengan pencarian “{{ filters.search }}”.
                            </template>
                            <template v-else>
                                Sebaran customer, performa belanja, dan tren bulanan.
                            </template>
                        </p>
                    </div>

                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2 xl:grid-cols-3">
                        <ChartCard
                            title="Top 10 Negara"
                            :subtitle="`${formatNumber(charts.top_countries.data.length)} negara dengan customer terbanyak`"
                            type="bar"
                            :data="topCountriesChart"
                            :options="topCountriesOptions"
                        />

                        <ChartCard
                            title="Segment Credit Limit"
                            subtitle="Distribusi customer per rentang limit"
                            type="pie"
                            :data="creditLimitChart"
                            :options="pieOptions"
                        />

                        <ChartCard
                            title="Customer per Sales Rep"
                            subtitle="Termasuk customer tanpa sales rep"
                            type="pie"
                            :data="salesRepChart"
                            :options="pieOptions"
                        />

                        <ChartCard
                            title="Top 10 Customer by Belanja"
                            subtitle="Berdasarkan total belanja"
                            type="bar"
                            :data="topSpendersChart"
                            :options="topSpendersOptions"
                        />

                        <ChartCard
                            title="Tren Order Bulanan"
                            subtitle="Jumlah order dan revenue per bulan"
                            type="line"
                            :data="orderTrendChart"
                            :options="orderTrendOptions"
                        />

                        <ChartCard
                            title="Tren Registrasi Customer"
                            subtitle="Customer baru per bulan (order pertama)"
                            type="line"
                            :data="customerGrowthChart"
                            :options="customerGrowthOptions"
                        />
                    </div>
                </section>

                <!-- Table -->
                <div class="rounded-lg bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-base font-semibold text-gray-900">
                                Data Customer
                            </h2>
                            <p class="text-sm text-gray-500">
                                {{ rangeLabel }}
                            </p>
                        </div>

                        <div class="relative w-full sm:w-72">
                            <input
                                v-model="search"
                                type="search"
                                placeholder="Cari nama, kota, negara…"
                                aria-label="Cari customer"
                                class="w-full rounded-md border-gray-300 pr-9 shadow-sm"
                                @input="onSearchInput"
                            />
                            <button
                                v-if="search"
                                type="button"
                                aria-label="Hapus pencarian"
                                class="absolute inset-y-0 right-0 flex items-center px-3 text-gray-400 hover:text-gray-600"
                                @click="clearSearch"
                            >
                                <svg
                                    class="h-4 w-4"
                                    xmlns="http://www.w3.org/2000/svg"
                                    viewBox="0 0 20 20"
                                    fill="currentColor"
                                >
                                    <path
                                        fill-rule="evenodd"
                                        d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                                        clip-rule="evenodd"
                                    />
                                </svg>
                            </button>
                        </div>
                    </div>

                    <DataTable :value="customers.data" :pt="dtPt">
                        <Column field="customerNumber" header="#">
                            <template #body="{ data }">
                                <span class="font-medium text-gray-900">
                                    #{{ data.customerNumber }}
                                </span>
                            </template>
                        </Column>
                        <Column field="customerName" header="Nama">
                            <template #body="{ data }">
                                <button
                                    type="button"
                                    class="text-left font-medium text-gray-900 hover:underline"
                                    @click="openDetail(data)"
                                >
                                    {{ data.customerName }}
                                </button>
                                <p class="text-xs text-gray-500">
                                    {{ data.contactFirstName }} {{ data.contactLastName }}
                                </p>
                            </template>
                        </Column>
                        <Column field="city" header="Kota" />
                        <Column field="country" header="Negara" />
                        <Column field="orders_count" header="Orders">
                            <template #body="{ data }">
                                {{ data.orders_count }}
                            </template>
                        </Column>
                        <Column field="total_spent" header="Total Belanja">
                            <template #body="{ data }">
                                <span class="font-medium text-gray-900">
                                    {{ formatCurrency(data.total_spent) }}
                                </span>
                            </template>
                        </Column>
                        <Column header="Aksi">
                            <template #body="{ data }">
                                <button
                                    type="button"
                                    class="rounded-md bg-gray-900 px-3 py-1.5 text-xs font-medium text-white transition-colors hover:bg-gray-700 disabled:cursor-wait disabled:opacity-60"
                                    :aria-label="`Lihat detail ${data.customerName}`"
                                    :disabled="isDetailLoading(data.customerNumber)"
                                    @click="openDetail(data)"
                                >
                                    {{ isDetailLoading(data.customerNumber) ? 'Memuat…' : 'Detail' }}
                                </button>
                            </template>
                        </Column>
                    </DataTable>

                    <!-- Pagination (shareable URL) -->
                    <nav
                        v-if="customers.last_page > 1"
                        class="mt-4 flex flex-wrap items-center justify-end gap-1"
                        aria-label="Pagination"
                    >
                        <component
                            :is="link.url ? Link : 'span'"
                            v-for="(link, index) in customers.links"
                            :key="index"
                            :href="link.url || undefined"
                            preserve-scroll
                            class="rounded-md px-3 py-1.5 text-sm"
                            :class="
                                link.active
                                    ? 'bg-gray-900 font-medium text-white'
                                    : link.url
                                        ? 'text-gray-600 hover:bg-gray-100'
                                        : 'cursor-default text-gray-300'
                            "
                        >
                            {{ link.url ? decodeLabel(link.label) : link.label }}
                        </component>
                    </nav>
                </div>
            </div>
        </div>

        <DetailModal
            v-if="detailNumber !== null"
            :detail="props.detail"
            :state="detailState"
            @close="closeDetail"
        />
    </AuthenticatedLayout>
</template>