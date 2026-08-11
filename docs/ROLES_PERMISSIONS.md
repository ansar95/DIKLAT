# Role & Permission (RBAC)

Modul manajemen pengguna, role, permission, dan hak akses untuk petugas DIKLAT RSUD Daya.

## Fitur

- **Autentikasi petugas** — login via username/email, logout, log login otomatis
- **Pengguna** — CRUD, avatar, toggle aktif, reset password, assign role
- **Role** — CRUD dengan label, warna badge, status aktif
- **Permission** — CRUD per modul dengan sort order
- **Hak Akses Role** — matrix permission per role (sync real-time)
- **Hak Akses Pengguna** — override inherit / allow / deny per permission
- **Log Login** — filter, detail, export Excel
- **Profil** — update data diri dan password

## Routes

| Route | URL |
|-------|-----|
| `login` | `/login` |
| `logout` | POST `/logout` |
| `users.index` | `/manajemen-pengguna/pengguna` |
| `users.access` | `/manajemen-pengguna/hak-akses-pengguna` |
| `roles.index` | `/manajemen-pengguna/role` |
| `permissions.index` | `/manajemen-pengguna/permission` |
| `roles.access` | `/manajemen-pengguna/hak-akses-role` |
| `roles.access.role` | `/manajemen-pengguna/role/{role}/access` |
| `login-logs.index` | `/manajemen-pengguna/log-login` |
| `profile.edit` | `/profil` |

## Akun Default (Seeder)

| Field | Value |
|-------|-------|
| Username | `superadmin` |
| Email | `superadmin@rsuddaya.go.id` |
| Password | `Password123!` |
| Role | Super Admin |

## Permission Keys

- `users.view`, `users.create`, `users.update`, `users.delete`, `users.reset_password`, `users.manage_roles`, `users.manage_permissions`
- `roles.view`, `roles.create`, `roles.update`, `roles.delete`, `roles.manage_permissions`
- `permissions.view`, `permissions.create`, `permissions.update`, `permissions.delete`
- `login_logs.view`, `login_logs.export`
- `profile.view`, `profile.update`

Super Admin bypass semua policy via `Gate::before`.

## Middleware

Semua route aplikasi (kecuali login, verifikasi surat publik, portal invoice) memakai `auth` + `active`.

## Konfigurasi

- `config/diklat.php` → `modules.roles_permissions = true`
- `config/navigation.php` → menu **Manajemen Pengguna**
- Permissions didefinisikan di `config/permissions.php`, di-seed via `RolesAndPermissionsSeeder`
