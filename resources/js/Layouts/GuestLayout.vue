<script setup>
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <div class="flex min-h-screen flex-col items-center justify-center bg-gray-50 px-4 py-10">
        <Link href="/" class="flex items-center gap-3">
            <span class="flex h-10 w-10 items-center justify-center rounded-xl bg-gray-900 text-white shadow-xs">
                <ApplicationLogo class="h-5 w-auto fill-current" />
            </span>
            <div class="text-left">
                <span class="block text-lg font-bold tracking-tight text-gray-900">AXON</span>
                <span class="block text-xs font-medium text-gray-500">Sales Intelligence</span>
            </div>
        </Link>

        <div class="mt-6 w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 shadow-sm sm:p-8">
            <slot />
        </div>
    </div>
</template>
