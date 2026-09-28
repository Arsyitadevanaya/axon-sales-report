<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Head, Link } from '@inertiajs/vue3';

defineProps({
    appName: { type: String, default: 'Axon Sales Dashboard' },
});
</script>

<template>
    <Head :title="appName" />

    <div
        class="flex min-h-screen flex-col items-center justify-center bg-gray-100 px-6"
    >
        <div class="w-full max-w-2xl">
            <div
                class="flex flex-col items-center gap-4 text-center"
            >
                <ApplicationLogo class="h-16 w-16 fill-current text-gray-400" />
                <h1 class="text-3xl font-bold text-gray-900">
                    {{ appName }}
                </h1>
                <p class="text-sm text-gray-600">
                    Sales intelligence from the classicmodels dataset
                </p>
            </div>

            <div
                class="mt-8 flex flex-wrap items-center justify-center gap-3"
            >
                <Link
                    :href="route('login')"
                    class="rounded-md bg-gray-800 px-4 py-2 text-sm font-semibold text-white hover:bg-gray-700"
                >
                    Log in
                </Link>
            </div>

            <p
                class="mt-10 text-center text-xs text-gray-400"
            >
                Pendaftaran tertutup. Akun dibuat oleh administrator.
            </p>
        </div>
    </div>
</template>
