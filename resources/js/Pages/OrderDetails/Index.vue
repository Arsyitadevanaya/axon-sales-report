<script setup>
import AuthenticatedLayout from '@/Layouts/AuthenticatedLayout.vue';
import { Head } from '@inertiajs/vue3';
import { computed, ref } from 'vue';

const props = defineProps({
    orders: {
        type: Array,
        required: true,
    },
});

const selectedOrder = ref(null);
const searchQuery = ref('');

const filteredOrders = computed(() => {
    const query = searchQuery.value.trim();

    if (!query) {
        return props.orders;
    }

    return props.orders.filter((order) =>
        String(order.order_number).includes(query)
    );
});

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
                        <table class="w-full text-left text-sm">
                            <thead class="border-b bg-gray-50">
                                <tr>
                                    <th class="px-5 py-4 font-semibold text-gray-700">
                                        Order Number
                                    </th>
                                    <th class="px-5 py-4 font-semibold text-gray-700">
                                        Customer
                                    </th>
                                    <th class="px-5 py-4 font-semibold text-gray-700">
                                        Order Date
                                    </th>
                                    <th class="px-5 py-4 font-semibold text-gray-700">
                                        Status
                                    </th>
                                    <th class="px-5 py-4 text-center font-semibold text-gray-700">
                                        Action
                                    </th>
                                </tr>
                            </thead>

                            <tbody>
                                <tr v-for="order in filteredOrders" :key="order.order_number"
                                    class="border-b last:border-b-0 hover:bg-gray-50">
                                    <td class="px-5 py-4 font-medium text-gray-900">
                                        #{{ order.order_number }}
                                    </td>

                                    <td class="px-5 py-4 text-gray-700">
                                        {{ order.customer_name }}
                                    </td>

                                    <td class="px-5 py-4 text-gray-600">
                                        {{ order.order_date }}
                                    </td>

                                    <td class="px-5 py-4">
                                        <span
                                            class="inline-flex rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-700">
                                            {{ order.status }}
                                        </span>
                                    </td>

                                    <td class="px-5 py-4 text-center">
                                        <button type="button" @click="showDetails(order)"
                                            class="rounded-lg bg-gray-900 px-3 py-2 text-xs font-medium text-white transition hover:bg-gray-700">
                                            View Details
                                        </button>
                                    </td>
                                </tr>

                                <tr v-if="filteredOrders.length === 0">
                                    <td colspan="5" class="px-5 py-8 text-center text-gray-500">
                                        Order tidak ditemukan.
                                    </td>
                                </tr>
                            </tbody>
                        </table>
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

                            <div class="overflow-x-auto rounded-lg border">
                                <table class="w-full text-left text-sm">
                                    <thead class="bg-gray-50">
                                        <tr>
                                            <th class="px-4 py-3 font-semibold text-gray-700">
                                                Product
                                            </th>
                                            <th class="px-4 py-3 font-semibold text-gray-700">
                                                Quantity
                                            </th>
                                            <th class="px-4 py-3 font-semibold text-gray-700">
                                                Price
                                            </th>
                                            <th class="px-4 py-3 font-semibold text-gray-700">
                                                Subtotal
                                            </th>
                                        </tr>
                                    </thead>

                                    <tbody>
                                        <tr v-for="item in selectedOrder.items" :key="item.product_name"
                                            class="border-t">
                                            <td class="px-4 py-3 font-medium text-gray-900">
                                                {{ item.product_name }}
                                            </td>

                                            <td class="px-4 py-3 text-gray-600">
                                                {{ item.quantity }}
                                            </td>

                                            <td class="px-4 py-3 text-gray-600">
                                                ${{ formatCurrency(item.price) }}
                                            </td>

                                            <td class="px-4 py-3 font-medium text-gray-900">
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
