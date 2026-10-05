<script setup>
import { computed, ref } from 'vue';
import { Head, Link, router, useRemember } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

const props = defineProps({
    productLines: { type: [Array, Object], default: () => [] },
    product_lines: { type: [Array, Object], default: () => [] },
    filters: { type: Object, default: () => ({}) },
    kpis: { type: Object, default: () => ({}) },
});

const search = ref('');
const sortState = useRemember(
    { field: null, order: 1 },
    'product-lines.table.sort',
);
if (props.filters.sort) {
    sortState.field = props.filters.sort;
    sortState.order = props.filters.direction === 'desc' ? -1 : 1;
}
const rows = computed(() => {
    const source = props.productLines?.data ?? props.productLines;
    const fallback = props.product_lines?.data ?? props.product_lines;
    return Array.isArray(source) && source.length ? source : (Array.isArray(fallback) ? fallback : []);
});
const numberValue = (value) => Number(value) || 0;
const formatNumber = (value) => new Intl.NumberFormat('en-US').format(numberValue(value));
const filteredRows = computed(() => {
    const query = search.value.trim().toLowerCase();
    return rows.value.filter((row) =>
        !query || [row.productLine, row.product_line, row.textDescription, row.description]
            .filter(Boolean).some((value) => String(value).toLowerCase().includes(query)),
    );
});
const totalLines = computed(() => props.kpis.total_product_lines ?? rows.value.length);
const totalProducts = computed(() =>
    props.kpis.total_products ?? rows.value.reduce((sum, row) => sum + numberValue(row.products_count ?? row.product_count), 0),
);
const totalStock = computed(() =>
    props.kpis.total_stock ?? rows.value.reduce((sum, row) => sum + numberValue(row.total_stock ?? row.quantityInStock), 0),
);
const pagination = computed(() => props.productLines?.data ? props.productLines : (props.product_lines?.data ? props.product_lines : null));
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
const rememberSort = (event) => {
    sortState.field = event.sortField;
    sortState.order = event.sortOrder;

    router.get(
        route('product-line'),
        {
            search: search.value || undefined,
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
    <Head title="Product Lines" />
    <AuthenticatedLayout>
        <div class="py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div v-for="card in [
                        { label: 'Product Lines', value: totalLines },
                        { label: 'Total Products', value: totalProducts },
                        { label: 'Units In Stock', value: totalStock },
                    ]" :key="card.label" class="rounded-lg bg-white p-5 shadow-sm">
                        <p class="text-sm font-medium text-gray-500">{{ card.label }}</p>
                        <p class="mt-1 text-2xl font-bold text-gray-900">{{ formatNumber(card.value) }}</p>
                    </div>
                </div>
                <div class="rounded-lg bg-white p-4 shadow-sm sm:p-6">
                    <div class="mb-5 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
                        <div>
                            <h2 class="text-base font-semibold text-gray-900">Product Lines</h2>
                            <p class="text-sm text-gray-500">Kelompok produk dan jumlah stoknya.</p>
                        </div>
                        <input v-model="search" type="search" placeholder="Cari product line..."
                            class="w-full rounded-md border-gray-300 shadow-sm sm:w-72" aria-label="Cari product line" />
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
                        class="min-w-[760px]"
                        @sort="rememberSort"
                    >
                        <template #empty><div class="py-8 text-center text-sm text-gray-400">Tidak ada product line yang cocok.</div></template>
                        <Column header="Product Line">
                            <template #body="{ data }"><span class="font-medium text-gray-900">{{ data.productLine ?? data.product_line ?? '-' }}</span></template>
                        </Column>
                        <Column header="Description" body-class="max-w-xl whitespace-normal leading-relaxed">
                            <template #body="{ data }">
                                <span class="line-clamp-2 text-gray-600">{{ data.textDescription ?? data.description ?? '-' }}</span>
                            </template>
                        </Column>
                        <Column
                            field="products_count"
                            header="Products"
                            sortable
                            header-class="text-right"
                            body-class="text-right tabular-nums"
                        >
                            <template #body="{ data }">{{ formatNumber(data.products_count ?? data.product_count) }}</template>
                        </Column>
                        <Column
                            field="total_stock"
                            header="Units In Stock"
                            sortable
                            header-class="text-right"
                            body-class="text-right tabular-nums"
                        >
                            <template #body="{ data }">{{ formatNumber(data.total_stock ?? data.quantityInStock) }}</template>
                        </Column>
                    </DataTable>
                    </div>
                    <nav v-if="pagination?.last_page > 1" class="mt-5 flex flex-wrap items-center justify-between gap-3" aria-label="Product lines pagination">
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