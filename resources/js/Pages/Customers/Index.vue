<script setup>
import { computed, onBeforeUnmount, ref, watch } from 'vue';
import { Head, Link, router } from '@inertiajs/vue3';
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import DataTable from 'primevue/datatable';
import Column from 'primevue/column';

const props = defineProps({
    customers: {
        type: Object,
        required: true,
    },
    kpis: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        default: () => ({ search: null }),
    },
});

const search = ref(props.filters.search ?? '');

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

let searchTimer;

const onSearchInput = () => {
    clearTimeout(searchTimer);
    searchTimer = setTimeout(() => {
        router.get(
            route('customers.index'),
            { search: search.value || undefined },
            { preserveState: true, preserveScroll: true, replace: true },
        );
    }, 400);
};

const clearSearch = () => {
    search.value = '';
    clearTimeout(searchTimer);
    router.get(
        route('customers.index'),
        {},
        { preserveState: true, preserveScroll: true, replace: true },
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
                                <span class="font-medium text-gray-900">
                                    {{ data.customerName }}
                                </span>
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
    </AuthenticatedLayout>
</template>
