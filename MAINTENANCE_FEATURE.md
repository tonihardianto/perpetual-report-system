# Database Maintenance Feature

## 📋 Deskripsi
Fitur untuk menghapus (truncate) semua tabel transaksi dalam sistem perpetual. Fitur ini **hanya dapat diakses oleh Super Admin** dan dilengkapi dengan konfirmasi ganda untuk keamanan.

## 🔐 Akses
- **Role Required:** `super-admin`
- **URL:** `/admin/maintenance`
- **Menu:** Administration → Database Maintenance (sidebar kiri, teks merah)

## ✨ Fitur Utama

### 1. Hapus Semua Data Transaksi
Menghapus semua data dari:
- ✅ Tabel `transaksi_mutasi`
- ✅ Tabel `stock_opname`
- ✅ Tabel `stock_opname_header`
- ✅ Reset stok di `batch_obat` (sisa_stok kembali ke stok_awal)

**Konfirmasi:** Ketik `HAPUS SEMUA DATA`

### 2. Hapus Transaksi Mutasi Saja
Menghapus hanya data dari:
- ✅ Tabel `transaksi_mutasi`

**Konfirmasi:** Ketik `HAPUS MUTASI`

### 3. Hapus Stock Opname Saja
Menghapus data dari:
- ✅ Tabel `stock_opname`
- ✅ Tabel `stock_opname_header`

**Konfirmasi:** Ketik `HAPUS STOCK OPNAME`

## 🛡️ Keamanan

1. **Role-based Access Control**
   - Middleware `role:super-admin` di controller
   - Hanya super admin yang bisa mengakses

2. **Double Confirmation**
   - User harus mengetik teks konfirmasi yang tepat (case-sensitive)
   - SweetAlert2 untuk konfirmasi kedua

3. **Activity Logging**
   - Semua aksi truncate dicatat di Laravel log
   - Include username yang melakukan aksi

4. **Transaction Safety**
   - Menggunakan DB Transaction
   - Foreign key checks dinonaktifkan sementara
   - Rollback otomatis jika terjadi error

## 📊 Statistik
Halaman menampilkan jumlah record di setiap tabel:
- Transaksi Mutasi
- Stock Opname
- SO Headers  
- Batch Obat

## 🎨 UI/UX Features
- ⚠️ Danger zone styling dengan warna merah
- 📈 Statistics cards dengan gradient
- 🔔 Alert dan warning yang jelas
- ✅ SweetAlert2 untuk notifikasi
- 📝 Input konfirmasi dengan monospace font

## 🚀 Penggunaan

1. Login sebagai Super Admin
2. Buka menu **Administration** → **Database Maintenance**
3. Lihat statistik jumlah data
4. Pilih jenis penghapusan yang diinginkan
5. Ketik teks konfirmasi dengan benar
6. Konfirmasi sekali lagi di popup SweetAlert
7. Data akan dihapus dan muncul notifikasi sukses/error

## ⚠️ Yang TIDAK Dihapus
- Master data obat (`obat`)
- Data user (`users`)
- Roles dan permissions
- Batch obat tetap ada (hanya stok direset)

## 📝 Use Cases
- **Testing/Development:** Membersihkan data testing
- **Data Migration:** Reset sebelum import data baru
- **Fresh Start:** Memulai sistem dari awal dengan data bersih

## 🔧 Technical Details

### Files Created/Modified:
1. `app/Http/Controllers/DatabaseMaintenanceController.php` - Controller utama
2. `resources/views/admin/maintenance/index.blade.php` - View halaman maintenance
3. `routes/web.php` - Routes untuk maintenance
4. `resources/views/layouts/sidebar.blade.php` - Menu sidebar

### Routes:
```php
GET  /admin/maintenance                  → index
POST /admin/maintenance/truncate-all     → truncateTransactions
POST /admin/maintenance/truncate-mutasi  → truncateMutasiOnly
POST /admin/maintenance/truncate-so      → truncateStockOpnameOnly
```

## 💡 Tips
- Selalu backup database sebelum melakukan truncate
- Gunakan command: `php artisan backup:run`
- Atau export manual dari phpMyAdmin/MySQL Workbench

## 🐛 Error Handling
- Try-catch untuk menangkap exception
- Rollback transaksi jika gagal
- Restore foreign key checks
- Log error ke Laravel log
- Tampilkan pesan error ke user

---
**Created:** December 22, 2025
**Author:** System Administrator
**Version:** 1.0.0
