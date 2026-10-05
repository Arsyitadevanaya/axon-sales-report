<script setup>
import { computed, ref } from 'vue';
import { Head, Link } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

const props = defineProps({
    inventory: {
        type: [Array, Object],
        default: () => [],
    },
    products: {
        type: [Array, Object],
        default: () => [],
    },
    kpis: {
        type: Object,
        default: () => ({}),
    },
});

const search = ref('');
const stockFilter = ref('all');

const sourceRows = computed(() => {
    const source = props.inventory?.data ?? props.inventory;

    if (Array.isArray(source) && source.length) {
        return source;
    }

    const productRows = props.products?.data ?? props.products;
    return Array.isArray(productRows) ? productRows : [];
});

const numberValue = (value) => Number(value) || 0;
const stockOf = (row) => numberValue(row.quantityInStock ?? row.quantity_in_stock ?? row.stock);

const filteredRows = computed(() => {
    const query = search.value.trim().toLowerCase();

    return sourceRows.value.filter((row) => {
        const matchesSearch =
            !query ||
            [row.productCode, row.productName, row.productLine, row.productVendor]
                .filter(Boolean)
                .some((value) => String(value).toLowerCase().includes(query));

        const stock = stockOf(row);
        const matchesStock =
            stockFilter.value === 'all' ||
            (stockFilter.value === 'low' && stock > 0 && stock <= 20) ||
            (stockFilter.value === 'out' && stock === 0);

        return matchesSearch && matchesStock;
    });
});

const formatNumber = (value) =>
    new Intl.NumberFormat('en-US').format(numberValue(value));

const formatCurrency = (value) =>
    new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 0,
    }).format(numberValue(value));

const totalProducts = computed(
    () => props.kpis.total_products ?? sourceRows.value.length,
);
const totalStock = computed(
    () =>
        props.kpis.total_stock ??
        sourceRows.value.reduce((total, row) => total + stockOf(row), 0),
);
const lowStock = computed(
    () =>
        props.kpis.low_stock ??
        sourceRows.value.filter((row) => stockOf(row) > 0 && stockOf(row) <= 20).length,
);
const outOfStock = computed(
    () => props.kpis.out_of_stock ?? sourceRows.value.filter((row) => stockOf(row) === 0).length,
);

const kpiCards = computed(() => [
    { label: 'Total Products', value: formatNumber(totalProducts.value) },
    { label: 'Units In Stock', value: formatNumber(totalStock.value) },
    { label: 'Low Stock', value: formatNumber(lowStock.value), alert: true },
    { label: 'Out of Stock', value: formatNumber(outOfStock.value), alert: true },
]);

const stockStatus = (stock) => {
    if (stock === 0) {
        return { label: 'Out of stock', class: 'bg-red-100 text-red-700' };
    }

    if (stock <= 20) {
        return { label: 'Low stock', class: 'bg-amber-100 text-amber-700' };
    }

    return { label: 'In stock', class: 'bg-emerald-100 text-emerald-700' };
};

const clearFilters = () => {
    search.value = '';
    stockFilter.value = 'all';
};
const pagination = computed(() => props.inventory?.data ? props.inventory : null);
const decodeLabel = (label) => {
    const element = document.createElement('textarea');
    element.innerHTML = label;
    return element.value;
};
</script>

<template>
    <Head title="Inventory" />

    <AuthenticatedLayout>
        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-2 lg:grid-cols-4">
                    <div
                        v-for="card in kpiCards"
                        :key="card.label"
                        class="rounded-lg bg-white p-5 shadow-sm"
                    >
                        <p class="text-sm font-medium text-gray-500">{{ card.label }}</p>
                        <p
                            class="mt-1 text-2xl font-bold"
                            :class="card.alert ? 'text-amber-600' : 'text-gray-900'"
                        >
                            {{ card.value }}
                        </p>
                    </div>
                </div>

                <div class="rounded-lg bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-5 flex flex-col gap-3 lg:flex-row lg:items-end lg:justify-between">
                        <div>
                            <h2 class="text-base font-semibold text-gray-900">
                                Inventory Overview
                            </h2>
                            <p class="text-sm text-gray-500">
                                Pantau jumlah stok dan produk yang perlu diisi ulang.
                            </p>
                        </div>

                        <div class="flex flex-col gap-3 sm:flex-row">
                            <label class="relative">
                                <span class="sr-only">Cari produk</span>
                                <input
                                    v-model="search"
                                    type="search"
                                    placeholder="Cari produk, line, vendor..."
                                    class="w-full rounded-md border-gray-300 pr-3 shadow-sm sm:w-72"
                                />
                            </label>
                            <label>
                                <span class="sr-only">Filter status stok</span>
                                <select
                                    v-model="stockFilter"
                                    class="w-full rounded-md border-gray-300 shadow-sm sm:w-40"
                                >
                                    <option value="all">Semua status</option>
                                    <option value="low">Low stock</option>
                                    <option value="out">Out of stock</option>
                                </select>
                            </label>
                            <button
                                v-if="search || stockFilter !== 'all'"
                                type="button"
                                class="rounded-md px-3 py-2 text-sm font-medium text-gray-600 hover:bg-gray-100"
                                @click="clearFilters"
                            >
                                Reset
                            </button>
                        </div>
                    </div>

                    <div class="overflow-x-auto rounded-lg border border-gray-100">
                    <DataTable
                        :value="filteredRows"
                        responsive-layout="scroll"
                        striped-rows
                        class="min-w-[900px]"
                    >
                        <template #empty>
                            <div class="py-8 text-center text-sm text-gray-400">
                                Tidak ada data inventory yang cocok.
                            </div>
                        </template>
                        <Column field="productCode" header="Code">
                            <template #body="{ data }">
                                <span class="font-medium text-gray-900">
                                    {{ data.productCode ?? data.product_code ?? '-' }}
                                </span>
                            </template>
                        </Column>
                        <Column field="productName" header="Product">
                            <template #body="{ data }">
                                <span class="font-medium text-gray-900">
                                    {{ data.productName ?? data.product_name ?? '-' }}
                                </span>
                            </template>
                        </Column>
                        <Column field="productLine" header="Product Line" />
                        <Column field="productVendor" header="Vendor" />
                        <Column header="Stock">
                            <template #body="{ data }">
                                <span class="font-semibold text-gray-900">
                                    {{ formatNumber(stockOf(data)) }}
                                </span>
                            </template>
                        </Column>
                        <Column header="Status">
                            <template #body="{ data }">
                                <span
                                    class="rounded-full px-2.5 py-1 text-xs font-medium"
                                    :class="stockStatus(stockOf(data)).class"
                                >
                                    {{ stockStatus(stockOf(data)).label }}
                                </span>
                            </template>
                        </Column>
                        <Column header="Buy Price">
                            <template #body="{ data }">
                                {{ formatCurrency(data.buyPrice ?? data.buy_price) }}
                            </template>
                        </Column>
                        <Column header="MSRP">
                            <template #body="{ data }">
                                {{ formatCurrency(data.MSRP ?? data.msrp) }}
                            </template>
                        </Column>
                    </DataTable>
                    </div>
                    <nav v-if="pagination?.last_page > 1" class="mt-5 flex flex-wrap items-center justify-between gap-3" aria-label="Inventory pagination">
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