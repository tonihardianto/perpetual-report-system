# Permission System Documentation

## Available Permissions

### User & Role Management
- **manage users** - Kelola data user (create, read, update, delete)
- **manage roles** - Kelola roles dan assign permissions

### Master Data
- **manage obat** - Kelola data master obat
- **import data** - Import data dari Excel/CSV

### Inventory Operations
- **perform stock-opname** - Melakukan stock opname bulanan
- **process mutasi** - Proses transaksi mutasi obat

### Reporting
- **view reports** - Melihat berbagai laporan
- **export reports** - Export laporan ke Excel/PDF

### System Settings
- **manage settings** - Mengelola pengaturan sistem

### Database Maintenance (Super Admin Only)
- **view database-maintenance** - Akses halaman database maintenance
- **backup database** - Membuat backup database
- **delete backup** - Menghapus file backup
- **truncate transactions** - Menghapus semua data transaksi
- **truncate master-data** - Menghapus data master obat
- **reset all-data** - Reset semua data (untuk implementasi client baru)

## Default Role Permissions

### Super Admin
Memiliki **semua permissions** (15 permissions)

### Admin
- manage obat
- import data
- perform stock-opname
- view reports
- export reports
- process mutasi

### Manager
- perform stock-opname
- view reports
- export reports
- process mutasi

### Staff
- manage obat
- perform stock-opname
- process mutasi

### Viewer
- view reports

## How to Add New Permissions

1. **Add to Seeder** (`database/seeders/RolesAndPermissionsSeeder.php`):
```php
$permissions = [
    // ... existing permissions
    'new permission name',
];
```

2. **Run Seeder**:
```bash
php artisan db:seed --class=RolesAndPermissionsSeeder
```

3. **Add Middleware to Controller**:
```php
$this->middleware('permission:new permission name')->only(['methodName']);
```

4. **Update Role Assignment** (if needed):
```php
$role->givePermissionTo('new permission name');
```

## Checking Permissions in Code

### In Controller:
```php
if (auth()->user()->can('backup database')) {
    // User has permission
}
```

### In Blade Template:
```php
@can('backup database')
    <button>Backup Database</button>
@endcan
```

### Middleware in Routes:
```php
Route::get('/maintenance', [Controller::class, 'index'])
    ->middleware('permission:view database-maintenance');
```

## Important Notes

⚠️ **Database Maintenance Permissions**
- Hanya untuk **Super Admin**
- Sangat destructive, bisa menghapus semua data
- Selalu backup sebelum menggunakan truncate operations
- Permission checks diterapkan di:
  - Controller constructor
  - Individual method level
  - Route middleware

🔐 **Security Best Practices**
- Jangan berikan permission "truncate" atau "reset" ke role selain super-admin
- Selalu backup database sebelum maintenance
- Log semua aktivitas database maintenance
- Review permission assignment secara berkala

## Troubleshooting

### Permission tidak muncul di Role Management
```bash
# Clear cache
php artisan cache:clear
php artisan permission:cache-reset

# Re-run seeder
php artisan db:seed --class=RolesAndPermissionsSeeder
```

### User tidak bisa akses meskipun punya permission
```bash
# Clear permission cache
php artisan permission:cache-reset

# Atau assign ulang
php artisan tinker
>>> $user = User::find(1);
>>> $user->syncPermissions(Permission::all());
```
