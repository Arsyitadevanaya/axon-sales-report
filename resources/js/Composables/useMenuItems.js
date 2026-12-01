import { computed } from 'vue';
import { usePage } from '@inertiajs/vue3';

const menuItems = [
    { label: 'Overview', subtitle: 'Ringkasan performa penjualan Axon', route: 'dashboard', icon: 'dashboard' },
    { label: 'Products', subtitle: 'Katalog produk, harga, dan performa unit terjual', route: 'product', icon: 'box' },
    { label: 'Product Lines', subtitle: 'Kelompok lini produk dan distribusi stok', route: 'product-line', icon: 'layers' },
    { label: 'Customers', subtitle: 'Sebaran pelanggan, segmen kredit, dan riwayat belanja', route: 'customer', icon: 'users' },
    { label: 'Order Trends', subtitle: 'Tren volume pesanan dan distribusi status bulanan', route: 'order-trends', icon: 'trending' },
    { label: 'Payments', subtitle: 'Ringkasan arus penerimaan dan frekuensi pembayaran', route: 'payment.index', icon: 'wallet' },
    { label: 'Sales Rep', subtitle: 'Performa tim sales, cakupan kantor, dan kontribusi wilayah', route: 'sales-rep.index', icon: 'badge' },
    { label: 'Vendors', subtitle: 'Kontribusi pemasok terhadap katalog dan pendapatan', route: 'vendor', icon: 'building' },
    { label: 'Order Fulfillment', subtitle: 'Pemantauan pengiriman dan penyelesaian pesanan', route: 'fulfillment.index', icon: 'truck' },
    { label: 'Order Details', subtitle: 'Daftar rincian transaksi dan item per nomor pesanan', route: 'order-details.index', icon: 'document' },
    { label: 'Inventory', subtitle: 'Pemantauan ketersediaan stok dan peringatan restock', route: 'inventory', icon: 'archive' },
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
