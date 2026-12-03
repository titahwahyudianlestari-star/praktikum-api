# Dokumentasi API - Praktikum Blog

Dokumentasi ini menjelaskan endpoint REST API blog, autentikasi Bearer Token menggunakan Laravel Passport, hak akses berdasarkan scope, dan validasi input.

## Alamat API

Alamat server lokal:

```text
http://127.0.0.1:8000/api
```

Spesifikasi lengkap tersedia pada file `openapi.json` dan dapat dibuka melalui [Swagger Editor](https://editor.swagger.io).

## Persiapan Passport

Setelah dependensi dipasang dan migrasi dijalankan, buat kunci dan personal access client:

```bash
php artisan passport:keys
php artisan passport:client --personal --name="Praktikum API Personal Access Client" --provider=users
```

## Authentication

### Registrasi

`POST /register`

Contoh body:

```json
{
  "name": "Titah",
  "email": "titah@example.com",
  "password": "password123",
  "password_confirmation": "password123"
}
```

Ketentuan:
- Nama wajib diisi dan maksimal 255 karakter.
- Email wajib berupa alamat email yang valid dan belum digunakan.
- Password minimal 8 karakter.
- Password confirmation harus sama dengan password.
- Role akun baru otomatis `user`; role tidak diterima dari request.

Respons berhasil: `201 Created`.

### Login

`POST /login`

Contoh body:

```json
{
  "email": "titah@example.com",
  "password": "password123"
}
```

Respons berhasil berisi `token_type`, `access_token`, dan data pengguna. Kredensial yang salah menghasilkan `401 Unauthorized`.

Gunakan token pada setiap endpoint yang dilindungi:

```http
Authorization: Bearer TOKEN_HASIL_LOGIN
Accept: application/json
```

### Profil dan Logout

- `GET /me`: menampilkan data pengguna yang sedang login.
- `POST /logout`: mencabut token yang sedang digunakan. Token yang telah dicabut tidak dapat digunakan kembali.

## Authorization

API menggunakan dua lapisan pemeriksaan:

1. **Token scope** memastikan token memiliki izin untuk menjalankan operasi.
2. **BlogPolicy** memastikan pengguna biasa hanya dapat mengubah atau menghapus blog miliknya sendiri.

| Role | Scope yang diberikan saat login | Hak pengelolaan |
| --- | --- | --- |
| User | `blogs:read`, `blogs:create`, `blogs:update:own`, `blogs:delete:own` | Blog milik sendiri |
| Admin | `blogs:read`, `blogs:create`, `blogs:update`, `blogs:delete` | Seluruh blog |

Role admin harus diberikan oleh pengelola melalui database atau Tinker, bukan melalui endpoint registrasi.

## CRUD Blog

| Method | Endpoint | Fungsi | Scope |
| --- | --- | --- | --- |
| GET | `/blogs` | Menampilkan daftar blog | `blogs:read` |
| POST | `/blogs` | Menambahkan blog | `blogs:create` |
| GET | `/blog/{id}` | Menampilkan detail blog | `blogs:read` |
| PUT | `/blog/{id}` | Mengubah blog | `blogs:update` atau `blogs:update:own` |
| DELETE | `/blog/{id}` | Menghapus blog | `blogs:delete` atau `blogs:delete:own` |

### Contoh menambahkan blog

`POST /blogs`

```json
{
  "title": "Belajar REST API",
  "content": "REST API digunakan untuk komunikasi antaraplikasi."
}
```

Field `title` wajib diisi, bertipe teks, dan maksimal 255 karakter. Field `content` boleh kosong dan maksimal 10.000 karakter. Pemilik blog ditentukan otomatis dari token yang sedang digunakan.

### Contoh mengubah blog

`PUT /blog/{id}`

```json
{
  "title": "Judul yang diperbarui",
  "content": "Isi blog yang diperbarui."
}
```

Pengguna biasa hanya dapat mengubah blog miliknya. Admin dapat mengubah blog milik seluruh pengguna.

### Contoh menghapus blog

`DELETE /blog/{id}`

Pengguna biasa hanya dapat menghapus blog miliknya. Admin dapat menghapus seluruh blog.

## Kode Status

| Kode | Arti |
| --- | --- |
| 200 | Permintaan berhasil |
| 201 | Data berhasil dibuat |
| 401 | Belum login atau token tidak valid |
| 403 | Tidak memiliki scope atau hak akses |
| 404 | Data blog tidak ditemukan |
| 422 | Data permintaan tidak lolos validasi |

## Pengujian

Jalankan:

```bash
php artisan test
```

Pengujian fitur terdapat pada `tests/Feature/Api`, sedangkan pengujian aturan kepemilikan blog terdapat pada `tests/Unit/BlogPolicyTest.php`.
