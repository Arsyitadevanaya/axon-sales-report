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

const rep = computed(() => props.detail?.rep ?? null);
const stats = computed(() => props.detail?.stats ?? null);
const customers = computed(() => props.detail?.customers ?? []);
const topProducts = computed(() => props.detail?.top_products ?? []);

const creditBarClass = computed(() => {
    const percent = Number(stats.value?.credit_used_percent) || 0;

    if (percent >= 90) return 'bg-red-500';
    if (percent >= 70) return 'bg-amber-500';

    return 'bg-emerald-500';
});

const initials = computed(() => {
    if (!rep.value) {
        return '?';
    }

    return `${rep.value.firstName?.[0] ?? ''}${rep.value.lastName?.[0] ?? ''}`.toUpperCase();
});

const infoItems = computed(() => {
    const value = rep.value;

    if (!value) {
        return [];
    }

    return [
        { label: 'Jabatan', value: value.jobTitle },
        { label: 'Email', value: value.email },
        { label: 'Ekstensi', value: value.extension },
        { label: 'Kantor', value: value.officeCode },
        { label: 'Kota kantor', value: value.office?.city },
        { label: 'Negara kantor', value: value.office?.country },
        { label: 'Territory', value: value.office?.territory },
        { label: 'Telepon kantor', value: value.office?.phone },
        {
            label: 'Atasan',
            value: value.manager ? `${value.manager.name} — ${value.manager.jobTitle}` : '—',
        },
        { label: 'Email atasan', value: value.manager?.email },
    ];
});

const statItems = computed(() => {
    const value = stats.value;

    if (!value) {
        return [];
    }

    return [
        { label: 'Customer', value: formatNumber(value.total_customers) },
        { label: 'Orders', value: formatNumber(value.total_orders) },
        { label: 'Total Revenue', value: formatCurrency(value.total_revenue) },
        { label: 'Rata-rata Order', value: formatCurrency(value.avg_order_value) },
        { label: 'Rata-rata / Customer', value: formatCurrency(value.avg_revenue_per_customer) },
        { label: 'Unit Terjual', value: formatNumber(value.total_quantity) },
        { label: 'Order Pertama', value: formatDate(value.first_order_date) },
        { label: 'Order Terakhir', value: formatDate(value.last_order_date) },
    ];
});

const maxCustomerSpend = computed(() =>
    customers.value.reduce((max, customer) => Math.max(max, Number(customer.total_spent) || 0), 0),
);
</script>

<template>
    <Modal :show="true" max-width="4xl" @close="$emit('close')">
        <div class="flex items-start justify-between gap-4 border-b border-gray-200 p-5">
            <div class="flex items-center gap-3">
                <span
                    class="flex h-11 w-11 shrink-0 items-center justify-center rounded-full bg-gray-900 text-sm font-semibold text-white"
                >
                    {{ initials }}
                </span>

                <div v-if="rep">
                    <h2 class="text-lg font-semibold text-gray-900">
                        {{ rep.name }}
                    </h2>
                    <p class="text-sm text-gray-500">
                        Sales Rep #{{ rep.employeeNumber }} — {{ rep.jobTitle }},
                        {{ rep.office?.city ?? rep.officeCode }}
                    </p>
                </div>
                <h2 v-else class="text-lg font-semibold text-gray-900">
                    Detail Sales Rep
                </h2>
            </div>

            <button
                type="button"
                aria-label="Tutup detail sales rep"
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
                Memuat detail sales rep…
            </div>

            <p
                v-else-if="state === 'missing'"
                class="py-16 text-center text-sm text-gray-400"
            >
                Data sales rep tidak ditemukan.
            </p>

            <div v-else-if="rep && stats" class="space-y-6">
                <dl class="grid grid-cols-1 gap-x-8 gap-y-3 sm:grid-cols-2 lg:grid-cols-5">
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
                    <div class="flex flex-wrap items-center justify-between gap-3">
                        <h4 class="text-sm font-semibold text-gray-900">
                            Performa
                        </h4>
                        <span
                            v-if="stats.credit_used_percent !== null"
                            class="text-xs text-gray-500"
                        >
                            Total credit limit {{ formatCurrency(stats.total_credit_limit) }}
                        </span>
                    </div>

                    <dl class="mt-4 grid grid-cols-2 gap-3 sm:grid-cols-4">
                        <div v-for="item in statItems" :key="item.label">
                            <dt class="text-xs font-medium uppercase tracking-wide text-gray-500">
                                {{ item.label }}
                            </dt>
                            <dd class="text-sm font-semibold text-gray-900">
                                {{ item.value }}
                            </dd>
                        </div>
                    </dl>

                    <div
                        v-if="stats.credit_used_percent !== null"
                        class="mt-4 h-2 w-full overflow-hidden rounded-full bg-gray-200"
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
                </div>

                <div class="grid grid-cols-1 gap-6 lg:grid-cols-2">
                    <!-- Customer list -->
                    <div>
                        <h4 class="text-sm font-semibold text-gray-900">
                            Customer ({{ customers.length }})
                        </h4>

                        <p
                            v-if="customers.length === 0"
                            class="mt-2 rounded-lg border border-dashed border-gray-200 p-4 text-center text-sm text-gray-400"
                        >
                            Sales rep ini belum punya customer.
                        </p>

                        <ul v-else class="mt-2 divide-y divide-gray-100 rounded-lg border border-gray-200">
                            <li
                                v-for="customer in customers"
                                :key="customer.customerNumber"
                                class="px-3 py-2.5"
                            >
                                <div class="flex items-baseline justify-between gap-3">
                                    <p class="truncate text-sm font-medium text-gray-900">
                                        {{ customer.customerName }}
                                    </p>
                                    <p class="shrink-0 text-sm font-semibold text-gray-900">
                                        {{ formatCurrency(customer.total_spent) }}
                                    </p>
                                </div>
                                <div class="mt-1 flex items-center justify-between gap-3">
                                    <p class="truncate text-xs text-gray-500">
                                        {{ customer.city }}, {{ customer.country }}
                                    </p>
                                    <p class="shrink-0 text-xs text-gray-500">
                                        {{ customer.orders_count }} orders
                                    </p>
                                </div>
                                <div
                                    class="mt-1.5 h-1 w-full overflow-hidden rounded-full bg-gray-100"
                                    role="presentation"
                                >
                                    <div
                                        class="h-full rounded-full bg-gray-900"
                                        :style="{
                                            width: `${maxCustomerSpend > 0 ? ((Number(customer.total_spent) / maxCustomerSpend) * 100).toFixed(1) : 0}%`,
                                        }"
                                    />
                                </div>
                            </li>
                        </ul>
                    </div>

                    <!-- Top products -->
                    <div>
                        <h4 class="text-sm font-semibold text-gray-900">
                            Top Produk
                        </h4>

                        <p
                            v-if="topProducts.length === 0"
                            class="mt-2 rounded-lg border border-dashed border-gray-200 p-4 text-center text-sm text-gray-400"
                        >
                            Belum ada produk terjual.
                        </p>

                        <ul v-else class="mt-2 divide-y divide-gray-100 rounded-lg border border-gray-200">
                            <li
                                v-for="product in topProducts"
                                :key="product.productCode"
                                class="flex items-center justify-between gap-3 px-3 py-2.5"
                            >
                                <div class="min-w-0">
                                    <p class="truncate text-sm font-medium text-gray-900">
                                        {{ product.productName }}
                                    </p>
                                    <p class="text-xs text-gray-500">
                                        {{ product.productLine }} —
                                        {{ formatNumber(product.total_quantity) }} unit
                                    </p>
                                </div>
                                <p class="shrink-0 text-sm font-semibold text-gray-900">
                                    {{ formatCurrency(product.total_revenue) }}
                                </p>
                            </li>
                        </ul>
                    </div>
                </div>
            </div>
        </div>
    </Modal>
</template>