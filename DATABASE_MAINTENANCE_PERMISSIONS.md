# Database Maintenance - Permission Matrix

## UI Visibility Control

Halaman Database Maintenance (`/admin/maintenance`) menggunakan permission-based rendering untuk menampilkan atau menyembunyikan fitur sesuai permission user.

### 1. **Backup Database Section** 
Permission Required: `backup database`

**Yang Ditampilkan:**
- ✅ Tombol "Buat Backup Sekarang"
- ✅ Progress indicator saat backup
- ✅ Tabel daftar file backup (download)

**Yang Disembunyikan:**
- ❌ Tombol backup (diganti pesan: "Anda tidak memiliki permission untuk membuat backup database")

```blade
@can('backup database')
    <button onclick="startBackup()">Buat Backup</button>
@else
    <div class="alert alert-warning">
        Anda tidak memiliki permission untuk membuat backup database.
    </div>
@endcan
```

---

### 2. **Delete Backup Button**
Permission Required: `delete backup`

**Yang Ditampilkan:**
- ✅ Tombol "Hapus" di setiap row tabel backup

**Yang Disembunyikan:**
- ❌ Tombol hapus backup (hanya tombol download yang muncul)

```blade
@can('delete backup')
    <button onclick="confirmDeleteBackup()">Hapus</button>
@endcan
```

---

### 3. **Truncate Transactions Section**
Permission Required: `truncate transactions`

**Yang Ditampilkan:**
- ✅ Card "Hapus Semua Data Transaksi"
- ✅ Card "Hapus Transaksi Mutasi Saja"
- ✅ Card "Hapus Stock Opname Saja"
- ✅ Form konfirmasi dengan input text

**Yang Disembunyikan:**
- ❌ Seluruh section truncate transactions

```blade
@can('truncate transactions')
    <!-- 3 cards: All Transactions, Mutasi Only, SO Only -->
@endcan
```

---

### 4. **Truncate Master Data Section**
Permission Required: `truncate master-data`

**Yang Ditampilkan:**
- ✅ Card "Hapus Master Obat"
- ✅ Form konfirmasi untuk hapus data obat & batch

**Yang Disembunyikan:**
- ❌ Card master obat truncate

```blade
@can('truncate master-data')
    <div class="card">Hapus Master Obat</div>
@endcan
```

---

### 5. **Full Reset Section**
Permission Required: `reset all-data`

**Yang Ditampilkan:**
- ✅ Card "Full Reset - Implementasi Client Baru"
- ✅ Peringatan "RESET SEMUA"
- ✅ Form konfirmasi dengan input "RESET SEMUA"

**Yang Disembunyikan:**
- ❌ Seluruh section full reset

```blade
@can('reset all-data')
    <div class="card">Full Reset</div>
@endcan
```

---

### 6. **Info Section**
Permission Required: `view database-maintenance` (page access)

**Always Visible** untuk user yang bisa akses halaman maintenance (karena sudah pass middleware page access).

Berisi:
- Informasi kapan menggunakan fitur
- Data yang tidak akan dihapus
- Opsi-opsi yang tersedia
- Tips backup

---

## Permission Hierarchy Summary

| Permission | Controller Method | UI Element | Visibility |
|-----------|------------------|------------|-----------|
| `view database-maintenance` | `index()` | Seluruh halaman | Page Access |
| `backup database` | `backup()` | Tombol Backup + Progress | Conditional |
| `delete backup` | `deleteBackup()` | Tombol Delete di tabel | Conditional |
| `truncate transactions` | `truncateTransactions()`, `truncateMutasiOnly()`, `truncateStockOpnameOnly()` | 3 Cards Truncate | Conditional |
| `truncate master-data` | `truncateMasterObat()` | Card Master Obat | Conditional |
| `reset all-data` | `truncateAll()` | Card Full Reset | Conditional |

---

## User Experience Examples

### Example 1: Super Admin
✅ **Has ALL permissions** (15 permissions)

**View:**
- Backup section with button
- Delete buttons on all backup files
- All truncate transaction cards (3)
- Master obat truncate card
- Full reset card
- Info section

**Total Cards:** 1 backup + 1 danger zone stats + 4 truncate options + 1 full reset + 1 info = **8 cards**

---

### Example 2: Admin (No Maintenance Permissions)
❌ **No database-maintenance permissions**

**View:**
- **CANNOT ACCESS** - Redirected atau 403 Forbidden
- Middleware blocks at controller level: `role:super-admin`

---

### Example 3: Custom Role (View + Backup Only)
Permissions: `view database-maintenance`, `backup database`

**View:**
- ✅ Backup section with button
- ❌ NO delete buttons (can only download)
- ❌ NO truncate cards
- ❌ NO master obat card
- ❌ NO full reset card
- ✅ Info section

**Total Cards:** 1 backup + 1 info = **2 cards**

---

### Example 4: Custom Role (View + All Truncate)
Permissions: `view database-maintenance`, `truncate transactions`, `truncate master-data`, `reset all-data`

**View:**
- ❌ NO backup button (warning message)
- ✅ Download backup files only (no delete)
- ✅ All truncate transaction cards (3)
- ✅ Master obat truncate card
- ✅ Full reset card
- ✅ Info section

**Total Cards:** 1 backup (warning) + 1 stats + 5 truncate options + 1 info = **8 cards**

---

## Security Notes

🔒 **Double Protection:**
1. **Controller Middleware:** Blocks access at controller method level
2. **Blade @can Directive:** Hides UI elements for better UX

⚠️ **Important:**
- Menyembunyikan UI tidak cukup - HARUS ada middleware di controller
- User bisa bypass frontend dengan CURL/Postman
- Middleware `permission:xxx` memastikan backend security
- `@can` hanya untuk UX improvement

✅ **Best Practice:**
```php
// Controller
$this->middleware('permission:backup database')->only(['backup']);

// Blade
@can('backup database')
    <button>Backup</button>
@endcan
```

---

## Testing Checklist

- [ ] Login sebagai super-admin → Semua fitur tampil
- [ ] Login sebagai admin → Redirect/403
- [ ] Create custom role dengan `view database-maintenance` only → Hanya info section
- [ ] Add `backup database` → Tombol backup muncul
- [ ] Add `delete backup` → Tombol delete muncul di tabel
- [ ] Add `truncate transactions` → 3 cards truncate muncul
- [ ] Add `truncate master-data` → Card master obat muncul
- [ ] Add `reset all-data` → Card full reset muncul
- [ ] Remove permission → UI element hilang
- [ ] Test CURL/Postman tanpa permission → 403 Forbidden

---

## Troubleshooting

**Q: User punya permission tapi UI tidak muncul**
```bash
# Clear permission cache
php artisan permission:cache-reset
php artisan cache:clear

# Re-login user
```

**Q: UI muncul tapi klik button error 403**
```php
// Check controller middleware
$this->middleware('permission:xxx')->only(['method']);

// Check role sudah sync
$role->syncPermissions(['xxx']);
```

**Q: Mau ubah permission yang required**
1. Update `@can('xxx')` di blade
2. Update middleware di controller
3. Clear cache
4. Test dengan role berbeda
