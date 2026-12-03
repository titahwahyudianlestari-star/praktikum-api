# Praktikum API - Blog

Proyek REST API sederhana untuk pengelolaan blog menggunakan Laravel 13 dan Laravel Passport.

## Fitur

1. **Authentication**: registrasi, login, profil pengguna, dan logout menggunakan Bearer Token.
2. **Authorization**: hak akses berbasis role dan token scope. User hanya dapat mengubah atau menghapus blog miliknya; admin dapat mengelola semua blog.
3. **CRUD**: menampilkan, menambahkan, melihat detail, mengubah, dan menghapus blog.
4. **Validation**: validasi data registrasi, login, serta data blog.
5. **Integration Testing**: pengujian endpoint API, autentikasi, otorisasi, validasi, dan perubahan database.
6. **Unit Testing**: pengujian aturan kepemilikan blog pada BlogPolicy.

## Teknologi

- PHP 8.3 atau lebih baru
- Laravel 13
- Laravel Passport 13
- SQLite atau MySQL
- Pest 4

## Persiapan dan Instalasi

Pastikan PHP, Composer, dan database sudah tersedia.

1. Pasang dependensi:

   ```bash
   composer install
   ```

2. Salin file konfigurasi:

   ```bash
   cp .env.example .env
   ```

   Pada Windows, salin `.env.example` menjadi `.env` melalui File Explorer atau jalankan:

   ```powershell
   Copy-Item .env.example .env
   ```

3. Buat application key:

   ```bash
   php artisan key:generate
   ```

4. Atur koneksi database pada file `.env`. Konfigurasi awal proyek menggunakan SQLite. Jika file database belum ada, buat terlebih dahulu:

   Linux/macOS:
   ```bash
   touch database/database.sqlite
   ```

   Windows PowerShell:
   ```powershell
   New-Item -Path database/database.sqlite -ItemType File -Force
   ```

5. Jalankan migrasi:

   ```bash
   php artisan migrate
   ```

6. Buat kunci enkripsi Passport:

   ```bash
   php artisan passport:keys
   ```

7. Buat personal access client Passport:

   ```bash
   php artisan passport:client --personal --name="Praktikum API Personal Access Client" --provider=users
   ```

8. Jalankan server:

   ```bash
   php artisan serve
   ```

API dapat diakses melalui `http://127.0.0.1:8000/api`.

> File kunci Passport (`storage/oauth-private.key` dan `storage/oauth-public.key`) serta file `.env` bersifat lokal dan tidak boleh diunggah ke repository.

## Daftar Endpoint

| Method | Endpoint | Fungsi | Akses |
| --- | --- | --- | --- |
| POST | `/api/register` | Registrasi pengguna | Publik |
| POST | `/api/login` | Login dan memperoleh token | Publik |
| GET | `/api/me` | Melihat profil pengguna | Bearer Token |
| POST | `/api/logout` | Mencabut token aktif | Bearer Token |
| GET | `/api/blogs` | Melihat semua blog | Scope `blogs:read` |
| POST | `/api/blogs` | Membuat blog | Scope `blogs:create` |
| GET | `/api/blog/{id}` | Melihat detail blog | Scope `blogs:read` |
| PUT | `/api/blog/{id}` | Mengubah blog | Scope update + kebijakan pemilik |
| DELETE | `/api/blog/{id}` | Menghapus blog | Scope delete + kebijakan pemilik |

## Contoh Penggunaan API

### 1. Registrasi

```bash
curl -X POST http://127.0.0.1:8000/api/register \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"name":"Titah","email":"titah@example.com","password":"password123","password_confirmation":"password123"}'
```

Registrasi membuat akun dengan role `user`. Role tidak dapat ditentukan melalui data registrasi.

### 2. Login

```bash
curl -X POST http://127.0.0.1:8000/api/login \
  -H "Accept: application/json" \
  -H "Content-Type: application/json" \
  -d '{"email":"titah@example.com","password":"password123"}'
```

Simpan nilai `access_token` dari respons login.

### 3. Membuat blog

Ganti `TOKEN_HASIL_LOGIN` dengan token yang diperoleh dari login.

```bash
curl -X POST http://127.0.0.1:8000/api/blogs \
  -H "Accept: application/json" \
  -H "Authorization: Bearer TOKEN_HASIL_LOGIN" \
  -H "Content-Type: application/json" \
  -d '{"title":"Belajar REST API","content":"Contoh isi blog."}'
```

### 4. Melihat blog

```bash
curl http://127.0.0.1:8000/api/blogs \
  -H "Accept: application/json" \
  -H "Authorization: Bearer TOKEN_HASIL_LOGIN"
```

## Hak Akses

| Role | Membaca blog | Membuat blog | Mengubah blog | Menghapus blog |
| --- | --- | --- | --- | --- |
| User | Semua blog | Ya | Blog milik sendiri | Blog milik sendiri |
| Admin | Semua blog | Ya | Semua blog | Semua blog |

Akun baru otomatis memiliki role `user`. Untuk menjadikan akun sebagai admin, lakukan perubahan secara manual melalui Tinker:

```bash
php artisan tinker
```

```php
$user = App\Models\User::where('email', 'admin@example.com')->firstOrFail();
$user->forceFill(['role' => 'admin'])->save();
```

Jangan menyediakan perubahan role melalui endpoint registrasi agar pengguna tidak dapat mengangkat dirinya sendiri menjadi admin.

## Pengujian

Jalankan seluruh pengujian dengan:

```bash
php artisan test
```

File pengujian:

- `tests/Feature/Api/AuthenticationTest.php`
- `tests/Feature/Api/BlogApiTest.php`
- `tests/Unit/BlogPolicyTest.php`

## Dokumentasi dan Laporan

- [Dokumentasi OpenAPI](OPENAPI.md)
- [Spesifikasi openapi.json](openapi.json)
- [Laporan Praktikum](LAPORAN.md)
