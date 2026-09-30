<script setup>
import { Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import MenuIcon from '@/Components/MenuIcon.vue';
import useMenuItems from '@/Composables/useMenuItems';

const menuItems = useMenuItems();
</script>

<template>
    <aside class="fixed inset-y-0 left-0 z-40 w-64 border-r border-gray-200 bg-white">
        <!-- Logo -->
        <div class="flex h-16 items-center gap-3 border-b border-gray-200 px-6">
            <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-gray-900 text-white">
                <ApplicationLogo class="h-5 w-auto fill-current" />
            </span>
            <Link :href="route('dashboard')" class="text-xl font-bold text-gray-800">
                AXON
            </Link>
        </div>

        <!-- Navigation -->
        <nav class="space-y-1 px-4 py-6">
            <template v-for="item in menuItems" :key="item.label">
                <Link
                    v-if="item.exists"
                    :href="item.href"
                    :class="[
                        'flex items-center gap-3 rounded-lg px-4 py-3 text-sm font-medium',
                        item.active
                            ? 'bg-gray-900 text-white'
                            : 'text-gray-700 hover:bg-gray-100',
                    ]"
                >
                    <MenuIcon :name="item.icon" />
                    {{ item.label }}
                </Link>

                <span
                    v-else
                    :class="[
                        'flex cursor-pointer items-center gap-3 rounded-lg px-4 py-3 text-sm font-medium',
                        item.active
                            ? 'bg-gray-900 text-white'
                            : 'text-gray-700 hover:bg-gray-100',
                    ]"
                >
                    <MenuIcon :name="item.icon" />
                    {{ item.label }}
                </span>
            </template>
        </nav>
    </aside>
</template>
