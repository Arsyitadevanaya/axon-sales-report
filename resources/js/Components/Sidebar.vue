<script setup>
import { Link } from '@inertiajs/vue3';
</script>

<template>
    <aside class="fixed inset-y-0 left-0 z-40 w-64 border-r border-gray-200 bg-white">
        <!-- Logo -->
        <div class="flex h-16 items-center border-b border-gray-200 px-6">
            <Link :href="route('dashboard')" class="text-xl font-bold text-gray-800">
                AXON
            </Link>
        </div>

        <!-- Navigation -->
        <nav class="space-y-1 px-4 py-6">
            <Link :href="route('dashboard')"
                class="flex items-center rounded-lg px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-100">
                Overview
            </Link>

            <a href="#"
                class="flex items-center rounded-lg px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-100">
                Product
            </a>

            <a href="#"
                class="flex items-center rounded-lg px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-100">
                Product Line
            </a>

            <a href="#"
                class="flex items-center rounded-lg px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-100">
                Customer
            </a>

            <a href="#"
                class="flex items-center rounded-lg px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-100">
                Order Trends
            </a>

            <a href="#"
                class="flex items-center rounded-lg px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-100">
                Payment
            </a>

            <a href="#"
                class="flex items-center rounded-lg px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-100">
                Sales Rep
            </a>

            <a href="#"
                class="flex items-center rounded-lg px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-100">
                Vendor
            </a>

            <a href="#"
                class="flex items-center rounded-lg px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-100">
                Order Fulfillment
            </a>

            <a href="#"
                class="flex items-center rounded-lg px-4 py-3 text-sm font-medium text-gray-700 hover:bg-gray-100">
                Inventory / Unsold
            </a>
        </nav>
    </aside>
</template>
