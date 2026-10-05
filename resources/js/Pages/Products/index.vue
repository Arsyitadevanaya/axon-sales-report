<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useRemember } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Chart from 'primevue/chart';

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
            borderRadius: 5,
        },
    ],
}));
const topProductLinesChartData = computed(() => ({
    labels: props.topProductLines.map((item) => item.productLine),
    datasets: [
        {
            label: 'Units Sold',
            data: props.topProductLines.map((item) => Number(item.units_sold) || 0),
            backgroundColor: '#4b5563',
            borderRadius: 5,
        },
    ],
}));
const chartOptions = {
    maintainAspectRatio: false,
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
const tablePt = {
    table: { class: 'w-full border-collapse text-sm' },
    thead: { class: 'bg-gray-50' },
    headerRow: { class: 'border-b border-gray-200' },
    headerCell: { class: 'whitespace-nowrap px-5 py-4 text-left text-xs font-semibold uppercase tracking-wide text-gray-500' },
    bodyRow: { class: 'border-b border-gray-100 transition-colors hover:bg-gray-50' },
    bodyCell: { class: 'px-5 py-4 align-middle text-gray-700' },
    emptyMessage: { class: 'px-5 py-10 text-center text-sm text-gray-400' },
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
        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div v-for="card in [
                        { label: 'Total Products', value: formatNumber(totalProducts) },
                        { label: 'Units In Stock', value: formatNumber(totalStock) },
                        { label: 'Inventory Value', value: formatCurrency(totalValue) },
                    ]" :key="card.label" class="rounded-lg bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-gray-500">{{ card.label }}</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900">{{ card.value }}</p>
                    </div>
                </div>

                <div class="grid grid-cols-1 gap-6 xl:grid-cols-2">
                    <div class="rounded-lg bg-white p-5 shadow-sm">
                        <div class="mb-4">
                            <h2 class="text-base font-semibold text-gray-900">Top 10 Most Sold Products</h2>
                            <p class="text-sm text-gray-500">Peringkat produk berdasarkan unit terjual.</p>
                        </div>
                        <div v-if="topProductsRows.length" class="h-80">
                            <Chart type="bar" :data="topProductsChartData" :options="chartOptions" class="h-full w-full" />
                        </div>
                        <div v-else class="flex h-80 items-center justify-center text-sm text-gray-400">
                            Belum ada data penjualan.
                        </div>
                    </div>

                    <div class="rounded-lg bg-white p-5 shadow-sm">
                        <div class="mb-4">
                            <h2 class="text-base font-semibold text-gray-900">Most Sold Product Lines</h2>
                            <p class="text-sm text-gray-500">Peringkat product line berdasarkan unit terjual.</p>
                        </div>
                        <div v-if="topProductLines.length" class="h-80">
                            <Chart type="bar" :data="topProductLinesChartData" :options="chartOptions" class="h-full w-full" />
                        </div>
                        <div v-else class="flex h-80 items-center justify-center text-sm text-gray-400">
                            Belum ada data penjualan.
                        </div>
                    </div>
                </div>

                <div class="rounded-lg bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-5">
                        <h2 class="text-base font-semibold text-gray-900">Top 10 Most Sold Products</h2>
                        <p class="text-sm text-gray-500">Produk dengan unit penjualan tertinggi.</p>
                    </div>
                    <div class="overflow-x-auto rounded-lg border border-gray-100">
                        <DataTable :value="topProductsRows" striped-rows :pt="tablePt" class="min-w-[760px]">
                            <template #empty>
                                <div class="py-8 text-center text-sm text-gray-400">Belum ada data penjualan.</div>
                            </template>
                            <Column header="#" header-style="width: 4rem">
                                <template #body="{ index }">
                                    <span class="font-semibold text-gray-500">{{ index + 1 }}</span>
                                </template>
                            </Column>
                            <Column field="productCode" header="Code" />
                            <Column header="Product">
                                <template #body="{ data }">
                                    <span class="font-medium text-gray-900">{{ data.productName }}</span>
                                </template>
                            </Column>
                            <Column field="productLine" header="Product Line" />
                            <Column header="Units Sold" header-class="text-right" body-class="text-right tabular-nums">
                                <template #body="{ data }">{{ formatNumber(data.units_sold) }}</template>
                            </Column>
                            <Column header="Revenue" header-class="text-right" body-class="text-right tabular-nums">
                                <template #body="{ data }">{{ formatCurrency(data.revenue) }}</template>
                            </Column>
                        </DataTable>
                    </div>
                </div>

                <div class="rounded-lg bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-5">
                        <h2 class="text-base font-semibold text-gray-900">Sales by Product Line</h2>
                        <p class="text-sm text-gray-500">Perbandingan penjualan antar product line.</p>
                    </div>
                    <div class="overflow-x-auto rounded-lg border border-gray-100">
                        <DataTable :value="topProductLines" striped-rows :pt="tablePt" class="min-w-[600px]">
                            <template #empty>
                                <div class="py-8 text-center text-sm text-gray-400">Belum ada data penjualan.</div>
                            </template>
                            <Column header="Rank" header-style="width: 5rem">
                                <template #body="{ index }">
                                    <span class="font-semibold text-gray-500">{{ index + 1 }}</span>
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
                            <Column header="Revenue" header-class="text-right" body-class="text-right tabular-nums">
                                <template #body="{ data }">{{ formatCurrency(data.revenue) }}</template>
                            </Column>
                        </DataTable>
                    </div>
                </div>

                <div class="rounded-lg bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                        <div><h2 class="text-base font-semibold text-gray-900">Products</h2><p class="text-sm text-gray-500">Daftar produk dan ketersediaan stok.</p></div>
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <input v-model="search" type="search" placeholder="Cari produk, kode, description..." class="w-full rounded-md border-gray-300 shadow-sm sm:w-72" aria-label="Cari produk" />
                            <select v-model="lineFilter" class="w-full rounded-md border-gray-300 shadow-sm sm:w-48" aria-label="Filter product line">
                                <option value="all">Semua product line</option>
                                <option v-for="line in lines" :key="line" :value="line">{{ line }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="overflow-x-auto rounded-lg border border-gray-100">
                    <DataTable
                    :value="filteredRows"
                    striped-rows
                    responsive-layout="scroll"
                    :sort-field="sortState.field"
                    :sort-order="sortState.order"
                    lazy
                    :pt="tablePt"
                    class="min-w-[900px]"
                    @sort="rememberSort"
                    >
                        <template #empty><div class="py-8 text-center text-sm text-gray-400">Tidak ada produk yang cocok.</div></template>
                        <Column field="productCode" header="Code" />
                        <Column header="Product"><template #body="{ data }"><span class="font-medium text-gray-900">{{ data.productName ?? data.product_name ?? '-' }}</span></template></Column>
                        <Column field="productLine" header="Product Line" />
                        <Column
                            header="Description"
                            body-class="max-w-md whitespace-normal leading-relaxed"
                        >
                            <template #body="{ data }">
                                <span class="line-clamp-2 text-gray-600">
                                    {{ data.productDescription ?? data.product_description ?? '-' }}
                                </span>
                            </template>
                        </Column>
                        <Column
                            field="productScale"
                            header="Scale"
                            sortable
                        >
                            <template #body="{ data }">
                                <span class="whitespace-nowrap font-medium text-gray-700">
                                    {{ data.productScale ?? data.product_scale ?? '-' }}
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
                            body-class="text-right tabular-nums"
                        >
                            <template #body="{ data }">{{ formatCurrency(data.MSRP ?? data.msrp) }}</template>
                        </Column>
                    </DataTable>
                    </div>
                    <nav v-if="pagination?.last_page > 1" class="mt-5 flex flex-wrap items-center justify-between gap-3" aria-label="Products pagination">
                        <p class="text-sm text-gray-500">Halaman {{ pagination.current_page }} dari {{ pagination.last_page }}</p>
                        <div class="flex flex-wrap gap-1">
                            <component
                                :is="link.url ? Link : 'span'"
                                v-for="(link, index) in pagination.links"
                                :key="index"
                                :href="link.url || undefined"
                                preserve-scroll
                                class="rounded-md px-3 py-1.5 text-sm"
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