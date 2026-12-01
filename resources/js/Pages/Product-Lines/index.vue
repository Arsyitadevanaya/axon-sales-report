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
        <div class="py-6 sm:py-8">
            <div class="mx-auto max-w-7xl space-y-6 px-4 sm:px-6 lg:px-8">
                <div class="grid grid-cols-1 gap-4 sm:grid-cols-3">
                    <div
                        v-for="card in [
                            { label: 'Product Lines', value: totalLines },
                            { label: 'Total Products', value: totalProducts },
                            { label: 'Units In Stock', value: totalStock },
                        ]"
                        :key="card.label"
                        class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm"
                    >
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">{{ card.label }}</p>
                        <p class="mt-2 text-2xl font-semibold tabular-nums text-gray-900">{{ formatNumber(card.value) }}</p>
                    </div>
                </div>

                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-3 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-base font-semibold text-gray-900">Daftar Product Line</h2>
                            <p class="mt-0.5 text-sm text-gray-500">Kelompok lini produk beserta jumlah item dan stok</p>
                        </div>
                        <input
                            v-model="search"
                            type="search"
                            placeholder="Cari product line…"
                            class="w-full rounded-lg border-gray-300 text-sm shadow-xs focus:border-gray-900 focus:ring-gray-900 sm:w-64"
                            aria-label="Cari product line"
                        />
                    </div>

                    <DataTable
                        :value="filteredRows"
                        lazy
                        :sort-field="sortState.field"
                        :sort-order="sortState.order"
                        @sort="rememberSort"
                    >
                        <template #empty>Tidak ada product line yang cocok.</template>
                        <Column header="Product Line">
                            <template #body="{ data }">
                                <span class="font-medium text-gray-900">{{ data.productLine ?? data.product_line ?? '—' }}</span>
                            </template>
                        </Column>
                        <Column header="Description" body-class="max-w-xl whitespace-normal leading-relaxed">
                            <template #body="{ data }">
                                <span class="line-clamp-2 text-gray-600">{{ data.textDescription ?? data.description ?? '—' }}</span>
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
                            body-class="text-right font-medium text-gray-900 tabular-nums"
                        >
                            <template #body="{ data }">{{ formatNumber(data.total_stock ?? data.quantityInStock) }}</template>
                        </Column>
                    </DataTable>

                    <nav
                        v-if="pagination?.last_page > 1"
                        class="flex flex-wrap items-center justify-between gap-3 border-t border-gray-100 px-5 py-3.5"
                        aria-label="Product lines pagination"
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