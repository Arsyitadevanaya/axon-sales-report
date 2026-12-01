import PrimeVue from 'primevue/config';
import ToastService from 'primevue/toastservice';
import ConfirmationService from 'primevue/confirmationservice';

const pt = {
    datatable: {
        root: { class: 'w-full' },
        tableContainer: { class: 'w-full overflow-x-auto' },
        table: { class: 'w-full border-collapse text-left text-sm text-gray-700' },
        thead: { class: 'bg-gray-50/90' },
        headerRow: { class: 'border-b border-gray-200' },
        tbody: { class: 'divide-y divide-gray-100 bg-white' },
        bodyRow: { class: 'transition-colors hover:bg-gray-50/80' },
        emptyMessageCell: { class: 'px-5 py-10 text-center text-sm text-gray-400' },
        pcPaginator: { root: { class: 'hidden' } },
    },
    column: {
        headerCell: ({ context, props }) => ({
            class: [
                'whitespace-nowrap px-5 py-3.5 text-xs font-semibold uppercase tracking-wider select-none',
                context?.sorted ? 'text-gray-900' : 'text-gray-500',
                props?.sortable ? 'cursor-pointer transition-colors hover:bg-gray-100/70 hover:text-gray-800' : '',
            ],
        }),
        columnHeaderContent: { class: 'inline-flex items-center gap-1.5' },
        sort: { class: 'inline-flex items-center text-gray-400' },
        sorticon: ({ context }) => ({
            class: ['h-3.5 w-3.5 shrink-0', context?.sorted ? 'text-gray-900' : 'text-gray-400'],
        }),
        bodyCell: { class: 'px-5 py-3.5 align-middle text-sm text-gray-700' },
    },
};

export default {
    install(app) {
        app.use(PrimeVue, {
            unstyled: true,
            pt,
        });
        app.use(ToastService);
        app.use(ConfirmationService);
    },
};
