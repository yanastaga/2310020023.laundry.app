# Pertemuan 6 — Dashboard dan Laporan

## Cakupan

- Index laporan: `idx_orders_report` pada `orders (branch_id, received_at, status)` dan `idx_payments_report` pada `payments (branch_id, paid_at, status)`.
- `ReportService` menjadi sumber data laporan; `DashboardService` menjadi sumber angka dashboard.
- Dashboard owner menggabungkan seluruh cabang dan menerima filter `from`/`to`.
- Dashboard cabang menampilkan KPI hari ini, antrean produksi, order terbaru, piutang aktif, dan sesi kasir yang sedang terbuka.
- Laporan tersedia untuk penjualan per periode, penjualan per layanan, kas masuk per metode, konsolidasi per cabang, dan piutang.
- Owner dapat memilih cabang pada laporan bercabang. Pengguna lain selalu dibatasi ke cabang aktif. Laporan konsolidasi cabang hanya untuk owner.
- Ekspor CSV tersedia pada laporan penjualan. Dashboard owner memiliki preset Hari ini, 7 hari, dan Bulan ini.

## Definisi angka

- Omzet akrual: jumlah `orders.total_amount` berdasarkan `received_at`, dengan status selain `cancelled`.
- Kas masuk: jumlah `payments.amount` berdasarkan `paid_at`, hanya untuk pembayaran berstatus `success`.
- Piutang per order: `total_amount` dikurangi seluruh pembayaran sukses; hanya order aktif yang belum selesai dan bersisa positif ditampilkan.
- Rata-rata order: omzet akrual dibagi jumlah order akrual.
- Nama layanan pada laporan mengikuti nama master `services.name` saat ini. Perubahan nama master mengubah label historis laporan.

## Rute

- `/dashboard`
- `/reports`
- `/reports/sales`
- `/reports/sales/export`
- `/reports/by-service`
- `/reports/by-payment-method`
- `/reports/by-branch` (owner saja)
- `/reports/receivables`

## Verifikasi

Jalankan `php artisan test --filter=PaymentFlowTest`, `php artisan test --filter=ReportScopeTest`, dan migrasi `php artisan migrate`. Feature test mencakup branch scope, pemilihan cabang owner, akses laporan konsolidasi, akurasi omzet, agregasi layanan dan pembayaran, piutang, dashboard berdasarkan role, ekspor CSV, dan penolakan cabang nonaktif.

Uji manual juga mencakup lima order BJM dan tiga order SMD dengan variasi status pembayaran. Cocokkan total dashboard owner dengan laporan konsolidasi, lalu pastikan pengguna kasir BJM tidak memperoleh angka SMD meskipun menambahkan `branch_id` SMD di URL.

## Catatan lanjutan

Pertemuan berikutnya membahas policy terpusat, audit log, komplain, refund, dan pengujian menyeluruh.
