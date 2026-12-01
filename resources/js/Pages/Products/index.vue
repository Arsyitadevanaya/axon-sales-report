<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useRemember } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import ChartCard from '@/Components/ChartCard.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

const props = defineProps({
    products: { type: [Array, Object], default: () => [] },
    productLines: { type: Array, default: () => [] },
    topProducts: { type: Array, default: () => [] },
    topProductLines: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    kpis: { type: Object, default: () => ({}) },
});
const search = ref('');
const lineFilter = ref('all');
const sortState = useRemember(
    {
        field: null,
        order: 1,
    },
    'products.table.sort',
);
if (props.filters.sort) {
    sortState.field = props.filters.sort;
    sortState.order = props.filters.direction === 'desc' ? -1 : 1;
}
const rows = computed(() => {
    const source = props.products?.data ?? props.products;
    return Array.isArray(source) ? source : [];
});
const stockOf = (row) => Number(row.quantityInStock ?? row.quantity_in_stock ?? row.stock) || 0;
const formatNumber = (value) => new Intl.NumberFormat('en-US').format(Number(value) || 0);
const formatCurrency = (value) => new Intl.NumberFormat('en-US', {
    style: 'currency', currency: 'USD', maximumFractionDigits: 0,
}).format(Number(value) || 0);
const lines = computed(() => props.productLines.length ? props.productLines : [...new Set(rows.value.map((row) => row.productLine).filter(Boolean))]);
const filteredRows = computed(() => {
    const query = search.value.trim().toLowerCase();
    return rows.value.filter((row) => {
        const matchesSearch = !query || [
            row.productCode,
            row.productName,
            row.productLine,
            row.productDescription,
            row.productScale,
        ]
            .filter(Boolean).some((value) => String(value).toLowerCase().includes(query));
        return matchesSearch && (lineFilter.value === 'all' || row.productLine === lineFilter.value);
    });
});
const totalProducts = computed(() => props.kpis.total_products ?? rows.value.length);
const totalStock = computed(() => props.kpis.total_stock ?? rows.value.reduce((sum, row) => sum + stockOf(row), 0));
const totalValue = computed(() => props.kpis.total_value ?? rows.value.reduce((sum, row) => sum + stockOf(row) * (Number(row.buyPrice ?? row.buy_price) || 0), 0));
const pagination = computed(() => props.products?.data ? props.products : null);
const decodeLabel = (label) => {
    const element = document.createElement('textarea');
    element.innerHTML = label;
    return element.value;
};
const topProductsRows = computed(() => props.topProducts.slice(0, 10));
const topProductsChartData = computed(() => ({
    labels: topProductsRows.value.map((item) => item.productName),
    datasets: [
        {
            label: 'Units Sold',
            data: topProductsRows.value.map((item) => Number(item.units_sold) || 0),
            backgroundColor: '#111827',
            borderRadius: 4,
            maxBarThickness: 20,
        },
    ],
}));
const topProductLinesChartData = computed(() => ({
    labels: props.topProductLines.map((item) => item.productLine),
    datasets: [
        {
            label: 'Units Sold',
            data: props.topProductLines.map((item) => Number(item.units_sold) || 0),
            backgroundColor: '#2563eb',
            borderRadius: 4,
            maxBarThickness: 22,
        },
    ],
}));
const chartOptions = {
    indexAxis: 'y',
    plugins: {
        legend: { display: false },
        tooltip: {
            callbacks: {
                label: (context) => `${formatNumber(context.raw)} units sold`,
            },
        },
    },
    scales: {
        y: {
            ticks: { autoSkip: false },
        },
        x: { beginAtZero: true },
    },
};

const rememberSort = (event) => {
    sortState.field = event.sortField;
    sortState.order = event.sortOrder;

    router.get(
        route('product'),
        {
            search: search.value || undefined,
            productLine: lineFilter.value !== 'all' ? lineFilter.value : undefined,
            sort: event.sortField,
            direction: event.sortOrder === -1 ? 'desc' : 'asc',
        },
        {
            preserveState: true,
            preserveScroll: true,
            replace: true,
        },
    );
};
</script>

<template>
    <Head title="Products" />
    <AuthenticatedLayout>
        <div class="py-6 sm:py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div
                        v-for="card in [
                            { label: 'Total Products', value: formatNumber(totalProducts) },
                            { label: 'Units In Stock', value: formatNumber(totalStock) },
                            { label: 'Inventory Value', value: formatCurrency(totalValue) },
                        ]"
                        :key="card.label"
                        class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
                    >
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ card.label }}</p>
                        <p class="mt-2 text-2xl font-semibold tabular-nums text-gray-900">{{ card.value }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                    <ChartCard
                        title="Top 10 Most Sold Products"
                        subtitle="Peringkat produk berdasarkan unit terjual"
                        type="bar"
                        height="h-80"
                        :data="topProductsChartData"
                        :options="chartOptions"
                        empty-label="Belum ada data penjualan."
                    />

                    <ChartCard
                        title="Most Sold Product Lines"
                        subtitle="Peringkat product line berdasarkan unit terjual"
                        type="bar"
                        height="h-80"
                        :data="topProductLinesChartData"
                        :options="chartOptions"
                        empty-label="Belum ada data penjualan."
                    />
                </div>

                <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                        <div class="border-b border-gray-100 px-5 py-4">
                            <h2 class="text-base font-semibold text-gray-900">Top 10 Most Sold Products</h2>
                            <p class="mt-0.5 text-sm text-gray-500">Produk dengan unit penjualan tertinggi</p>
                        </div>
                        <DataTable :value="topProductsRows">
                            <template #empty>Belum ada data penjualan.</template>
                            <Column header="#" header-style="width: 3.5rem">
                                <template #body="{ index }">
                                    <span class="text-xs font-semibold text-gray-400">{{ index + 1 }}</span>
                                </template>
                            </Column>
                            <Column header="Product">
                                <template #body="{ data }">
                                    <span class="font-medium text-gray-900">{{ data.productName }}</span>
                                    <p class="text-xs text-gray-500">{{ data.productCode }} · {{ data.productLine }}</p>
                                </template>
                            </Column>
                            <Column header="Units" header-class="text-right" body-class="text-right tabular-nums">
                                <template #body="{ data }">{{ formatNumber(data.units_sold) }}</template>
                            </Column>
                            <Column header="Revenue" header-class="text-right" body-class="text-right font-medium text-gray-900 tabular-nums">
                                <template #body="{ data }">{{ formatCurrency(data.revenue) }}</template>
                            </Column>
                        </DataTable>
                    </div>

                    <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                        <div class="border-b border-gray-100 px-5 py-4">
                            <h2 class="text-base font-semibold text-gray-900">Sales by Product Line</h2>
                            <p class="mt-0.5 text-sm text-gray-500">Perbandingan penjualan antar product line</p>
                        </div>
                        <DataTable :value="topProductLines">
                            <template #empty>Belum ada data penjualan.</template>
                            <Column header="#" header-style="width: 3.5rem">
                                <template #body="{ index }">
                                    <span class="text-xs font-semibold text-gray-400">{{ index + 1 }}</span>
                                </template>
                            </Column>
                            <Column field="productLine" header="Product Line">
                                <template #body="{ data }">
                                    <span class="font-medium text-gray-900">{{ data.productLine }}</span>
                                </template>
                            </Column>
                            <Column header="Units Sold" header-class="text-right" body-class="text-right tabular-nums">
                                <template #body="{ data }">{{ formatNumber(data.units_sold) }}</template>
                            </Column>
                            <Column header="Revenue" header-class="text-right" body-class="text-right font-medium text-gray-900 tabular-nums">
                                <template #body="{ data }">{{ formatCurrency(data.revenue) }}</template>
                            </Column>
                        </DataTable>
                    </div>
                </div>

                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-3 border-b border-gray-100 px-5 py-4 lg:flex-row lg:items-center lg:justify-between">
                        <div>
                            <h2 class="text-base font-semibold text-gray-900">Daftar Produk</h2>
                            <p class="mt-0.5 text-sm text-gray-500">Katalog lengkap beserta skala dan harga jual</p>
                        </div>
                        <div class="flex flex-col gap-2 sm:flex-row">
                            <input
                                v-model="search"
                                type="search"
                                placeholder="Cari produk, kode, deskripsi…"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-xs focus:border-gray-900 focus:ring-gray-900 sm:w-64"
                                aria-label="Cari produk"
                            />
                            <select
                                v-model="lineFilter"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-xs focus:border-gray-900 focus:ring-gray-900 sm:w-48"
                                aria-label="Filter product line"
                            >
                                <option value="all">Semua product line</option>
                                <option v-for="line in lines" :key="line" :value="line">{{ line }}</option>
                            </select>
                        </div>
                    </div>

                    <DataTable
                        :value="filteredRows"
                        :sort-field="sortState.field"
                        :sort-order="sortState.order"
                        lazy
                        @sort="rememberSort"
                    >
                        <template #empty>Tidak ada produk yang cocok.</template>
                        <Column field="productCode" header="Code">
                            <template #body="{ data }">
                                <span class="font-mono text-xs font-medium text-gray-600">{{ data.productCode }}</span>
                            </template>
                        </Column>
                        <Column header="Product">
                            <template #body="{ data }">
                                <span class="font-medium text-gray-900">{{ data.productName ?? data.product_name ?? '—' }}</span>
                            </template>
                        </Column>
                        <Column field="productLine" header="Product Line" />
                        <Column header="Description" body-class="max-w-md whitespace-normal leading-relaxed">
                            <template #body="{ data }">
                                <span class="line-clamp-2 text-gray-600">
                                    {{ data.productDescription ?? data.product_description ?? '—' }}
                                </span>
                            </template>
                        </Column>
                        <Column field="productScale" header="Scale" sortable>
                            <template #body="{ data }">
                                <span class="whitespace-nowrap font-medium text-gray-700">
                                    {{ data.productScale ?? data.product_scale ?? '—' }}
                                </span>
                            </template>
                        </Column>
                        <Column
                            field="buyPrice"
                            header="Buy Price"
                            sortable
                            header-class="text-right"
                            body-class="text-right tabular-nums"
                        >
                            <template #body="{ data }">{{ formatCurrency(data.buyPrice ?? data.buy_price) }}</template>
                        </Column>
                        <Column
                            field="MSRP"
                            header="MSRP"
                            sortable
                            header-class="text-right"
                            body-class="text-right font-medium text-gray-900 tabular-nums"
                        >
                            <template #body="{ data }">{{ formatCurrency(data.MSRP ?? data.msrp) }}</template>
                        </Column>
                    </DataTable>

                    <nav
                        v-if="pagination?.last_page > 1"
                        class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 px-5 py-3.5"
                        aria-label="Products pagination"
                    >
                        <p class="text-xs text-gray-500">Halaman {{ pagination.current_page }} dari {{ pagination.last_page }}</p>
                        <div class="flex flex-wrap gap-1">
                            <component
                                :is="link.url ? Link : 'span'"
                                v-for="(link, index) in pagination.links"
                                :key="index"
                                :href="link.url || undefined"
                                preserve-scroll
                                class="rounded-md px-3 py-1.5 text-xs"
                                :class="link.active ? 'bg-gray-900 font-medium text-white' : link.url ? 'text-gray-600 hover:bg-gray-100' : 'cursor-default text-gray-300'"
                            >
                                {{ decodeLabel(link.label) }}
                            </component>
                        </div>
                    </nav>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>