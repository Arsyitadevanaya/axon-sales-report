<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    appName: { type: String, default: 'Axon Sales Dashboard' },
});
</script>

<template>
    <Head :title="appName" />

    <div class="flex min-h-screen flex-col items-center justify-center bg-gray-50 px-6 py-12">
        <div class="w-full max-w-lg rounded-2xl border border-gray-200 bg-white p-8 text-center shadow-sm sm:p-10">
            <div class="mx-auto flex h-12 w-12 items-center justify-center rounded-xl bg-gray-900 text-white shadow-xs">
                <ApplicationLogo class="h-6 w-auto fill-current" />
            </div>

            <span class="mt-5 inline-flex items-center rounded-full bg-gray-100 px-3 py-1 text-xs font-medium text-gray-600">
                Analytics &amp; Reporting Suite
            </span>

            <h1 class="mt-3 text-2xl font-bold tracking-tight text-gray-900 sm:text-3xl">
                {{ appName }}
            </h1>

            <p class="mt-2 text-sm leading-relaxed text-gray-500">
                Platform pemantauan performa penjualan, tren pesanan, distribusi pelanggan, dan inventaris Axon dalam satu dashboard terpadu.
            </p>

            <div class="mt-7 flex items-center justify-center gap-3">
                <Link
                    v-if="$page.props.auth?.user"
                    :href="route('dashboard')"
                    class="inline-flex items-center justify-center rounded-lg bg-gray-900 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-gray-800"
                >
                    Buka Dashboard
                </Link>
                <Link
                    v-else
                    :href="route('login')"
                    class="inline-flex items-center justify-center rounded-lg bg-gray-900 px-5 py-2.5 text-sm font-semibold text-white transition-colors hover:bg-gray-800"
                >
                    Masuk ke Akun
                </Link>
            </div>
        </div>
    </div>
</template>
