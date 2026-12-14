<?php

namespace App\Support;

/**
 * Katalog menu dashboard yang dapat diatur hak aksesnya oleh Owner untuk setiap Role.
 */
class MenuCatalog
{
    /**
     * Daftar menu terkelompok sesuai struktur Sidebar SewaHunian.
     */
    public static function groups(): array
    {
        return [
            'Menu Utama' => [
                'dashboard' => [
                    'label' => 'Dashboard Utama',
                    'routes' => ['dashboard.index', 'dashboard.calendar-data'],
                ],
                'subscription' => [
                    'label' => 'Langganan SaaS',
                    'routes' => ['dashboard.subscription.*'],
                ],
            ],
            'Master Data' => [
                'properties' => [
                    'label' => 'Master Properti',
                    'routes' => ['dashboard.properties.*'],
                ],
                'buildings' => [
                    'label' => 'Master Gedung',
                    'routes' => ['dashboard.buildings.*'],
                ],
                'room_types' => [
                    'label' => 'Master Tipe Kamar',
                    'routes' => ['dashboard.room-types.*'],
                ],
                'rooms' => [
                    'label' => 'Master Kamar',
                    'routes' => ['dashboard.rooms.*'],
                ],
                'assets' => [
                    'label' => 'Master Aset & Inventaris',
                    'routes' => ['dashboard.assets.*'],
                ],
                'utility_meters' => [
                    'label' => 'Master Meter Listrik/Air',
                    'routes' => ['dashboard.utilities.meters.*'],
                ],
                'utility_tariffs' => [
                    'label' => 'Pengaturan Tarif Utilitas',
                    'routes' => ['dashboard.utilities.tariffs.*'],
                ],
                'expense_categories' => [
                    'label' => 'Kategori Pengeluaran',
                    'routes' => ['dashboard.expenses.categories', 'dashboard.expenses.categories.*'],
                ],
            ],
            'Operasional Sewa' => [
                'bookings' => [
                    'label' => 'Pemesanan (Booking)',
                    'routes' => ['dashboard.bookings.*'],
                ],
                'invoices' => [
                    'label' => 'Tagihan (Invoice)',
                    'routes' => ['dashboard.invoices.*'],
                ],
                'pelunasan' => [
                    'label' => 'Pelunasan DP',
                    'routes' => ['dashboard.pelunasan.*'],
                ],
                'payments' => [
                    'label' => 'Verifikasi Pembayaran',
                    'routes' => ['dashboard.payments.*'],
                ],
                'deposits' => [
                    'label' => 'Uang Jaminan (Deposit)',
                    'routes' => ['dashboard.deposits.index', 'dashboard.deposits.show', 'dashboard.deposits.adjustment'],
                ],
                'settlements' => [
                    'label' => 'Penyelesaian Check-Out',
                    'routes' => ['dashboard.deposits.settlements.*', 'dashboard.settlements.*'],
                ],
                'announcements' => [
                    'label' => 'Papan Pengumuman',
                    'routes' => ['dashboard.announcements.*'],
                ],
            ],
            'Operasional Aset' => [
                'utility_readings' => [
                    'label' => 'Pencatatan Meter & Review',
                    'routes' => ['dashboard.utilities.readings.*'],
                ],
                'inspections' => [
                    'label' => 'Inspeksi Kamar',
                    'routes' => ['dashboard.inspections.*'],
                ],
                'maintenance' => [
                    'label' => 'Perbaikan (Maintenance)',
                    'routes' => ['dashboard.maintenance.*'],
                ],
                'complaints' => [
                    'label' => 'Keluhan Penghuni',
                    'routes' => ['dashboard.complaints.*'],
                ],
                'housekeeping' => [
                    'label' => 'Kebersihan (Housekeeping)',
                    'routes' => ['dashboard.housekeeping.*'],
                ],
            ],
            'Keuangan & Laporan' => [
                'finance' => [
                    'label' => 'Dashboard Keuangan (Pro)',
                    'routes' => ['dashboard.finance.*'],
                ],
                'expenses' => [
                    'label' => 'Pengeluaran Operasional',
                    'routes' => ['dashboard.expenses.index', 'dashboard.expenses.create', 'dashboard.expenses.store', 'dashboard.expenses.show', 'dashboard.expenses.edit', 'dashboard.expenses.update', 'dashboard.expenses.submit', 'dashboard.expenses.approve', 'dashboard.expenses.reject', 'dashboard.expenses.pay', 'dashboard.expenses.receipt', 'dashboard.expenses.payment-proof'],
                ],
                'reports' => [
                    'label' => 'Laporan Finansial (Pro)',
                    'routes' => ['dashboard.reports.*'],
                ],
                'accounting' => [
                    'label' => 'Akuntansi & Jurnal (Pro)',
                    'routes' => ['dashboard.accounting.*'],
                ],
            ],
        ];
    }

    /**
     * Semua key menu yang valid.
     */
    public static function allKeys(): array
    {
        $keys = [];
        foreach (self::groups() as $items) {
            foreach (array_keys($items) as $key) {
                $keys[] = $key;
            }
        }
        return $keys;
    }

    /**
     * Resolusi menu key dari nama route saat ini (untuk middleware enforcement).
     */
    public static function resolveMenuKeyForRoute(?string $routeName): ?string
    {
        if (!$routeName) {
            return null;
        }

        foreach (self::groups() as $items) {
            foreach ($items as $key => $meta) {
                foreach ($meta['routes'] as $pattern) {
                    if (\Illuminate\Support\Str::is($pattern, $routeName)) {
                        return $key;
                    }
                }
            }
        }

        return null;
    }
}
