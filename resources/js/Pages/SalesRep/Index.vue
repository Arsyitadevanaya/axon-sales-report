<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ChartCard from '@/Components/ChartCard.vue';
import DetailModal from '@/Pages/SalesRep/Partials/DetailModal.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

const emptySeries = () => ({ labels: [], data: [] });

const emptyCharts = () => ({
    top_reps_by_revenue: emptySeries(),
    top_reps_by_customers: emptySeries(),
    revenue_by_territory: emptySeries(),
    revenue_by_product_line: emptySeries(),
    orders_by_status: emptySeries(),
    monthly_trend: { labels: [], orders: [], revenue: [] },
});

const props = defineProps({
    reps: {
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
            top_reps_by_revenue: { labels: [], data: [] },
            top_reps_by_customers: { labels: [], data: [] },
            revenue_by_territory: { labels: [], data: [] },
            revenue_by_product_line: { labels: [], data: [] },
            orders_by_status: { labels: [], data: [] },
            monthly_trend: { labels: [], orders: [], revenue: [] },
        }),
    },
    options: {
        type: Object,
        default: () => ({ offices: [], territories: [] }),
    },
    detail: {
        type: Object,
        default: null,
    },
    filters: {
        type: Object,
        default: () => ({ search: null, office: null, territory: null, detail: null }),
    },
});

const search = ref(props.filters.search ?? '');
const office = ref(props.filters.office ?? '');
const territory = ref(props.filters.territory ?? '');
const detailNumber = ref(props.filters.detail ?? null);
const detailState = ref('loading');
let searchTimeout = null;

watch(
    () => props.filters.search,
    (value) => {
        search.value = value ?? '';
    },
);

watch(
    () => props.filters.office,
    (value) => {
        office.value = value ?? '';
    },
);

watch(
    () => props.filters.territory,
    (value) => {
        territory.value = value ?? '';
    },
);

const formatCurrency = (value) =>
    new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 0,
    }).format(Number(value) || 0);

const formatNumber = (value) => new Intl.NumberFormat('en-US').format(Number(value) || 0);

const formatDate = (value) =>
    value
        ? new Intl.DateTimeFormat('en-US', {
              day: '2-digit',
              month: 'short',
              year: 'numeric',
          }).format(new Date(`${value}T00:00:00`))
        : '—';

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

const kpiCards = computed(() => [
    {
        label: 'Total Sales Rep',
        value: formatNumber(props.kpis.total_reps),
        hint: `${formatNumber(props.kpis.active_reps)} aktif · ${formatNumber(props.kpis.idle_reps)} tanpa customer`,
    },
    {
        label: 'Customer Tertangani',
        value: formatNumber(props.kpis.covered_customers),
        hint: `${formatNumber(props.kpis.unassigned_customers)} customer belum ada sales rep`,
    },
    {
        label: 'Total Orders',
        value: formatNumber(props.kpis.total_orders),
        hint: `Avg order ${formatCurrency(props.kpis.avg_order_value)}`,
    },
    {
        label: 'Total Revenue',
        value: formatCurrency(props.kpis.total_revenue),
        hint: `Avg ${formatCurrency(props.kpis.avg_revenue_per_rep)} per sales rep`,
    },
    { label: 'Rata-rata / Sales Rep', value: formatCurrency(props.kpis.avg_revenue_per_rep) },
    { label: 'Avg Order Value', value: formatCurrency(props.kpis.avg_order_value) },
]);

const rangeLabel = computed(() => {
    const { from, to, total } = props.reps;

    if (!total) {
        return 'Tidak ada sales rep yang cocok';
    }

    return `Menampilkan ${formatNumber(from)}–${formatNumber(to)} dari ${formatNumber(total)} sales rep`;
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
    Array.from({ length: count }, (_value, index) => palette[index % palette.length]);

/**
 * Buang entri yang isinya tidak ada (null, NaN, atau 0) sebelum masuk chart.
 *
 * Slice/bar tanpa data cuma menambah kategori kosong di legend dan tooltip,
 * jadi lebih baik tidak digambar sama sekali. Kalau semua entri terbuang,
 * `ChartCard` otomatis menampilkan empty state-nya.
 */
const hasChartValue = (value) => {
    const number = Number(value);

    return Number.isFinite(number) && number !== 0;
};

const compactSeries = (series = {}) => {
    const labels = Array.isArray(series.labels) ? series.labels : [];
    const data = Array.isArray(series.data) ? series.data : [];
    const kept = [];

    labels.forEach((label, index) => {
        if (hasChartValue(data[index])) {
            kept.push({ label, value: data[index] });
        }
    });

    return {
        labels: kept.map((entry) => entry.label),
        data: kept.map((entry) => entry.value),
    };
};

const sumValues = (data = []) => data.reduce((total, value) => total + (Number(value) || 0), 0);

const statusPalette = {
    Shipped: '#10b981',
    Resolved: '#06b6d4',
    'In Process': '#f59e0b',
    'On Hold': '#f97316',
    Disputed: '#ef4444',
    Cancelled: '#64748b',
};

const topRepsByRevenueChart = computed(() => {
    const series = compactSeries(charts.value.top_reps_by_revenue);

    return {
        labels: series.labels,
        datasets: [
            {
                label: 'Total revenue',
                data: series.data,
                backgroundColor: '#111827',
                borderRadius: 4,
                maxBarThickness: 20,
            },
        ],
    };
});

const topRepsByCustomersChart = computed(() => {
    const series = compactSeries(charts.value.top_reps_by_customers);

    return {
        labels: series.labels,
        datasets: [
            {
                label: 'Jumlah customer',
                data: series.data,
                backgroundColor: pickPalette(series.data.length),
                borderRadius: 4,
                maxBarThickness: 20,
            },
        ],
    };
});

const revenueByTerritoryChart = computed(() => {
    const series = compactSeries(charts.value.revenue_by_territory);

    return {
        labels: series.labels,
        datasets: [
            {
                label: 'Total revenue',
                data: series.data,
                backgroundColor: pickPalette(series.data.length),
                borderWidth: 0,
                hoverOffset: 6,
            },
        ],
    };
});

const revenueByProductLineChart = computed(() => {
    const series = compactSeries(charts.value.revenue_by_product_line);

    return {
        labels: series.labels,
        datasets: [
            {
                label: 'Total revenue',
                data: series.data,
                backgroundColor: '#111827',
                borderRadius: 4,
                maxBarThickness: 20,
            },
        ],
    };
});

const ordersByStatusChart = computed(() => {
    const series = compactSeries(charts.value.orders_by_status);

    return {
        labels: series.labels,
        datasets: [
            {
                label: 'Jumlah order',
                data: series.data,
                backgroundColor: series.labels.map(
                    (label) => statusPalette[label] ?? '#64748b',
                ),
                borderWidth: 0,
                hoverOffset: 6,
            },
        ],
    };
});

const monthFormatter = new Intl.DateTimeFormat('en-US', { month: 'short', year: '2-digit' });

/**
 * Buang bulan yang tidak punya order DAN tidak punya revenue.
 *
 * `monthRange()` di QueryService sengaja mengisi bulan kosong dengan 0 supaya
 * garis tidak terputus, tapi halaman ini lebih suka menampilkan hanya bulan
 * yang benar-benar ada datanya.
 */
const compactMonthlyTrend = computed(() => {
    const labels = Array.isArray(charts.value.monthly_trend.labels)
        ? charts.value.monthly_trend.labels
        : [];
    const orders = Array.isArray(charts.value.monthly_trend.orders)
        ? charts.value.monthly_trend.orders
        : [];
    const revenue = Array.isArray(charts.value.monthly_trend.revenue)
        ? charts.value.monthly_trend.revenue
        : [];

    const kept = [];

    labels.forEach((month, index) => {
        const orderCount = orders[index];
        const monthRevenue = revenue[index];

        if (hasChartValue(orderCount) || hasChartValue(monthRevenue)) {
            kept.push({ month, orderCount, monthRevenue });
        }
    });

    return {
        labels: kept.map((entry) => monthFormatter.format(new Date(`${entry.month}-01`))),
        orders: kept.map((entry) => entry.orderCount),
        revenue: kept.map((entry) => entry.monthRevenue),
    };
});

const monthlyTrendChart = computed(() => ({
    labels: compactMonthlyTrend.value.labels,
    datasets: [
        {
            label: 'Jumlah order',
            data: compactMonthlyTrend.value.orders,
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
            data: compactMonthlyTrend.value.revenue,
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

const pieOptions = {
    plugins: {
        tooltip: {
            callbacks: {
                label: (context) => {
                    const total = sumValues(context.dataset.data);

                    return `${context.label}: ${formatCurrency(context.parsed)} (${
                        total > 0 ? ((Number(context.parsed) / total) * 100).toFixed(1) : '0.0'
                    }%)`;
                },
            },
        },
    },
};

const countPieOptions = {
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

const horizontalBarOptions = {
    indexAxis: 'y',
    plugins: {
        legend: { display: false },
    },
};

const horizontalCurrencyBarOptions = {
    ...horizontalBarOptions,
    scales: {
        x: {
            ticks: {
                callback: (value) => formatCompactCurrency(value),
            },
        },
    },
};

const horizontalCountBarOptions = {
    ...horizontalBarOptions,
    scales: {
        x: {
            ticks: { precision: 0 },
        },
    },
};

const verticalBarOptions = {
    plugins: {
        legend: { display: false },
    },
};

const dualAxisOptions = {
    responsive: true,
    interaction: { mode: 'index', intersect: false },
    stacked: false,
    scales: {
        y: {
            type: 'linear',
            display: true,
            position: 'left',
            ticks: { precision: 0 },
            beginAtZero: true,
        },
        y1: {
            type: 'linear',
            display: true,
            position: 'right',
            ticks: { callback: (value) => formatCompactCurrency(value) },
            beginAtZero: true,
            grid: { drawOnChartArea: false },
        },
    },
    plugins: {
        tooltip: {
            callbacks: {
                label: (context) => {
                    if (context.dataset.label === 'Revenue') {
                        return `Revenue: ${formatCurrency(context.parsed.y)}`;
                    }

                    return `${context.dataset.label}: ${formatNumber(context.parsed.y)}`;
                },
            },
        },
    },
};

const dtPt = {
    table: { class: 'w-full min-w-[820px]' },
    headerRow: { class: 'bg-gray-50 text-left' },
    headerCell: {
        class: 'px-4 py-3 text-xs font-medium uppercase tracking-wide text-gray-500',
    },
    bodyRow: { class: 'border-t border-gray-100 hover:bg-gray-50/50' },
    bodyCell: { class: 'px-4 py-3 text-sm text-gray-600 align-top' },
    paginator: { class: 'hidden' },
    emptyMessage: { class: 'px-4 py-10 text-center text-sm text-gray-400' },
};

const paginationLinkLabel = (label) => {
    if (label === '&laquo; Previous') return 'Sebelumnya';
    if (label === 'Next &raquo;') return 'Selanjutnya';
    return label;
};

const decodeLabel = (label) => {
    if (label === null || label === undefined) {
        return '';
    }

    return paginationLinkLabel(String(label));
};

const hasActiveFilters = computed(
    () => Boolean(search.value.trim()) || Boolean(office.value) || Boolean(territory.value),
);

const territoryBadgeClass = (value) =>
    ({
        NA: 'bg-sky-50 text-sky-700 ring-sky-200',
        EMEA: 'bg-violet-50 text-violet-700 ring-violet-200',
        APAC: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        Japan: 'bg-amber-50 text-amber-700 ring-amber-200',
    })[value] ?? 'bg-gray-100 text-gray-600 ring-gray-200';

const revenuePerCustomer = (rep) => {
    const customers = Number(rep.customers_count) || 0;

    return customers > 0 ? (Number(rep.total_revenue) || 0) / customers : 0;
};

const pushUrl = (params = {}) => {
    router.get(
        route('sales-rep.index'),
        { ...props.filters, ...params },
        {
            preserveState: true,
            preserveScroll: true,
            replace: params.search !== undefined || params.detail !== undefined,
        },
    );
};

const onSearchInput = () => {
    clearTimeout(searchTimeout);
    searchTimeout = setTimeout(() => {
        const term = search.value.trim();
        pushUrl({ search: term === '' ? null : term });
    }, 300);
};

const clearSearch = () => {
    search.value = '';
    pushUrl({ search: null });
};

const onOfficeChange = (event) => {
    const value = event.target.value;
    pushUrl({ office: value === '' ? null : value });
};

const onTerritoryChange = (event) => {
    const value = event.target.value;
    pushUrl({ territory: value === '' ? null : value });
};

const resetFilters = () => {
    clearTimeout(searchTimeout);
    search.value = '';
    office.value = '';
    territory.value = '';
    pushUrl({ search: null, office: null, territory: null });
};

const isDetailLoading = (employeeNumber) =>
    detailState.value === 'loading' && detailNumber.value === employeeNumber;

const openDetail = (rep) => {
    detailNumber.value = rep.employeeNumber;
    detailState.value = 'loading';
    pushUrl({ detail: rep.employeeNumber });
};

const closeDetail = () => {
    detailNumber.value = null;
    detailState.value = 'loading';
    pushUrl({ detail: null });
};

watch(
    () => props.detail,
    (detail) => {
        if (detailNumber.value === null) {
            detailState.value = 'loading';
            return;
        }

        detailState.value = detail === null ? 'missing' : 'ready';
    },
    { immediate: true },
);

onBeforeUnmount(() => {
    clearTimeout(searchTimeout);
});
</script>

<template>
    <Head title="Sales Rep" />

    <AuthenticatedLayout>
        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <!-- KPI Cards -->
                <section>
                    <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-3">
                        <div
                            v-for="card in kpiCards"
                            :key="card.label"
                            class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
                        >
                            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">
                                {{ card.label }}
                            </p>
                            <p class="mt-2 text-2xl font-semibold text-gray-900">
                                {{ card.value }}
                            </p>
                            <p v-if="card.hint" class="mt-1 text-xs text-gray-500">
                                {{ card.hint }}
                            </p>
                        </div>
                    </div>
                </section>

                <!-- Charts -->
                <section>
                    <div class="grid grid-cols-1 gap-4 lg:grid-cols-2">
                        <!--
                            ChartCard-component-yang-self-contained: chart-nya di-render
                            dari prop `type`/`data`/`options` miliknya sendiri, bukan
                            dari slot. Mengisi <Chart> di dalam slot tidak akan
                            tampil apa pun.
                        -->
                        <ChartCard
                            title="Top 10 Sales Rep by Revenue"
                            subtitle="Total belanja customer yang ditangani"
                            type="bar"
                            :data="topRepsByRevenueChart"
                            :options="horizontalCurrencyBarOptions"
                        />

                        <ChartCard
                            title="Top 10 Sales Rep by Customer"
                            subtitle="Jumlah customer yang ditugaskan"
                            type="bar"
                            :data="topRepsByCustomersChart"
                            :options="horizontalCountBarOptions"
                        />

                        <ChartCard
                            title="Revenue per Territory"
                            subtitle="Kontribusi tiap wilayah kantor"
                            type="pie"
                            :data="revenueByTerritoryChart"
                            :options="pieOptions"
                        />

                        <ChartCard
                            title="Revenue per Product Line"
                            subtitle="Produk apa yang laku per sales rep"
                            type="bar"
                            :data="revenueByProductLineChart"
                            :options="verticalBarOptions"
                        />

                        <ChartCard
                            title="Distribusi Status Order"
                            subtitle="Order milik sales rep terpilih"
                            type="pie"
                            :data="ordersByStatusChart"
                            :options="countPieOptions"
                        />

                        <ChartCard
                            title="Tren Order & Revenue Bulanan"
                            subtitle="Sesuai filter aktif"
                            type="line"
                            :data="monthlyTrendChart"
                            :options="dualAxisOptions"
                        />
                    </div>
                </section>

                <!-- Data Table -->
                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <div
                        class="flex flex-wrap items-start justify-between gap-4 border-b border-gray-100 px-6 py-4"
                    >
                        <div>
                            <h2 class="text-base font-semibold text-gray-900">
                                Daftar Sales Rep
                            </h2>
                            <p class="mt-0.5 text-sm text-gray-500">
                                {{ rangeLabel }}
                            </p>
                        </div>

                        <div class="flex w-full flex-col gap-2 sm:w-auto sm:flex-row sm:items-center">
                            <div class="relative w-full sm:w-64">
                                <input
                                    v-model="search"
                                    type="search"
                                    placeholder="Cari nama, email, kota…"
                                    aria-label="Cari sales rep"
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

                            <select
                                v-model="office"
                                aria-label="Filter kantor"
                                class="w-full rounded-md border-gray-300 text-sm shadow-sm sm:w-44"
                                @change="onOfficeChange"
                            >
                                <option value="">
                                    Semua kantor
                                </option>
                                <option
                                    v-for="item in options.offices"
                                    :key="item.value"
                                    :value="item.value"
                                >
                                    {{ item.label }}
                                </option>
                            </select>

                            <select
                                v-model="territory"
                                aria-label="Filter territory"
                                class="w-full rounded-md border-gray-300 text-sm shadow-sm sm:w-36"
                                @change="onTerritoryChange"
                            >
                                <option value="">
                                    Semua territory
                                </option>
                                <option
                                    v-for="item in options.territories"
                                    :key="item"
                                    :value="item"
                                >
                                    {{ item }}
                                </option>
                            </select>

                            <button
                                v-if="hasActiveFilters"
                                type="button"
                                class="rounded-md px-3 py-2 text-sm font-medium text-gray-600 transition-colors hover:bg-gray-100"
                                @click="resetFilters"
                            >
                                Reset
                            </button>
                        </div>
                    </div>

                    <DataTable :value="reps.data" :pt="dtPt" dataKey="employeeNumber">
                        <template #empty>
                            <p class="px-4 py-10 text-center text-sm text-gray-400">
                                Tidak ada sales rep yang cocok dengan filter ini.
                            </p>
                        </template>

                        <Column field="employeeNumber" header="#">
                            <template #body="{ data }">
                                <span class="font-medium text-gray-900">
                                    #{{ data.employeeNumber }}
                                </span>
                            </template>
                        </Column>

                        <Column field="firstName" header="Nama">
                            <template #body="{ data }">
                                <button
                                    type="button"
                                    class="text-left font-medium text-gray-900 hover:underline"
                                    @click="openDetail(data)"
                                >
                                    {{ data.firstName }} {{ data.lastName }}
                                </button>
                                <p class="text-xs text-gray-500">
                                    {{ data.email }}
                                </p>
                            </template>
                        </Column>

                        <Column field="jobTitle" header="Jabatan">
                            <template #body="{ data }">
                                <span class="text-gray-700">{{ data.jobTitle }}</span>
                            </template>
                        </Column>

                        <Column header="Kantor">
                            <template #body="{ data }">
                                <p class="text-gray-700">
                                    {{ data.office_city ?? '—' }}
                                </p>
                                <span
                                    v-if="data.office_territory"
                                    class="mt-0.5 inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
                                    :class="territoryBadgeClass(data.office_territory)"
                                >
                                    {{ data.office_territory }}
                                </span>
                            </template>
                        </Column>

                        <Column field="customers_count" header="Customer">
                            <template #body="{ data }">
                                <span class="font-medium text-gray-900">
                                    {{ data.customers_count }}
                                </span>
                            </template>
                        </Column>

                        <Column field="orders_count" header="Orders">
                            <template #body="{ data }">
                                {{ data.orders_count }}
                            </template>
                        </Column>

                        <Column field="total_revenue" header="Total Revenue">
                            <template #body="{ data }">
                                <span class="font-medium text-gray-900">
                                    {{ formatCurrency(data.total_revenue) }}
                                </span>
                                <p class="text-xs text-gray-500">
                                    {{ formatCurrency(revenuePerCustomer(data)) }} / customer
                                </p>
                            </template>
                        </Column>

                        <Column field="last_order_date" header="Order Terakhir">
                            <template #body="{ data }">
                                {{ formatDate(data.last_order_date) }}
                            </template>
                        </Column>

                        <Column header="Aksi">
                            <template #body="{ data }">
                                <button
                                    type="button"
                                    class="rounded-md bg-gray-900 px-3 py-1.5 text-xs font-medium text-white transition-colors hover:bg-gray-700 disabled:cursor-wait disabled:opacity-60"
                                    :aria-label="`Lihat detail ${data.firstName} ${data.lastName}`"
                                    :disabled="isDetailLoading(data.employeeNumber)"
                                    @click="openDetail(data)"
                                >
                                    {{ isDetailLoading(data.employeeNumber) ? 'Memuat…' : 'Detail' }}
                                </button>
                            </template>
                        </Column>
                    </DataTable>

                    <!-- Pagination -->
                    <nav
                        v-if="reps.last_page > 1"
                        class="mt-4 flex flex-wrap items-center justify-end gap-1 px-6 pb-4"
                        aria-label="Pagination"
                    >
                        <component
                            :is="link.url ? Link : 'span'"
                            v-for="(link, index) in reps.links"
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