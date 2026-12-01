<script setup>
import { Link } from '@inertiajs/vue3';
import ApplicationLogo from '@/Components/ApplicationLogo.vue';
import MenuIcon from '@/Components/MenuIcon.vue';
import useMenuItems from '@/Composables/useMenuItems';

defineProps({
    open: {
        type: Boolean,
        default: false,
    },
});

defineEmits(['close']);

const menuItems = useMenuItems();
</script>

<template>
    <div
        v-if="open"
        class="fixed inset-0 z-40 bg-gray-900/40 backdrop-blur-xs lg:hidden"
        aria-hidden="true"
        @click="$emit('close')"
    />

    <aside
        class="fixed inset-y-0 left-0 z-50 flex w-64 flex-col border-r border-gray-200 bg-white transition-transform duration-200 ease-out lg:z-30 lg:translate-x-0"
        :class="open ? 'translate-x-0' : '-translate-x-full'"
    >
        <!-- Logo -->
        <div class="flex h-16 shrink-0 items-center justify-between border-b border-gray-200 px-5">
            <Link :href="route('dashboard')" class="flex items-center gap-3" @click="$emit('close')">
                <span class="flex h-9 w-9 items-center justify-center rounded-lg bg-gray-900 text-white shadow-xs">
                    <ApplicationLogo class="h-5 w-auto fill-current" />
                </span>
                <div>
                    <span class="block text-base font-bold tracking-tight text-gray-900">AXON</span>
                    <span class="block text-[11px] font-medium text-gray-400">Sales Intelligence</span>
                </div>
            </Link>

            <button
                type="button"
                aria-label="Tutup navigasi"
                class="rounded-md p-1.5 text-gray-400 hover:bg-gray-100 hover:text-gray-600 lg:hidden"
                @click="$emit('close')"
            >
                <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" d="M6 18L18 6M6 6l12 12" />
                </svg>
            </button>
        </div>

        <!-- Navigation -->
        <nav class="flex-1 space-y-1 overflow-y-auto px-3 py-4" aria-label="Menu utama">
            <p class="mb-2 px-3 text-[11px] font-semibold uppercase tracking-wider text-gray-400">
                Analytics &amp; Data
            </p>
            <template v-for="item in menuItems" :key="item.label">
                <Link
                    v-if="item.exists"
                    :href="item.href"
                    :class="[
                        'flex items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium transition-colors',
                        item.active
                            ? 'bg-gray-900 text-white shadow-xs'
                            : 'text-gray-600 hover:bg-gray-100 hover:text-gray-900',
                    ]"
                    @click="$emit('close')"
                >
                    <MenuIcon :name="item.icon" />
                    <span class="truncate">{{ item.label }}</span>
                </Link>

                <span
                    v-else
                    class="flex cursor-not-allowed items-center gap-3 rounded-lg px-3 py-2.5 text-sm font-medium text-gray-400"
                >
                    <MenuIcon :name="item.icon" />
                    <span class="truncate">{{ item.label }}</span>
                </span>
            </template>
        </nav>
    </aside>
</template>
