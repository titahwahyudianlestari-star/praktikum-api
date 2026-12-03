# LAPORAN PRAKTIKUM INTEROPERABILITAS

## Implementasi REST API Blog Menggunakan Laravel

**Nama:** Titah Wahyudian Lestari  
**Mata Kuliah:** Praktikum Interoperabilitas  
**Jenis Penilaian:** Ujian Akhir Semester

---

## 1. Pendahuluan

Praktikum ini bertujuan membangun REST API sederhana untuk pengelolaan data blog. API dibuat menggunakan Laravel dan Laravel Passport. Sistem menyediakan proses autentikasi pengguna, pengaturan hak akses, pengelolaan data blog, validasi masukan, serta pengujian.

API menggunakan format JSON untuk pertukaran data. Pengguna mengakses endpoint yang dilindungi dengan mengirimkan token pada header `Authorization` menggunakan skema Bearer.

## 2. Teknologi yang Digunakan

| Teknologi | Keterangan |
| --- | --- |
| PHP | Bahasa pemrograman, versi minimal 8.3 |
| Laravel | Kerangka kerja aplikasi, versi 13 |
| Laravel Passport | Autentikasi token API, versi 13 |
| SQLite / MySQL | Basis data |
| Pest | Kerangka pengujian |

## 3. Authentication (Autentikasi)

Autentikasi digunakan untuk memastikan identitas pengguna sebelum mengakses endpoint yang dilindungi.

### 3.1 Registrasi

Endpoint: `POST /api/register`

Data yang diterima:
- `name`
- `email`
- `password`
- `password_confirmation`

Password disimpan dalam bentuk hash melalui fitur cast `hashed` pada model User. Akun baru otomatis mendapatkan role `user`. Pengguna tidak dapat menentukan role melalui endpoint registrasi.

### 3.2 Login

Endpoint: `POST /api/login`

Pengguna mengirim email dan password. Jika sesuai, sistem menerbitkan access token Passport. Token dikirim kembali pada respons dan digunakan untuk mengakses endpoint yang dilindungi.

### 3.3 Profil Pengguna

Endpoint: `GET /api/me`

Endpoint ini menampilkan identitas pengguna yang sedang terautentikasi.

### 3.4 Logout

Endpoint: `POST /api/logout`

Logout dilakukan dengan mencabut token yang sedang digunakan. Token yang sudah dicabut tidak dapat digunakan kembali.

## 4. Authorization (Otorisasi)

Otorisasi menentukan tindakan yang boleh dilakukan pengguna. Implementasi menggunakan token scope Passport dan BlogPolicy.

### 4.1 Pembagian Hak Akses

| Hak akses | User | Admin |
| --- | --- | --- |
| Membaca seluruh blog | Ya | Ya |
| Membuat blog | Ya | Ya |
| Mengubah blog milik sendiri | Ya | Ya |
| Mengubah blog milik pengguna lain | Tidak | Ya |
| Menghapus blog milik sendiri | Ya | Ya |
| Menghapus blog milik pengguna lain | Tidak | Ya |

### 4.2 Token Scope

Token untuk pengguna biasa mendapatkan scope:
- `blogs:read`
- `blogs:create`
- `blogs:update:own`
- `blogs:delete:own`

Token untuk admin mendapatkan scope:
- `blogs:read`
- `blogs:create`
- `blogs:update`
- `blogs:delete`

### 4.3 Pemeriksaan Kepemilikan

BlogPolicy memeriksa scope token dan pemilik data. Pengguna biasa hanya dapat mengubah atau menghapus blog apabila nilai `user_id` pada blog sama dengan identitas pengguna yang sedang login. Admin dengan scope pengelolaan penuh dapat mengelola seluruh blog.

Role admin diberikan secara manual oleh pengelola melalui database atau Tinker, bukan melalui permintaan registrasi.

## 5. CRUD (Create, Read, Update, Delete)

Data utama yang dikelola adalah blog dengan atribut:
- `id`
- `user_id`
- `title`
- `content`
- `created_at`
- `updated_at`

### 5.1 Create

Endpoint: `POST /api/blogs`

Pengguna yang memiliki scope `blogs:create` dapat menambahkan blog. Pemilik blog ditentukan otomatis dari pengguna yang sedang login.

### 5.2 Read

Endpoint:
- `GET /api/blogs` untuk menampilkan seluruh blog.
- `GET /api/blog/{id}` untuk menampilkan detail blog.

Kedua endpoint membutuhkan scope `blogs:read`.

### 5.3 Update

Endpoint: `PUT /api/blog/{id}`

Pengguna biasa hanya dapat mengubah blog miliknya sendiri. Admin dapat mengubah seluruh blog.

### 5.4 Delete

Endpoint: `DELETE /api/blog/{id}`

Pengguna biasa hanya dapat menghapus blog miliknya sendiri. Admin dapat menghapus seluruh blog.

## 6. Validation (Validasi)

Validasi digunakan untuk memastikan data yang diterima sesuai ketentuan sebelum disimpan ke basis data.

| Bagian | Field | Aturan |
| --- | --- | --- |
| Registrasi | name | Wajib, teks, maksimal 255 karakter |
| Registrasi | email | Wajib, format email, unik |
| Registrasi | password | Wajib, teks, minimal 8 karakter |
| Registrasi | password_confirmation | Harus sama dengan password |
| Login | email | Wajib, format email |
| Login | password | Wajib |
| Blog | title | Wajib, teks, maksimal 255 karakter |
| Blog | content | Boleh kosong, teks, maksimal 10.000 karakter |

Jika data tidak sesuai, API mengembalikan status HTTP `422 Unprocessable Entity` beserta keterangan kesalahan validasi.

## 7. Integration Testing (Pengujian Integrasi)

Pengujian integrasi dilakukan untuk memastikan beberapa bagian aplikasi bekerja bersama, terutama route, controller, autentikasi, otorisasi, validasi, dan basis data.

File pengujian: `tests/Feature/Api`

Skenario yang disiapkan:

| No. | Skenario | Hasil yang diharapkan |
| --- | --- | --- |
| 1 | Registrasi dengan data valid | 201 Created dan akun tersimpan |
| 2 | Registrasi dengan data tidak valid | 422 dan pesan validasi |
| 3 | Login dengan kredensial benar | 200 dan access token diterbitkan |
| 4 | Login dengan password salah | 401 Unauthorized |
| 5 | Mengakses profil dengan token | 200 dan profil ditampilkan |
| 6 | Logout | Token dicabut |
| 7 | Mengakses API tanpa token | 401 Unauthorized |
| 8 | Membuat blog dengan scope sesuai | 201 dan data tersimpan |
| 9 | Membuat blog tanpa judul | 422 dan validasi ditampilkan |
| 10 | Mengubah blog milik sendiri | 200 dan data berubah |
| 11 | Mengubah blog milik pengguna lain | 403 Forbidden |
| 12 | Menghapus blog milik sendiri | 200 dan data terhapus |
| 13 | Menghapus blog milik pengguna lain | 403 Forbidden |
| 14 | Admin mengubah blog pengguna lain | 200 dan data berubah |
| 15 | Mengakses endpoint tanpa scope yang diperlukan | 403 Forbidden |

## 8. Unit Testing (Pengujian Unit)

Pengujian unit dilakukan pada logika kebijakan kepemilikan blog tanpa menjalankan seluruh alur HTTP.

File pengujian: `tests/Unit/BlogPolicyTest.php`

Skenario yang disiapkan:
1. Pengguna dapat mengubah blog miliknya dengan scope yang sesuai.
2. Pengguna tidak dapat mengubah blog milik orang lain.
3. Admin dapat mengubah blog milik pengguna lain.
4. Pengguna dapat menghapus blog miliknya dengan scope yang sesuai.
5. Pengguna tidak dapat menghapus blog milik orang lain.

## 9. Cara Menjalankan Aplikasi dan Pengujian

Pasang dependensi:

```bash
composer install
```

Siapkan konfigurasi:

```bash
cp .env.example .env
php artisan key:generate
```

Atur koneksi basis data pada file `.env`, kemudian jalankan:

```bash
php artisan migrate
php artisan passport:keys
php artisan passport:client --personal --name="Praktikum API Personal Access Client" --provider=users
php artisan serve
```

Untuk menjalankan seluruh pengujian:

```bash
php artisan test
```

**Catatan hasil pengujian:** Skenario pengujian telah dituliskan pada file pengujian. Status kelulusan aktual harus dipastikan dengan menjalankan perintah `php artisan test` pada lingkungan proyek yang telah dipasang dependensinya. Laporan ini tidak menyatakan seluruh pengujian berhasil sebelum perintah tersebut dijalankan.

## 10. Kesimpulan

Proyek REST API Blog dirancang untuk memenuhi enam komponen penilaian UAS Praktikum Interoperabilitas, yaitu Authentication, Authorization, CRUD, Validation, Integration Testing, dan Unit Testing. Sistem menggunakan Laravel Passport untuk autentikasi token, scope dan BlogPolicy untuk otorisasi, serta pengujian Pest untuk memeriksa perilaku endpoint dan aturan kepemilikan data.

Dokumentasi endpoint tersedia pada `OPENAPI.md` dan `openapi.json`. Seluruh implementasi perlu dijalankan dan diuji kembali pada komputer pengembang sebelum dikumpulkan.
