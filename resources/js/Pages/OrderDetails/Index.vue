<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import Modal from '@/Components/Modal.vue';
import { Head } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';

const props = defineProps({
    orders: {
        type: Array,
        required: true,
    },
});

const selectedOrder = ref(null);
const searchQuery = ref('');
const statusFilter = ref('all');
const currentPage = ref(1);
const perPage = 20;

const statuses = computed(() => [...new Set(props.orders.map((order) => order.status).filter(Boolean))]);

const filteredOrders = computed(() => {
    const query = searchQuery.value.trim().toLowerCase();

    return props.orders.filter((order) => {
        const matchesQuery =
            !query ||
            String(order.order_number).toLowerCase().includes(query) ||
            String(order.customer_name ?? '').toLowerCase().includes(query);
        const matchesStatus = statusFilter.value === 'all' || order.status === statusFilter.value;

        return matchesQuery && matchesStatus;
    });
});

watch([searchQuery, statusFilter], () => {
    currentPage.value = 1;
});

const totalPages = computed(() => Math.max(1, Math.ceil(filteredOrders.value.length / perPage)));

const paginatedOrders = computed(() => {
    const start = (currentPage.value - 1) * perPage;

    return filteredOrders.value.slice(start, start + perPage);
});

const rangeLabel = computed(() => {
    const total = filteredOrders.value.length;

    if (!total) {
        return 'Tidak ada order yang cocok';
    }

    const from = (currentPage.value - 1) * perPage + 1;
    const to = Math.min(currentPage.value * perPage, total);

    return `Menampilkan ${from}–${to} dari ${total} order`;
});

const statusClass = (status) =>
    ({
        Shipped: 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        Disputed: 'bg-red-50 text-red-700 ring-red-200',
        Cancelled: 'bg-gray-100 text-gray-600 ring-gray-200',
        'In Process': 'bg-amber-50 text-amber-700 ring-amber-200',
        'On Hold': 'bg-orange-50 text-orange-700 ring-orange-200',
        Resolved: 'bg-sky-50 text-sky-700 ring-sky-200',
    })[status] ?? 'bg-gray-100 text-gray-600 ring-gray-200';

const showDetails = (order) => {
    selectedOrder.value = order;
};

const closeDetails = () => {
    selectedOrder.value = null;
};

const formatCurrency = (value) =>
    new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    }).format(Number(value) || 0);
</script>

<template>
    <Head title="Order Details" />

    <AuthenticatedLayout>
        <div class="py-6 sm:py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">
                <div class="overflow-hidden rounded-xl border border-gray-200 bg-white shadow-sm">
                    <div class="flex flex-col gap-3 border-b border-gray-100 px-5 py-4 sm:flex-row sm:items-center sm:justify-between">
                        <div>
                            <h2 class="text-base font-semibold text-gray-900">
                                Daftar Pesanan
                            </h2>
                            <p class="mt-0.5 text-sm text-gray-500">
                                {{ rangeLabel }}
                            </p>
                        </div>

                        <div class="flex flex-col gap-2 sm:flex-row sm:items-center">
                            <input
                                id="order-search"
                                v-model="searchQuery"
                                type="search"
                                aria-label="Cari nomor order atau customer"
                                placeholder="Cari nomor order atau customer…"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-xs focus:border-gray-900 focus:ring-gray-900 sm:w-64"
                            />

                            <select
                                v-model="statusFilter"
                                aria-label="Filter status order"
                                class="w-full rounded-lg border-gray-300 text-sm shadow-xs focus:border-gray-900 focus:ring-gray-900 sm:w-40"
                            >
                                <option value="all">Semua status</option>
                                <option v-for="status in statuses" :key="status" :value="status">
                                    {{ status }}
                                </option>
                            </select>
                        </div>
                    </div>

                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-sm text-gray-700">
                            <thead class="bg-gray-50/90">
                                <tr class="border-b border-gray-200">
                                    <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Order
                                    </th>
                                    <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Customer
                                    </th>
                                    <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Order Date
                                    </th>
                                    <th class="px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Status
                                    </th>
                                    <th class="px-5 py-3.5 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Total
                                    </th>
                                    <th class="px-5 py-3.5 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Aksi
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100">
                                <tr
                                    v-for="order in paginatedOrders"
                                    :key="order.order_number"
                                    class="transition-colors hover:bg-gray-50/80"
                                >
                                    <td class="px-5 py-3.5 font-medium text-gray-900">
                                        #{{ order.order_number }}
                                    </td>

                                    <td class="px-5 py-3.5 text-gray-800">
                                        {{ order.customer_name }}
                                    </td>

                                    <td class="px-5 py-3.5 tabular-nums text-gray-600">
                                        {{ order.order_date }}
                                    </td>

                                    <td class="px-5 py-3.5">
                                        <span
                                            class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
                                            :class="statusClass(order.status)"
                                        >
                                            {{ order.status }}
                                        </span>
                                    </td>

                                    <td class="px-5 py-3.5 text-right font-medium tabular-nums text-gray-900">
                                        {{ formatCurrency(order.total_amount) }}
                                    </td>

                                    <td class="px-5 py-3.5 text-right">
                                        <button
                                            type="button"
                                            class="rounded-md bg-gray-900 px-3 py-1.5 text-xs font-medium text-white transition-colors hover:bg-gray-700"
                                            @click="showDetails(order)"
                                        >
                                            Detail
                                        </button>
                                    </td>
                                </tr>

                                <tr v-if="filteredOrders.length === 0">
                                    <td colspan="6" class="px-5 py-10 text-center text-sm text-gray-400">
                                        Order tidak ditemukan.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <div
                        v-if="totalPages > 1"
                        class="flex items-center justify-between border-t border-gray-100 px-5 py-3.5"
                    >
                        <p class="text-xs text-gray-500">
                            Halaman {{ currentPage }} dari {{ totalPages }}
                        </p>
                        <div class="flex items-center gap-1.5">
                            <button
                                type="button"
                                :disabled="currentPage <= 1"
                                class="rounded-md border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-700 transition-colors hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40"
                                @click="currentPage -= 1"
                            >
                                Sebelumnya
                            </button>
                            <button
                                type="button"
                                :disabled="currentPage >= totalPages"
                                class="rounded-md border border-gray-200 px-3 py-1.5 text-xs font-medium text-gray-700 transition-colors hover:bg-gray-50 disabled:cursor-not-allowed disabled:opacity-40"
                                @click="currentPage += 1"
                            >
                                Selanjutnya
                            </button>
                        </div>
                    </div>
                </div>
            </div>
        </div>

        <Modal :show="Boolean(selectedOrder)" max-width="4xl" @close="closeDetails">
            <template v-if="selectedOrder">
                <div class="flex items-start justify-between gap-4 border-b border-gray-200 p-5">
                    <div>
                        <div class="flex items-center gap-2.5">
                            <h2 class="text-lg font-semibold text-gray-900">
                                Order #{{ selectedOrder.order_number }}
                            </h2>
                            <span
                                class="inline-flex rounded-full px-2.5 py-0.5 text-xs font-medium ring-1 ring-inset"
                                :class="statusClass(selectedOrder.status)"
                            >
                                {{ selectedOrder.status }}
                            </span>
                        </div>
                        <p class="mt-0.5 text-sm text-gray-500">
                            {{ selectedOrder.customer_name }}
                        </p>
                    </div>

                    <button
                        type="button"
                        aria-label="Tutup detail order"
                        class="rounded-md p-1 text-gray-400 transition-colors hover:bg-gray-100 hover:text-gray-600"
                        @click="closeDetails"
                    >
                        <svg class="h-5 w-5" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                            <path
                                fill-rule="evenodd"
                                d="M4.293 4.293a1 1 0 011.414 0L10 8.586l4.293-4.293a1 1 0 111.414 1.414L11.414 10l4.293 4.293a1 1 0 01-1.414 1.414L10 11.414l-4.293 4.293a1 1 0 01-1.414-1.414L8.586 10 4.293 5.707a1 1 0 010-1.414z"
                                clip-rule="evenodd"
                            />
                        </svg>
                    </button>
                </div>

                <div class="max-h-[70vh] space-y-5 overflow-y-auto p-5">
                    <div class="grid grid-cols-1 gap-3 sm:grid-cols-3">
                        <div class="rounded-lg bg-gray-50 p-3.5">
                            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Order Date</p>
                            <p class="mt-1 text-sm font-semibold tabular-nums text-gray-900">
                                {{ selectedOrder.order_date }}
                            </p>
                        </div>

                        <div class="rounded-lg bg-gray-50 p-3.5">
                            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Required Date</p>
                            <p class="mt-1 text-sm font-semibold tabular-nums text-gray-900">
                                {{ selectedOrder.required_date }}
                            </p>
                        </div>

                        <div class="rounded-lg bg-gray-50 p-3.5">
                            <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Shipped Date</p>
                            <p class="mt-1 text-sm font-semibold tabular-nums text-gray-900">
                                {{ selectedOrder.shipped_date ?? '—' }}
                            </p>
                        </div>
                    </div>

                    <div class="overflow-hidden rounded-lg border border-gray-200">
                        <table class="w-full border-collapse text-left text-sm text-gray-700">
                            <thead class="bg-gray-50">
                                <tr class="border-b border-gray-200">
                                    <th class="px-4 py-2.5 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Product
                                    </th>
                                    <th class="px-4 py-2.5 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Qty
                                    </th>
                                    <th class="px-4 py-2.5 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Price
                                    </th>
                                    <th class="px-4 py-2.5 text-right text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Subtotal
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100">
                                <tr v-for="item in selectedOrder.items" :key="item.product_name">
                                    <td class="px-4 py-2.5 font-medium text-gray-900">
                                        {{ item.product_name }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right tabular-nums text-gray-600">
                                        {{ item.quantity }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right tabular-nums text-gray-600">
                                        {{ formatCurrency(item.price) }}
                                    </td>
                                    <td class="px-4 py-2.5 text-right font-medium tabular-nums text-gray-900">
                                        {{ formatCurrency(item.subtotal) }}
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>
                </div>

                <div class="flex items-center justify-between border-t border-gray-200 px-5 py-4">
                    <div>
                        <p class="text-xs font-medium uppercase tracking-wide text-gray-500">Total Amount</p>
                        <p class="text-lg font-bold tabular-nums text-gray-900">
                            {{ formatCurrency(selectedOrder.total_amount) }}
                        </p>
                    </div>
                    <button
                        type="button"
                        class="rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-gray-700"
                        @click="closeDetails"
                    >
                        Tutup
                    </button>
                </div>
            </template>
        </Modal>
    </AuthenticatedLayout>
</template>
