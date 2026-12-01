<script setup>
import { computed, ref } from 'vue';
import { usePage } from '@inertiajs/vue3';
import Sidebar from '@/Components/Sidebar.vue';
import Dropdown from '@/Components/Dropdown.vue';
import DropdownLink from '@/Components/DropdownLink.vue';
import useMenuItems from '@/Composables/useMenuItems';

const sidebarOpen = ref(false);
const page = usePage();
const menuItems = useMenuItems();

const currentMeta = computed(() => {
    const activeItem = menuItems.value.find((item) => item.active);

    if (activeItem) {
        return { title: activeItem.label, subtitle: activeItem.subtitle };
    }

    const name = route().current();

    if (name === 'profile.edit') {
        return { title: 'Profile', subtitle: 'Pengaturan informasi akun dan keamanan kata sandi' };
    }

    return {
        title: (name || 'Dashboard')
            .replace(/\.index$/, '')
            .split('.')
            .pop()
            .replace(/[-_]/g, ' ')
            .replace(/\b\w/g, (char) => char.toUpperCase()),
        subtitle: null,
    };
});

const userInitials = computed(() => {
    const name = page.props.auth?.user?.name ?? '';

    return (
        name
            .split(/\s+/)
            .filter(Boolean)
            .slice(0, 2)
            .map((part) => part[0]?.toUpperCase())
            .join('') || 'U'
    );
});
</script>

<template>
    <div class="min-h-screen bg-gray-50 text-gray-900">
        <Sidebar :open="sidebarOpen" @close="sidebarOpen = false" />

        <div class="lg:pl-64">
            <header class="sticky top-0 z-30 border-b border-gray-200 bg-white/95 backdrop-blur-xs">
                <div class="mx-auto flex h-16 max-w-7xl items-center justify-between gap-4 px-4 sm:px-6 lg:px-8">
                    <div class="flex min-w-0 items-center gap-3">
                        <button
                            type="button"
                            aria-label="Buka menu navigasi"
                            class="-ml-1.5 inline-flex items-center justify-center rounded-lg p-2 text-gray-500 transition-colors hover:bg-gray-100 hover:text-gray-800 lg:hidden"
                            @click="sidebarOpen = true"
                        >
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke-width="1.75" stroke="currentColor">
                                <path stroke-linecap="round" stroke-linejoin="round" d="M3.75 6.75h16.5M3.75 12h16.5m-16.5 5.25h16.5" />
                            </svg>
                        </button>

                        <div class="min-w-0">
                            <h1 class="truncate text-base font-semibold text-gray-900 sm:text-lg">
                                {{ currentMeta.title }}
                            </h1>
                            <p v-if="currentMeta.subtitle" class="hidden truncate text-xs text-gray-500 sm:block">
                                {{ currentMeta.subtitle }}
                            </p>
                        </div>
                    </div>

                    <div class="flex shrink-0 items-center">
                        <Dropdown align="right" width="48">
                            <template #trigger>
                                <button
                                    type="button"
                                    class="inline-flex items-center gap-2.5 rounded-lg border border-gray-200 bg-white px-2.5 py-1.5 text-sm font-medium text-gray-700 transition-colors hover:bg-gray-50 focus:outline-none"
                                >
                                    <span class="flex h-7 w-7 items-center justify-center rounded-full bg-gray-900 text-xs font-semibold text-white">
                                        {{ userInitials }}
                                    </span>
                                    <span class="hidden max-w-36 truncate sm:inline">
                                        {{ $page.props.auth.user.name }}
                                    </span>
                                    <span
                                        v-if="$page.props.auth.user.role"
                                        class="hidden rounded-md bg-gray-100 px-1.5 py-0.5 text-[11px] font-medium capitalize text-gray-600 md:inline"
                                    >
                                        {{ $page.props.auth.user.role }}
                                    </span>
                                    <svg class="h-4 w-4 text-gray-400" xmlns="http://www.w3.org/2000/svg" viewBox="0 0 20 20" fill="currentColor">
                                        <path
                                            fill-rule="evenodd"
                                            d="M5.293 7.293a1 1 0 011.414 0L10 10.586l3.293-3.293a1 1 0 111.414 1.414l-4 4a1 1 0 01-1.414 0l-4-4a1 1 0 010-1.414z"
                                            clip-rule="evenodd"
                                        />
                                    </svg>
                                </button>
                            </template>

                            <template #content>
                                <div class="border-b border-gray-100 px-4 py-2.5 sm:hidden">
                                    <p class="truncate text-sm font-medium text-gray-900">{{ $page.props.auth.user.name }}</p>
                                    <p class="truncate text-xs text-gray-500">{{ $page.props.auth.user.email }}</p>
                                </div>
                                <DropdownLink :href="route('profile.edit')">
                                    Profile
                                </DropdownLink>
                                <DropdownLink :href="route('logout')" method="post" as="button">
                                    Log Out
                                </DropdownLink>
                            </template>
                        </Dropdown>
                    </div>
                </div>
            </header>

            <main>
                <slot />
            </main>
        </div>
    </div>
</template>
