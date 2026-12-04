# LAPORAN UAS PRAKTIKUM INTEROPERABILITAS
## Pengembangan REST API Pengelolaan Blog Menggunakan Laravel

**Nama:** [Isi nama lengkap]  
**NIM:** [Isi NIM]  
**Kelas:** [Isi kelas]  
**Mata Kuliah:** Praktikum Interoperabilitas  
**Dosen Pengampu:** [Isi nama dosen]  
**Tanggal:** 4 Desember 2026  

**Repository GitHub:** https://github.com/titahwahyudianlestari-star/praktikum-api

---

## 1. Pendahuluan

### 1.1 Latar Belakang

Praktikum ini berfokus pada pengembangan *Application Programming Interface* (API) untuk pengelolaan data blog menggunakan framework Laravel. API dirancang agar pengguna dapat melakukan autentikasi, memperoleh hak akses sesuai kemampuan token, serta mengelola data blog melalui operasi Browse, Read, Edit, Add, dan Delete (BREAD).

Selain implementasi fitur, proyek juga mencakup validasi data, pengujian unit, dan pengujian integrasi. Pengelolaan perubahan kode dilakukan menggunakan Git dan GitHub.

### 1.2 Tujuan

1. Menerapkan autentikasi pengguna pada API menggunakan Laravel Sanctum.
2. Menerapkan otorisasi berdasarkan kemampuan (*token abilities*) dan kepemilikan data.
3. Mengimplementasikan operasi pengelolaan data blog.
4. Menerapkan validasi terhadap masukan pengguna.
5. Menguji fungsi secara terpisah melalui Unit Testing.
6. Menguji keterhubungan beberapa komponen aplikasi melalui Integration Testing.
7. Menyimpan source code dan riwayat perubahan pada repository GitHub yang bersifat publik.

## 2. Lingkungan Pengembangan

Lingkungan dan perangkat yang digunakan dalam pengerjaan proyek adalah sebagai berikut.

| Komponen | Teknologi/Keterangan |
|---|---|
| Sistem operasi | Windows |
| Bahasa pemrograman | PHP 8.4.24 |
| Framework | Laravel 13.x |
| Autentikasi API | Laravel Sanctum 4.5.0 |
| Database pengembangan | MySQL |
| Database pengujian | SQLite in-memory |
| Pengelola dependensi | Composer |
| Pengujian | Pest dan PHPUnit |
| Pengendalian versi | Git |
| Penyimpanan repository | GitHub |

Pengujian otomatis menggunakan konfigurasi pada `phpunit.xml`, yaitu `DB_CONNECTION=sqlite` dan `DB_DATABASE=:memory:`. Dengan konfigurasi tersebut, pengujian menggunakan database sementara di memori dan tidak perlu menghapus database MySQL pengembangan.

## 3. Struktur dan Komponen Proyek

Beberapa file utama yang digunakan dalam pengembangan API adalah:

| File | Fungsi |
|---|---|
| `app/Http/Controllers/Api/AuthController.php` | Menangani register, login, profile, dan logout. |
| `app/Http/Controllers/Api/BlogController.php` | Menangani operasi BREAD pada data blog. |
| `app/Models/User.php` | Model pengguna, token Sanctum, dan relasi ke blog. |
| `app/Models/Blog.php` | Model blog dan relasi ke pengguna. |
| `app/Trait/EnsureOwnerTrait.php` | Memeriksa kepemilikan blog sebelum detail, perubahan, atau penghapusan dilakukan. |
| `app/Support/BlogOwnership.php` | Menyediakan fungsi pemeriksaan kesamaan ID pengguna dan pemilik blog untuk Unit Testing. |
| `routes/api.php` | Mendefinisikan endpoint serta middleware autentikasi dan abilities. |
| `tests/Unit/BlogOwnershipTest.php` | Menguji fungsi pemeriksaan kepemilikan blog. |
| `tests/Feature/Api/BlogCrudTest.php` | Menguji alur operasi blog melalui API dan database. |

Relasi data menggunakan hubungan satu-ke-banyak (*one-to-many*): satu pengguna dapat memiliki beberapa blog. Kolom `user_id` pada tabel `blogs` digunakan untuk menyimpan identitas pemilik blog, sedangkan kolom `role` ditambahkan pada tabel `users`.

## 4. Authentication (Autentikasi)

Autentikasi digunakan untuk memverifikasi identitas pengguna sebelum pengguna mengakses endpoint yang dilindungi.

Implementasi autentikasi menggunakan Laravel Sanctum dengan token akses.

### 4.1 Fitur autentikasi

1. **Register**: menerima nama, email, password, dan konfirmasi password untuk membuat akun baru.
2. **Login**: memeriksa email dan password, kemudian menerbitkan token akses sesuai mode yang diminta.
3. **Profile**: menampilkan informasi pengguna yang sedang terautentikasi.
4. **Logout**: menghapus token akses yang sedang digunakan.

### 4.2 Endpoint autentikasi

| Method | Endpoint | Keterangan |
|---|---|---|
| POST | `/api/register` | Membuat akun pengguna. |
| POST | `/api/login` | Memverifikasi pengguna dan menghasilkan token. |
| GET | `/api/profile` | Menampilkan profil pengguna yang login. |
| POST | `/api/logout` | Mencabut token yang sedang digunakan. |

Endpoint register dan login dapat diakses tanpa token. Endpoint profile dan logout memerlukan autentikasi melalui middleware `auth:sanctum`.

### 4.3 Hasil pengujian autentikasi

Pengujian manual menggunakan PowerShell menunjukkan bahwa proses register berhasil, login menghasilkan token, profile menampilkan pengguna yang sedang login, dan logout berhasil mencabut token. Setelah logout, penggunaan token yang telah dicabut ditolak oleh API dengan HTTP 401.

## 5. Authorization (Otorisasi)

Otorisasi mengatur tindakan yang dapat dilakukan oleh pengguna berdasarkan kemampuan yang diberikan pada token.

Pada proses login, API menerima parameter `mode` dengan pilihan `read`, `edit`, `delete`, atau `manage`. Jika mode tidak dikirim, sistem menggunakan mode `read`.

### 5.1 Pembagian token abilities

| Mode | Abilities |
|---|---|
| Read | `blogs:read` |
| Edit | `blogs:read`, `blogs:update` |
| Delete | `blogs:read`, `blogs:delete` |
| Manage | `blogs:read`, `blogs:update`, `blogs:create`, `blogs:delete` |

### 5.2 Penerapan middleware

Endpoint blog dilindungi oleh middleware `auth:sanctum` dan middleware `abilities`. Dengan demikian, pengguna harus memiliki token yang valid dan kemampuan yang sesuai dengan endpoint yang diakses.

Selain pemeriksaan abilities, `EnsureOwnerTrait` memeriksa apakah ID pengguna yang sedang login sama dengan `user_id` pada blog. Pemeriksaan kepemilikan diterapkan pada operasi Read detail, Edit, dan Delete.

### 5.3 Hasil pengujian otorisasi

| Skenario | Hasil |
|---|---|
| Token read mengakses daftar blog | Berhasil |
| Token read mencoba mengedit blog | Ditolak, HTTP 403 |
| Token edit mengubah blog | Berhasil |
| Token delete menghapus blog | Berhasil |
| Token read mencoba membuat blog | Ditolak, HTTP 403 |
| Token manage membuat blog | Berhasil, HTTP 201 |

Hasil tersebut menunjukkan bahwa middleware abilities membatasi akses berdasarkan kemampuan token.

## 6. CRUD (Create, Read, Update, Delete)

Pengelolaan blog diimplementasikan menggunakan pola BREAD, yaitu Browse, Read, Edit, Add, dan Delete.

### 6.1 Daftar endpoint

| Operasi | Method | Endpoint | Ability |
|---|---|---|---|
| Browse | GET | `/api/blogs` | `blogs:read` |
| Read | GET | `/api/blog/{id}` | `blogs:read` |
| Add | POST | `/api/blogs` | `blogs:create` |
| Edit | PUT | `/api/blog/{id}` | `blogs:update` |
| Delete | DELETE | `/api/blog/{id}` | `blogs:delete` |

### 6.2 Penjelasan operasi

- **Browse** menampilkan daftar blog beserta informasi pengguna pemilik blog.
- **Read** menampilkan detail blog berdasarkan ID dan memeriksa kepemilikan data.
- **Add** menambahkan blog baru. Data blog dibuat melalui relasi pengguna yang sedang login sehingga `user_id` diisi secara otomatis.
- **Edit** mengubah judul dan isi blog setelah pemeriksaan hak akses serta kepemilikan.
- **Delete** menghapus blog setelah pemeriksaan hak akses serta kepemilikan.

## 7. Validation (Validasi)

Validasi digunakan untuk memastikan masukan yang diterima API memenuhi aturan yang ditentukan.

### 7.1 Validasi register

| Field | Aturan |
|---|---|
| name | Wajib diisi, berupa teks, maksimal 255 karakter. |
| email | Wajib diisi, format email valid, dan unik pada tabel users. |
| password | Wajib diisi, berupa teks, minimal 8 karakter, dan harus dikonfirmasi melalui password_confirmation. |

### 7.2 Validasi login

| Field | Aturan |
|---|---|
| email | Wajib diisi dan memiliki format email valid. |
| password | Wajib diisi dan berupa teks. |
| mode | Opsional; jika dikirim harus berupa salah satu dari read, edit, delete, atau manage. |

### 7.3 Validasi penambahan blog

| Field | Aturan |
|---|---|
| title | Wajib diisi, berupa teks, maksimal 255 karakter. |
| content | Wajib diisi dan berupa teks. |

Apabila data tidak memenuhi aturan validasi, Laravel mengembalikan respons kesalahan validasi. Validasi tersebut diterapkan pada proses register, login, dan penambahan blog.

## 8. Unit Testing

Unit Testing dilakukan untuk menguji fungsi secara terpisah, yaitu fungsi `BlogOwnership::allows()` pada file `app/Support/BlogOwnership.php`.

Fungsi tersebut membandingkan ID pengguna dengan ID pemilik blog dan menghasilkan nilai boolean.

### 8.1 Skenario pengujian

| Skenario | User ID | Owner ID | Hasil yang diharapkan |
|---|---:|---:|---|
| Pemilik blog | 7 | 7 | true |
| Pengguna lain | 8 | 7 | false |
| Tanpa owner | 7 | null | false |

### 8.2 Perintah pengujian

```powershell
php artisan test tests/Unit/BlogOwnershipTest.php
```

### 8.3 Hasil pengujian

```text
PASS  Tests\Unit\BlogOwnershipTest
✓ memeriksa siapa pemilik blog with dataset "pemilik"
✓ memeriksa siapa pemilik blog with dataset "pengguna lain"
✓ memeriksa siapa pemilik blog with dataset "tanpa owner"

Tests: 3 passed (3 assertions)
```

Berdasarkan hasil tersebut, ketiga skenario Unit Testing berhasil dijalankan.

## 9. Integration Testing

Integration Testing dilakukan untuk menguji keterhubungan beberapa bagian aplikasi, yaitu autentikasi, token abilities, controller, relasi model, endpoint API, dan database.

Pengujian dilakukan pada file `tests/Feature/Api/BlogCrudTest.php`. Database pengujian menggunakan SQLite in-memory sesuai konfigurasi `phpunit.xml`.

### 9.1 Skenario pengujian

| No. | Skenario | Hasil yang diperiksa |
|---|---|---|
| 1 | Create dan simpan blog | API mengembalikan HTTP 201 dan data tersimpan di database. |
| 2 | Browse daftar blog | API menampilkan daftar blog dan informasi pemilik. |
| 3 | Read detail blog | API menampilkan detail blog berdasarkan ID. |
| 4 | Edit blog | Judul dan isi blog berubah sesuai data yang dikirim. |
| 5 | Delete blog | Blog berhasil dihapus dari database. |

### 9.2 Perintah pengujian

```powershell
php artisan test tests/Feature/Api/BlogCrudTest.php
```

### 9.3 Hasil pengujian

```text
PASS  Tests\Feature\Api\BlogCrudTest
✓ it create dan simpan blog testing
✓ it list atau menampilkan daftar blog kepada pengguna yang punya izin membaca
✓ it menampilkan detail blog kepada pengguna yang punya izin membaca
✓ it ubah judul dan isi blog dari milik pribadi
✓ it hapus blog dari milik pribadi dengan izin hapus

Tests: 5 passed (14 assertions)
```

Berdasarkan hasil tersebut, kelima skenario Integration Testing berhasil dijalankan dengan total 14 assertions.

## 10. Pengelolaan Source Code Menggunakan Git dan GitHub

Source code dikelola menggunakan Git dan disimpan pada repository GitHub. Pengerjaan dilakukan pada branch `main`. Setiap tahapan utama disimpan menggunakan commit agar perubahan dapat ditelusuri.

### 10.1 Commit utama

| No. | Pesan commit | Keterangan |
|---|---|---|
| 1 | `Push Auth Sanctum` | Implementasi autentikasi menggunakan Sanctum. |
| 2 | `Tambahin field di table users dan blogs berikut dengan relasinya` | Penambahan field role, user_id, dan relasi model. |
| 3 | `Token abilities` | Pembatasan akses menggunakan token abilities dan pemeriksaan pemilik blog. |
| 4 | `unit testing sample` | Penambahan fungsi dan pengujian Unit Testing. |
| 5 | `integration testing sample` | Penambahan pengujian integrasi operasi blog. |

### 10.2 Repository

- URL: https://github.com/titahwahyudianlestari-star/praktikum-api
- Branch utama: `main`
- Visibility: Public

Repository telah diperiksa dan berstatus publik. Lima commit utama untuk implementasi dan pengujian tersimpan pada branch `main`. Laporan ini juga telah ditambahkan ke repository dalam format Markdown.

## 11. Kesimpulan

Berdasarkan implementasi dan hasil pengujian, proyek REST API pengelolaan blog telah mencakup enam komponen yang ditentukan dalam tugas UAS Praktikum Interoperabilitas, yaitu Authentication, Otorisasi, CRUD, Validation, Integration Testing, dan Unit Testing.

Autentikasi diterapkan menggunakan Laravel Sanctum. Otorisasi dilakukan melalui token abilities dan pemeriksaan kepemilikan blog. Operasi pengelolaan blog menyediakan fungsi Browse, Read, Add, Edit, dan Delete. Validasi diterapkan pada proses register, login, dan penambahan blog.

Pengujian Unit Testing menghasilkan 3 pengujian berhasil dengan 3 assertions. Integration Testing menghasilkan 5 pengujian berhasil dengan 14 assertions. Pengujian manual juga menunjukkan bahwa token dengan abilities yang tidak sesuai ditolak oleh API.

Dengan demikian, implementasi dan pengujian untuk enam komponen yang diminta telah diselesaikan dan source code telah disimpan pada repository GitHub publik.

---

## 12. Dokumentasi Pendukung

Tangkapan layar dapat ditambahkan pada bagian ini untuk memperkuat bukti proses dan hasil pengerjaan.

1. Bukti register, login, profile, dan logout.
2. Bukti pengujian token abilities, termasuk respons HTTP 403 dan keberhasilan token manage.
3. Bukti hasil Unit Testing.
4. Bukti hasil Integration Testing.
5. Bukti riwayat commit dan repository GitHub berstatus publik.

**Catatan:** Jangan menyertakan password, token akses, isi file `.env`, atau informasi rahasia lainnya pada tangkapan layar.
