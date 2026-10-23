<script setup>
import { computed } from 'vue';
import Chart from 'primevue/chart';

const props = defineProps({
    title: {
        type: String,
        required: true,
    },
    subtitle: {
        type: String,
        default: null,
    },
    type: {
        type: String,
        default: 'bar',
    },
    data: {
        type: Object,
        required: true,
    },
    options: {
        type: Object,
        default: () => ({}),
    },
    legend: {
        type: Boolean,
        default: null,
    },
    height: {
        type: String,
        default: 'h-72',
    },
    emptyLabel: {
        type: String,
        default: 'Belum ada data pada filter ini',
    },
});

const chartPt = {
    root: { class: 'h-full w-full' },
};

const cartesianTypes = ['bar', 'line'];
const circularTypes = ['pie', 'doughnut'];

const valueAxis = {
    beginAtZero: true,
    border: { display: false },
    grid: { color: '#f3f4f6' },
    ticks: { color: '#6b7280', font: { size: 11 }, padding: 6 },
};

const categoryAxis = {
    border: { display: false },
    grid: { display: false },
    ticks: { color: '#6b7280', font: { size: 11 }, padding: 6, maxRotation: 0, autoSkipPadding: 12 },
};

const isCartesian = computed(() => cartesianTypes.includes(props.type));
const isCircular = computed(() => circularTypes.includes(props.type));

const defaultScales = computed(() =>
    props.options?.indexAxis === 'y'
        ? { x: valueAxis, y: categoryAxis }
        : { x: categoryAxis, y: valueAxis },
);

const datasetCount = computed(() => props.data?.datasets?.length ?? 0);

const hasValues = computed(() =>
    props.data?.datasets?.some((dataset) =>
        (dataset.data ?? []).some((value) => Number(value) > 0),
    ) ?? false,
);

const showLegend = computed(
    () => props.legend ?? (isCircular.value || datasetCount.value > 1),
);

const mergedScales = computed(() => {
    const scales = props.options?.scales ?? {};
    const merged = {};

    for (const [key, value] of Object.entries({ ...defaultScales.value, ...scales })) {
        merged[key] = { ...(defaultScales.value[key] ?? {}), ...(value ?? {}) };
    }

    return merged;
});

const mergedOptions = computed(() => {
    const plugins = props.options?.plugins ?? {};

    const legend = {
        display: showLegend.value,
        position: 'bottom',
        labels: {
            color: '#4b5563',
            boxWidth: 8,
            boxHeight: 8,
            usePointStyle: true,
            pointStyle: 'circle',
            padding: 12,
            font: { size: 11 },
        },
        ...(plugins.legend ?? {}),
    };

    const tooltip = {
        backgroundColor: '#111827',
        padding: 10,
        cornerRadius: 6,
        titleFont: { size: 12 },
        bodyFont: { size: 12 },
        ...(plugins.tooltip ?? {}),
    };

    return {
        responsive: true,
        maintainAspectRatio: false,
        ...props.options,
        plugins: {
            ...plugins,
            legend,
            tooltip,
        },
        ...(isCartesian.value
            ? {
                  interaction: {
                      mode: 'index',
                      intersect: false,
                      ...(props.options?.interaction ?? {}),
                  },
                  scales: mergedScales.value,
              }
            : {}),
    };
});
</script>

<template>
    <div class="rounded-xl border border-gray-200 bg-white p-5 shadow-sm">
        <div class="mb-4">
            <h3 class="text-sm font-semibold text-gray-900">
                {{ title }}
            </h3>
            <p v-if="subtitle" class="mt-0.5 text-xs text-gray-500">
                {{ subtitle }}
            </p>
        </div>

        <div
            v-if="!hasValues"
            class="flex items-center justify-center text-sm text-gray-400"
            :class="height"
        >
            {{ emptyLabel }}
        </div>

        <div v-else :class="height">
            <Chart
                :type="type"
                :data="data"
                :options="mergedOptions"
                :pt="chartPt"
            />
        </div>
    </div>
</template>
