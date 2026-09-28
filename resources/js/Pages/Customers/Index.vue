<script setup>
import { ref } from 'vue';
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

const search = ref(props.filters?.search ?? '');

const formatCurrency = (value) =>
    new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 0,
    }).format(Number(value) || 0);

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

const kpiCards = [
    { label: 'Total Customers', value: props.kpis.total_customers },
    { label: 'Total Orders', value: props.kpis.total_orders },
    { label: 'Total Revenue', value: formatCurrency(props.kpis.total_revenue) },
    { label: 'Avg Order Value', value: formatCurrency(props.kpis.avg_order_value) },
];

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
        <template #header>
            <h2 class="text-xl font-semibold leading-tight text-gray-800">
                Customers
            </h2>
        </template>

        <div class="py-12">
            <div class="mx-auto max-w-7xl space-y-6 sm:px-6 lg:px-8">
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
                            <h3 class="text-base font-semibold text-gray-900">
                                Data Customer
                            </h3>
                            <p class="text-sm text-gray-500">
                                Menampilkan {{ customers.from }}–{{ customers.to }} dari {{ customers.total }} customer
                            </p>
                        </div>

                        <input
                            v-model="search"
                            type="search"
                            placeholder="Cari nama, kota, negara…"
                            class="w-full rounded-md border-gray-300 shadow-sm sm:w-72"
                            @input="onSearchInput"
                        />
                    </div>

                    <DataTable :value="customers.data" :pt="dtPt">
                        <Column field="customerNumber" header="#">
                            <template #body="{ data }">
                                <span class="font-medium text-gray-900">
                                    #{{ data.customerNumber }}
                                </span>
                            </template>
                        </Column>
                        <Column field="customerName" header="Nama" sortable>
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
                        <template v-for="(link, index) in customers.links" :key="index">
                            <component
                                :is="link.url ? Link : 'span'"
                                v-if="link.url"
                                :href="link.url"
                                preserve-scroll
                                class="rounded-md px-3 py-1.5 text-sm"
                                :class="
                                    link.active
                                        ? 'bg-indigo-600 font-medium text-white'
                                        : 'text-gray-600 hover:bg-gray-100'
                                "
                            >
                                <span v-html="link.label"></span>
                            </component>
                            <span
                                v-else
                                class="rounded-md px-3 py-1.5 text-sm text-gray-400"
                                v-html="link.label"
                            ></span>
                        </template>
                    </nav>
                </div>
            </div>
        </div>
    </AuthenticatedLayout>
</template>