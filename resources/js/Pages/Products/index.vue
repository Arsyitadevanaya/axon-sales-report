<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

const props = defineProps({
    products: { type: [Array, Object], default: () => [] },
    productLines: { type: Array, default: () => [] },
    kpis: { type: Object, default: () => ({}) },
});
const search = ref('');
const lineFilter = ref('all');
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
        const matchesSearch = !query || [row.productCode, row.productName, row.productLine, row.productVendor]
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
                <div class="rounded-lg bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                        <div><h2 class="text-base font-semibold text-gray-900">Products</h2><p class="text-sm text-gray-500">Daftar produk dan ketersediaan stok.</p></div>
                        <div class="flex flex-col gap-3 sm:flex-row">
                            <input v-model="search" type="search" placeholder="Cari produk, kode, vendor..." class="w-full rounded-md border-gray-300 shadow-sm sm:w-72" aria-label="Cari produk" />
                            <select v-model="lineFilter" class="w-full rounded-md border-gray-300 shadow-sm sm:w-48" aria-label="Filter product line">
                                <option value="all">Semua product line</option>
                                <option v-for="line in lines" :key="line" :value="line">{{ line }}</option>
                            </select>
                        </div>
                    </div>
                    <div class="overflow-x-auto rounded-lg border border-gray-100">
                    <DataTable :value="filteredRows" striped-rows responsive-layout="scroll" class="min-w-[900px]">
                        <template #empty><div class="py-8 text-center text-sm text-gray-400">Tidak ada produk yang cocok.</div></template>
                        <Column field="productCode" header="Code" />
                        <Column header="Product"><template #body="{ data }"><span class="font-medium text-gray-900">{{ data.productName ?? data.product_name ?? '-' }}</span></template></Column>
                        <Column field="productLine" header="Product Line" />
                        <Column field="productVendor" header="Vendor" />
                        <Column header="Stock"><template #body="{ data }">{{ formatNumber(stockOf(data)) }}</template></Column>
                        <Column header="Buy Price"><template #body="{ data }">{{ formatCurrency(data.buyPrice ?? data.buy_price) }}</template></Column>
                        <Column header="MSRP"><template #body="{ data }">{{ formatCurrency(data.MSRP ?? data.msrp) }}</template></Column>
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