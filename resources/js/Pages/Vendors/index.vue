<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

const props = defineProps({
    vendors: { type: [Array, Object], default: () => [] },
    products: { type: [Array, Object], default: () => [] },
    kpis: { type: Object, default: () => ({}) },
});
const search = ref('');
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
                <div class="rounded-lg bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div><h2 class="text-base font-semibold text-gray-900">Vendors</h2><p class="text-sm text-gray-500">Ringkasan produk dari setiap vendor.</p></div>
                        <input v-model="search" type="search" placeholder="Cari vendor..." class="w-full rounded-md border-gray-300 shadow-sm sm:w-72" aria-label="Cari vendor" />
                    </div>
                    <div class="overflow-x-auto rounded-lg border border-gray-100">
                    <DataTable :value="filteredRows" striped-rows responsive-layout="scroll" class="min-w-[680px]">
                        <template #empty><div class="py-8 text-center text-sm text-gray-400">Tidak ada vendor yang cocok.</div></template>
                        <Column header="Vendor"><template #body="{ data }"><span class="font-medium text-gray-900">{{ data.vendor ?? data.productVendor ?? data.product_vendor ?? '-' }}</span></template></Column>
                        <Column header="Products"><template #body="{ data }">{{ formatNumber(data.products_count ?? data.product_count) }}</template></Column>
                        <Column header="Units In Stock"><template #body="{ data }">{{ formatNumber(data.total_stock ?? data.quantityInStock) }}</template></Column>
                        <Column header="Revenue"><template #body="{ data }">{{ data.total_revenue ? formatNumber(data.total_revenue) : '-' }}</template></Column>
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