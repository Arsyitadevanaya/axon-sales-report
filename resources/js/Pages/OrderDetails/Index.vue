<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed, ref, watch } from 'vue';
import { router } from '@inertiajs/vue3';

const props = defineProps({
    orders: {
        type: Array,
        required: true,
    },
    pagination: {
        type: Object,
        required: true,
    },
    filters: {
        type: Object,
        required: true,
    },
});

const selectedOrder = ref(null);
const searchQuery = ref(props.filters.search ?? '');

let searchTimeout;

watch(searchQuery, (value) => {
    clearTimeout(searchTimeout);

    searchTimeout = setTimeout(() => {
        router.get(
            route('order-details.index'),
            { search: value.trim() || undefined },
            {
                preserveState: true,
                preserveScroll: true,
                replace: true,
            }
        );
    }, 300);
});

const filteredOrders = computed(() => props.orders);



const goToPage = (page) => {
    if (page < 1 || page > props.pagination.last_page) {
        return;
    }

    router.get(
        route('order-details.index'),
        {
            page,
            search: searchQuery.value.trim() || undefined,
        },
        {
            preserveState: true,
            preserveScroll: true,
        }
    );
};

const showDetails = (order) => {
    selectedOrder.value = order;
};

const closeDetails = () => {
    selectedOrder.value = null;
};

const formatCurrency = (value) => {
    return Number(value).toLocaleString('en-US', {
        minimumFractionDigits: 2,
        maximumFractionDigits: 2,
    });
};
</script>

<template>

    <Head title="Order Details" />

    <AuthenticatedLayout>
        <div class="py-8">
            <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8">

                <!-- Header -->
                <div class="mb-6">
                    <h1 class="text-2xl font-bold text-gray-900">
                        Order Details
                    </h1>
                    <p class="mt-1 text-sm text-gray-500">
                        Daftar detail pesanan pelanggan Axon.
                    </p>
                </div>

                <!-- Search -->
                <div class="mb-4 rounded-xl bg-white p-4 shadow-sm">
                    <label for="order-search" class="mb-2 block text-sm font-medium text-gray-700">
                        Search Order Number
                    </label>

                    <input id="order-search" v-model="searchQuery" type="text" placeholder="Masukkan nomor order..."
                        class="w-full rounded-lg border-gray-300 text-sm shadow-sm focus:border-gray-500 focus:ring-gray-500 md:max-w-md" />
                </div>

                <!-- Order Table -->
                <div class="overflow-hidden rounded-xl bg-white shadow-sm">
                    <div class="overflow-x-auto">
                        <table class="w-full border-collapse text-left text-sm text-gray-700">
                            <thead class="bg-gray-50/90">
                                <tr class="border-b border-gray-200">
                                    <th class="whitespace-nowrap px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Order Number
                                    </th>
                                    <th class="whitespace-nowrap px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Customer
                                    </th>
                                    <th class="whitespace-nowrap px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Order Date
                                    </th>
                                    <th class="whitespace-nowrap px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Status
                                    </th>
                                    <th class="whitespace-nowrap px-5 py-3.5 text-center text-xs font-semibold uppercase tracking-wider text-gray-500">
                                        Action
                                    </th>
                                </tr>
                            </thead>

                            <tbody class="divide-y divide-gray-100 bg-white">
                                <tr v-for="order in filteredOrders" :key="order.order_number"
                                    class="transition-colors hover:bg-gray-50/80">
                                    <td class="px-5 py-3.5 align-middle font-medium text-gray-900">
                                        #{{ order.order_number }}
                                    </td>

                                    <td class="px-5 py-3.5 align-middle text-gray-700">
                                        {{ order.customer_name }}
                                    </td>

                                    <td class="px-5 py-3.5 align-middle text-gray-600">
                                        {{ order.order_date }}
                                    </td>

                                    <td class="px-5 py-3.5 align-middle">
                                        <span class="inline-flex rounded-full px-3 py-1 text-xs font-semibold" :class="{
                                            'bg-green-100 text-green-700': order.status === 'Shipped',
                                            'bg-blue-100 text-blue-700': order.status === 'Resolved',
                                            'bg-yellow-100 text-yellow-800': order.status === 'In Process',
                                            'bg-red-100 text-red-700': order.status === 'Cancelled',
                                            'bg-purple-100 text-purple-700': order.status === 'On Hold',
                                            'bg-gray-100 text-gray-700': ![
                                                'Shipped',
                                                'Resolved',
                                                'In Process',
                                                'Cancelled',
                                                'On Hold'
                                            ].includes(order.status),
                                        }">
                                            {{ order.status }}
                                        </span>
                                    </td>

                                    <td class="px-5 py-3.5 text-center align-middle">
                                        <button type="button" @click="showDetails(order)"
                                            class="rounded-lg bg-gray-900 px-3 py-2 text-xs font-medium text-white transition hover:bg-gray-700">
                                            View Details
                                        </button>
                                    </td>
                                </tr>

                                <tr v-if="filteredOrders.length === 0">
                                    <td colspan="5" class="px-5 py-10 text-center text-sm text-gray-400">
                                        Order tidak ditemukan.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
                    </div>

                    <!-- Pagination -->
                    <div
                        class="mt-4 flex flex-wrap items-center justify-between gap-3 rounded-xl bg-white p-4 shadow-sm">
                        <p class="text-sm text-gray-600">
                            Menampilkan {{ pagination.from ?? 0 }}–{{ pagination.to ?? 0 }}
                            dari {{ pagination.total }} pesanan
                        </p>

                        <div class="flex items-center gap-2">
                            <button type="button" @click="goToPage(pagination.current_page - 1)"
                                :disabled="pagination.current_page <= 1"
                                class="rounded-md border px-3 py-2 text-sm disabled:opacity-40">
                                Previous
                            </button>

                            <span class="text-sm text-gray-700">
                                {{ pagination.current_page }} / {{ pagination.last_page }}
                            </span>

                            <button type="button" @click="goToPage(pagination.current_page + 1)"
                                :disabled="pagination.current_page >= pagination.last_page"
                                class="rounded-md border px-3 py-2 text-sm disabled:opacity-40">
                                Next
                            </button>
                        </div>
                    </div>
                </div>

                <!-- Order Details Modal -->
                <div v-if="selectedOrder" class="fixed inset-0 z-50 flex items-center justify-center bg-black/50 p-4"
                    @click.self="closeDetails">
                    <div class="w-full max-w-4xl overflow-hidden rounded-xl bg-white shadow-xl" role="dialog"
                        aria-modal="true" aria-labelledby="order-modal-title">
                        <!-- Modal Header -->
                        <div class="flex items-center justify-between border-b px-6 py-4">
                            <div>
                                <h2 id="order-modal-title" class="text-lg font-semibold text-gray-900">
                                    Order #{{ selectedOrder.order_number }}
                                </h2>

                                <p class="mt-1 text-sm text-gray-500">
                                    {{ selectedOrder.customer_name }}
                                </p>
                            </div>

                            <button type="button" @click="closeDetails"
                                class="rounded-lg border border-gray-300 px-3 py-2 text-sm text-gray-600 hover:bg-gray-100">
                                Close
                            </button>
                        </div>


                        <!-- Modal Content -->
                        <div class="max-h-[75vh] overflow-y-auto p-6">

                            <!-- Order Information -->
                            <div class="mb-6 grid grid-cols-1 gap-4 sm:grid-cols-3">
                                <div class="rounded-lg bg-gray-50 p-4">
                                    <p class="text-xs text-gray-500">Order Date</p>
                                    <p class="mt-1 font-medium text-gray-900">
                                        {{ selectedOrder.order_date }}
                                    </p>
                                </div>

                                <div class="rounded-lg bg-gray-50 p-4">
                                    <p class="text-xs text-gray-500">Required Date</p>
                                    <p class="mt-1 font-medium text-gray-900">
                                        {{ selectedOrder.required_date }}
                                    </p>
                                </div>

                                <div class="rounded-lg bg-gray-50 p-4">
                                    <p class="text-xs text-gray-500">Shipped Date</p>
                                    <p class="mt-1 font-medium text-gray-900">
                                        {{ selectedOrder.shipped_date ?? '-' }}
                                    </p>
                                </div>
                            </div>

                            <!-- Product Table -->
                            <h3 class="mb-3 font-semibold text-gray-900">
                                Order Items
                            </h3>

                            <div class="overflow-x-auto rounded-lg border border-gray-200">
                                <table class="w-full border-collapse text-left text-sm text-gray-700">
                                    <thead class="bg-gray-50/90">
                                        <tr class="border-b border-gray-200">
                                            <th class="whitespace-nowrap px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                                Product
                                            </th>
                                            <th class="whitespace-nowrap px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                                Quantity
                                            </th>
                                            <th class="whitespace-nowrap px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                                Price
                                            </th>
                                            <th class="whitespace-nowrap px-5 py-3.5 text-xs font-semibold uppercase tracking-wider text-gray-500">
                                                Subtotal
                                            </th>
                                        </tr>
                                    </thead>

                                    <tbody class="divide-y divide-gray-100 bg-white">
                                        <tr v-for="item in selectedOrder.items" :key="item.product_name"
                                            class="transition-colors hover:bg-gray-50/80">
                                            <td class="px-5 py-3.5 align-middle font-medium text-gray-900">
                                                {{ item.product_name }}
                                            </td>

                                            <td class="px-5 py-3.5 align-middle text-gray-600">
                                                {{ item.quantity }}
                                            </td>

                                            <td class="px-5 py-3.5 align-middle text-gray-600">
                                                ${{ formatCurrency(item.price) }}
                                            </td>

                                            <td class="px-5 py-3.5 align-middle font-medium text-gray-900">
                                                ${{ formatCurrency(item.subtotal) }}
                                            </td>
                                        </tr>
                                    </tbody>
                                </table>
                            </div>

                            <!-- Total -->
                            <div class="mt-5 flex justify-end border-t pt-4">
                                <div class="text-right">
                                    <p class="text-sm text-gray-500">
                                        Total Amount
                                    </p>

                                    <p class="text-2xl font-bold text-gray-900">
                                        ${{ formatCurrency(selectedOrder.total_amount) }}
                                    </p>
                                </div>
                            </div>
                        </div>
                    </div>
                </div>
            </div>
        </div>

    </AuthenticatedLayout>
</template>
