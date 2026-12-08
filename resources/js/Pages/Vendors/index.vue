<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useRemember } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';
import Chart from 'primevue/chart';

const props = defineProps({
    vendors: { type: [Array, Object], default: () => [] },
    products: { type: [Array, Object], default: () => [] },
    topVendors: { type: Array, default: () => [] },
    filters: { type: Object, default: () => ({}) },
    kpis: { type: Object, default: () => ({}) },
});
const search = ref('');
const sortState = useRemember({ field: null, order: 1 }, 'vendors.table.sort');
if (props.filters.sort) {
    sortState.field = props.filters.sort;
    sortState.order = props.filters.direction === 'desc' ? -1 : 1;
}
const rows = computed(() => {
    const source = props.vendors?.data ?? props.vendors;
    if (Array.isArray(source) && source.length) return source;
    const products = props.products?.data ?? props.products;
    if (!Array.isArray(products)) return [];
    const grouped = new Map();
    products.forEach((product) => {
        const vendor = product.productVendor ?? product.product_vendor ?? 'Unknown';
        const current = grouped.get(vendor) ?? { vendor, products_count: 0, total_stock: 0 };
        current.products_count += 1;
        current.total_stock += Number(product.quantityInStock ?? product.quantity_in_stock ?? 0) || 0;
        grouped.set(vendor, current);
    });
    return [...grouped.values()];
});
const filteredRows = computed(() => {
    const query = search.value.trim().toLowerCase();
    return rows.value.filter((row) => String(row.vendor ?? row.productVendor ?? row.product_vendor ?? '').toLowerCase().includes(query));
});
const numberValue = (value) => Number(value) || 0;
const formatNumber = (value) => new Intl.NumberFormat('en-US').format(numberValue(value));
const totalVendors = computed(() => props.kpis.total_vendors ?? rows.value.length);
const totalProducts = computed(() => props.kpis.total_products ?? rows.value.reduce((sum, row) => sum + numberValue(row.products_count ?? row.product_count), 0));
const totalStock = computed(() => props.kpis.total_stock ?? rows.value.reduce((sum, row) => sum + numberValue(row.total_stock ?? row.quantityInStock), 0));
const pagination = computed(() => props.vendors?.data ? props.vendors : null);
const decodeLabel = (label) => {
    const element = document.createElement('textarea');
    element.innerHTML = label;
    return element.value;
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
const topVendorRows = computed(() => props.topVendors.slice(0, 10));
const vendorChartData = computed(() => ({
    labels: topVendorRows.value.map((item) => item.vendor),
    datasets: [
        {
            label: 'Revenue',
            data: topVendorRows.value.map((item) => numberValue(item.total_revenue)),
            backgroundColor: '#111827',
            borderRadius: 5,
        },
    ],
}));
const vendorChartOptions = {
    maintainAspectRatio: false,
    indexAxis: 'y',
    plugins: {
        legend: { display: false },
        tooltip: {
            callbacks: {
                label: (context) => formatCurrency(context.raw),
            },
        },
    },
    scales: {
        y: { ticks: { autoSkip: false } },
        x: {
            beginAtZero: true,
            ticks: { callback: (value) => formatCurrency(value) },
        },
    },
};
const formatCurrency = (value) => new Intl.NumberFormat('en-US', {
    style: 'currency',
    currency: 'USD',
    maximumFractionDigits: 0,
}).format(numberValue(value));
const rememberSort = (event) => {
    sortState.field = event.sortField;
    sortState.order = event.sortOrder;

    router.get(
        route('vendor'),
        {
            search: search.value || undefined,
            sort: event.sortField,
            direction: event.sortOrder === -1 ? 'desc' : 'asc',
        },
        { preserveState: true, preserveScroll: true, replace: true },
    );
};
</script>

<template>
    <Head title="Vendors" />
    <AuthenticatedLayout>
        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div v-for="card in [
                        { label: 'Total Vendors', value: totalVendors },
                        { label: 'Products Supplied', value: totalProducts },
                        { label: 'Units In Stock', value: totalStock },
                    ]" :key="card.label" class="rounded-lg bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-gray-500">{{ card.label }}</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900">{{ formatNumber(card.value) }}</p>
                    </div>
                </div>
                <div class="rounded-lg bg-white p-5 shadow-sm">
                    <div class="mb-4">
                        <h2 class="text-base font-semibold text-gray-900">Top 10 Vendors by Revenue</h2>
                        <p class="text-sm text-gray-500">Vendor dengan kontribusi revenue terbesar.</p>
                    </div>
                    <div v-if="topVendorRows.length" class="h-80">
                        <Chart type="bar" :data="vendorChartData" :options="vendorChartOptions" class="h-full w-full" />
                    </div>
                    <div v-else class="flex h-80 items-center justify-center text-sm text-gray-400">
                        Belum ada data vendor.
                    </div>
                </div>
                <div class="rounded-lg bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div><h2 class="text-base font-semibold text-gray-900">Vendors</h2><p class="text-sm text-gray-500">Ringkasan produk dari setiap vendor.</p></div>
                        <input v-model="search" type="search" placeholder="Cari vendor..." class="w-full rounded-md border-gray-300 shadow-sm sm:w-72" aria-label="Cari vendor" />
                    </div>
                    <div class="overflow-x-auto rounded-lg border border-gray-100">
                    <DataTable
                        :value="filteredRows"
                        striped-rows
                        responsive-layout="scroll"
                        lazy
                        :sort-field="sortState.field"
                        :sort-order="sortState.order"
                        :pt="tablePt"
                        class="min-w-[680px]"
                        @sort="rememberSort"
                    >
                        <template #empty><div class="py-8 text-center text-sm text-gray-400">Tidak ada vendor yang cocok.</div></template>
                        <Column field="vendor" header="Vendor"><template #body="{ data }"><span class="font-medium text-gray-900">{{ data.vendor ?? data.productVendor ?? data.product_vendor ?? '-' }}</span></template></Column>
                        <Column field="products_count" header="Products" sortable header-class="text-right" body-class="text-right tabular-nums"><template #body="{ data }">{{ formatNumber(data.products_count ?? data.product_count) }}</template></Column>
                        <Column field="total_stock" header="Units In Stock" sortable header-class="text-right" body-class="text-right tabular-nums"><template #body="{ data }">{{ formatNumber(data.total_stock ?? data.quantityInStock) }}</template></Column>
                        <Column field="total_revenue" header="Revenue" sortable header-class="text-right" body-class="text-right tabular-nums"><template #body="{ data }">{{ data.total_revenue ? formatCurrency(data.total_revenue) : '-' }}</template></Column>
                    </DataTable>
                    </div>
                    <nav v-if="pagination?.last_page > 1" class="mt-5 flex flex-wrap items-center justify-between gap-3" aria-label="Vendors pagination">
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