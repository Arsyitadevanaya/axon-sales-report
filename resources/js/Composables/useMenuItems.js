import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const menuItems = [
    { label: 'Overview', route: 'dashboard', icon: 'dashboard' },
    { label: 'Product', route: 'product.index', icon: 'box' },
    { label: 'Product Line', route: 'product-line.index', icon: 'layers' },
    { label: 'Customer', route: 'customer', icon: 'users' },
    { label: 'Order Trends', route: 'order-trends', icon: 'trending' },
    { label: 'Payment', route: 'payment.index', icon: 'wallet' },
    { label: 'Sales Rep', route: 'sales-rep.index', icon: 'badge' },
    { label: 'Vendor', route: 'vendor.index', icon: 'building' },
    { label: 'Order Fulfillment', route: 'order-fulfillment.index', icon: 'truck' },
    { label: 'Order Details', route: 'order-details.index', icon: 'box' },
    { label: 'Inventory / Unsold', route: 'inventory.index', icon: 'archive' },
];

export default function useMenuItems() {
    const page = usePage();

    return computed(() => {
        const role = page.props.auth?.user?.role ?? null;

        return menuItems
            .filter((item) => !item.roles || item.roles.includes(role))
            .map((item) => {
                const exists = route().has(item.route);

                return {
                    ...item,
                    exists,
                    href: exists ? route(item.route) : null,
                    active: route().current(item.route),
                };
            });
    });
}
