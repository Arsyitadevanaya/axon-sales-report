<script setup>
import { computed } from 'vue';
import Modal from '@/Components/Modal.vue';

const props = defineProps({
    detail: {
        type: Object,
        default: null,
    },
    state: {
        type: String,
        default: 'loading',
    },
});

defineEmits(['close']);

const formatCurrency = (value) =>
    new Intl.NumberFormat('en-US', {
        style: 'currency',
        currency: 'USD',
        maximumFractionDigits: 0,
    }).format(Number(value) || 0);

const formatNumber = (value) => new Intl.NumberFormat('en-US').format(Number(value) || 0);

const formatDate = (value) =>
    value
        ? new Intl.DateTimeFormat('en-US', {
              day: '2-digit',
              month: 'short',
              year: 'numeric',
          }).format(new Date(`${value}T00:00:00`))
        : '—';

const customer = computed(() => props.detail?.customer ?? null);
const stats = computed(() => props.detail?.stats ?? null);
const orders = computed(() => props.detail?.orders ?? []);

const creditLimit = computed(() => Number(stats.value?.credit_limit) || 0);

const creditBarClass = computed(() => {
    const percent = Number(stats.value?.credit_used_percent) || 0;

    if (percent >= 90) return 'bg-red-500';
    if (percent >= 70) return 'bg-amber-500';

    return 'bg-emerald-500';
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

const infoItems = computed(() => {
    const value = customer.value;

    if (!value) {
        return [];
    }

    return [
        { label: 'Kontak', value: `${value.contactFirstName} ${value.contactLastName}`.trim() },
        { label: 'Telepon', value: value.phone },
        { label: 'Alamat', value: value.addressLine1 },
        { label: 'Alamat (lanjutan)', value: value.addressLine2 },
        { label: 'Kota', value: value.city },
        { label: 'Provinsi / State', value: value.state },
        { label: 'Kode pos', value: value.postalCode },
        { label: 'Negara', value: value.country },
        { label: 'Credit limit', value: formatCurrency(value.creditLimit) },
        {
            label: 'Sales rep',
            value: value.salesRep ? `${value.salesRep.name} · ${value.salesRep.jobTitle}` : '—',
        },
        { label: 'Email sales rep', value: value.salesRep?.email },
        { label: 'Kantor', value: value.salesRep?.officeCode },
    ];
});

const statItems = computed(() => {
    const value = stats.value;

    if (!value) {
        return [];
    }

    return [
        { label: 'Total Orders', value: formatNumber(value.total_orders) },
        { label: 'Total Belanja', value: formatCurrency(value.total_spent) },
        { label: 'Rata-rata Order', value: formatCurrency(value.avg_order_value) },
        { label: 'Produk Dibeli', value: formatNumber(value.total_items) },
        { label: 'Order Pertama', value: formatDate(value.first_order_date) },
        { label: 'Order Terakhir', value: formatDate(value.last_order_date) },
    ];
});
</script>

<template>
    <Modal :show="true" max-width="4xl" @close="$emit('close')">
        <div class="flex items-start justify-between gap-4 border-b border-gray-200 p-5">
            <div v-if="customer">
                <h2 class="text-lg font-semibold text-gray-900">
                    {{ customer.customerName }}
                </h2>
                <p class="text-sm text-gray-500">
                    Detail customer #{{ customer.customerNumber }} · {{ customer.city }},
                    {{ customer.country }}
                </p>
            </div>
            <h2 v-else class="text-lg font-semibold text-gray-900">
                Detail Customer
            </h2>

            <button
                type="button"
                aria-label="Tutup detail customer"
                class="rounded-md p-1 text-gray-400 transition-colors hover:bg-gray-100 hover:text-gray-600"
                @click="$emit('close')"
            >
                <svg
                    class="h-5 w-5"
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

        <div class="max-h-[70vh] overflow-y-auto p-5">
            <div
                v-if="state === 'loading'"
                class="flex items-center justify-center gap-3 py-16 text-sm text-gray-500"
            >
                <svg
                    class="h-5 w-5 animate-spin text-gray-400"
                    xmlns="http://www.w3.org/2000/svg"
                    fill="none"
                    viewBox="0 0 24 24"
                >
                    <circle
                        class="opacity-25"
                        cx="12"
                        cy="12"
                        r="10"
                        stroke="currentColor"
                        stroke-width="4"
                    />
                    <path
                        class="opacity-75"
                        fill="currentColor"
                        d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"
                    />
                </svg>
                Memuat detail customer…
            </div>

            <p
                v-else-if="state === 'missing'"
                class="py-16 text-center text-sm text-gray-400"
            >
                Data customer tidak ditemukan.
            </p>

            <div v-else-if="customer && stats" class="space-y-6">
                <dl class="grid grid-cols-1 gap-x-8 gap-y-3 sm:grid-cols-2 lg:grid-cols-3">
                    <div v-for="item in infoItems" :key="item.label">
                        <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">
                            {{ item.label }}
                        </dt>
                        <dd class="text-sm text-gray-900">
                            {{ item.value || '—' }}
                        </dd>
                    </div>
                </dl>

                <div class="rounded-lg bg-gray-50 p-4">
                    <div class="flex items-center justify-between gap-3">
                        <h4 class="text-sm font-semibold text-gray-900">
                            Riwayat Order ({{ orders.length }})
                        </h4>
                        <span
                            v-if="stats.credit_used_percent !== null"
                            class="text-xs text-gray-500"
                        >
                            Credit terpakai {{ formatCurrency(stats.total_spent) }} dari
                            {{ formatCurrency(creditLimit) }}
                        </span>
                    </div>

                    <div
                        v-if="stats.credit_used_percent !== null"
                        class="mt-2 h-2 w-full overflow-hidden rounded-full bg-gray-200"
                        role="presentation"
                    >
                        <div
                            class="h-full rounded-full"
                            :class="creditBarClass"
                            :style="{
                                width: `${Math.min(Number(stats.credit_used_percent), 100)}%`,
                            }"
                        />
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-3 lg:grid-cols-6">
                        <div v-for="item in statItems" :key="item.label">
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">
                                {{ item.label }}
                            </dt>
                            <dd class="text-sm font-semibold text-gray-900">
                                {{ item.value }}
                            </dd>
                        </div>
                    </dl>
                </div>

                <div class="overflow-x-auto">
                    <table class="w-full border-collapse text-sm text-gray-800">
                        <thead>
                            <tr class="border-b border-gray-200 text-left">
                                <th
                                    scope="col"
                                    class="px-3 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500"
                                >
                                    Order
                                </th>
                                <th
                                    scope="col"
                                    class="px-3 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500"
                                >
                                    Tanggal
                                </th>
                                <th
                                    scope="col"
                                    class="px-3 py-2 text-xs font-semibold uppercase tracking-wide text-gray-500"
                                >
                                    Status
                                </th>
                                <th
                                    scope="col"
                                    class="px-3 py-2 text-right text-xs font-semibold uppercase tracking-wide text-gray-500"
                                >
                                    Item
                                </th>
                                <th
                                    scope="col"
                                    class="px-3 py-2 text-right text-xs font-semibold uppercase tracking-wide text-gray-500"
                                >
                                    Qty
                                </th>
                                <th
                                    scope="col"
                                    class="px-3 py-2 text-right text-xs font-semibold uppercase tracking-wide text-gray-500"
                                >
                                    Total
                                </th>
                            </tr>
                        </thead>
                        <tbody>
                            <tr
                                v-for="order in orders"
                                :key="order.orderNumber"
                                class="border-b border-gray-100 last:border-0"
                            >
                                <td class="px-3 py-2 font-medium text-gray-900">
                                    #{{ order.orderNumber }}
                                </td>
                                <td class="px-3 py-2 text-gray-600">
                                    {{ formatDate(order.orderDate) }}
                                </td>
                                <td class="px-3 py-2">
                                    <span
                                        class="inline-flex rounded-full px-2 py-0.5 text-xs font-medium ring-1 ring-inset"
                                        :class="statusClass(order.status)"
                                    >
                                        {{ order.status }}
                                    </span>
                                </td>
                                <td class="px-3 py-2 text-right">
                                    {{ formatNumber(order.item_count) }}
                                </td>
                                <td class="px-3 py-2 text-right">
                                    {{ formatNumber(order.total_quantity) }}
                                </td>
                                <td class="px-3 py-2 text-right font-medium text-gray-900">
                                    {{ formatCurrency(order.order_total) }}
                                </td>
                            </tr>
                            <tr v-if="!orders.length">
                                <td colspan="6" class="px-3 py-8 text-center text-sm text-gray-400">
                                    Customer ini belum pernah membuat order.
                                </td>
                            </tr>
                        </tbody>
                    </table>
                </div>
            </div>
        </div>

        <div class="flex justify-end border-t border-gray-200 px-5 py-4">
            <button
                type="button"
                class="rounded-md bg-gray-900 px-4 py-2 text-sm font-medium text-white transition-colors hover:bg-gray-700"
                @click="$emit('close')"
            >
                Tutup
            </button>
        </div>
    </Modal>
</template>