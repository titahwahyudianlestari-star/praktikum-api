# REPORT UAS PRAKTIKUM INTEROPERABILITAS
## REST API Pengelolaan Blog Menggunakan Laravel

**Nama:** [Isi nama lengkap]  
**NIM:** [Isi NIM]  
**Kelas:** [Isi kelas]  
**Mata Kuliah:** Praktikum Interoperabilitas  
**Dosen Pengampu:** [Isi nama dosen]  
**Tanggal:** 4 Desember 2026  

**Repository:** https://github.com/titahwahyudianlestari-star/praktikum-api

---

## 1. Pendahuluan

Pada praktikum ini, saya mengembangkan REST API sederhana untuk mengelola data blog menggunakan Laravel. API ini menyediakan fitur pendaftaran dan login pengguna, pengaturan hak akses, serta pengelolaan blog.

Fitur pengelolaan blog menggunakan pola BREAD, yaitu Browse, Read, Edit, Add, dan Delete. Selain membuat fitur tersebut, saya juga menerapkan validasi data dan melakukan pengujian menggunakan Unit Testing serta Integration Testing.

Laporan ini menjelaskan bagian-bagian yang sudah dibuat, cara kerja fitur, dan hasil pengujian yang telah dijalankan.

## 2. Lingkungan Pengembangan

Berikut perangkat dan teknologi yang digunakan selama pengerjaan:

| Komponen | Keterangan |
|---|---|
| Sistem operasi | Windows |
| Bahasa pemrograman | PHP 8.4.24 |
| Framework | Laravel 13 |
| Autentikasi API | Laravel Sanctum 4.5.0 |
| Database untuk pengembangan | MySQL |
| Database untuk pengujian | SQLite in-memory |
| Pengelola dependensi | Composer |
| Pengujian | Pest dan PHPUnit |
| Pengendalian versi | Git |
| Repository | GitHub |

Pada saat pengujian otomatis, aplikasi menggunakan SQLite in-memory sesuai pengaturan pada file `phpunit.xml`. Database ini digunakan khusus untuk pengujian sehingga data pada database MySQL yang dipakai saat pengembangan tidak ikut terhapus atau berubah.

## 3. Struktur Proyek

Beberapa file yang digunakan dalam pengerjaan API ini adalah:

| File | Kegunaan |
|---|---|
| `app/Http/Controllers/Api/AuthController.php` | Mengatur proses register, login, profile, dan logout. |
| `app/Http/Controllers/Api/BlogController.php` | Menangani proses Browse, Read, Add, Edit, dan Delete blog. |
| `app/Models/User.php` | Menyimpan model pengguna dan relasinya dengan blog. |
| `app/Models/Blog.php` | Menyimpan model blog dan relasi ke pengguna. |
| `app/Trait/EnsureOwnerTrait.php` | Memeriksa apakah blog yang diakses merupakan milik pengguna yang sedang login. |
| `app/Support/BlogOwnership.php` | Berisi fungsi untuk membandingkan ID pengguna dengan ID pemilik blog. |
| `routes/api.php` | Mengatur alamat endpoint dan middleware yang digunakan. |
| `tests/Unit/BlogOwnershipTest.php` | Menguji fungsi perbandingan kepemilikan blog. |
| `tests/Feature/Api/BlogCrudTest.php` | Menguji proses pengelolaan blog melalui endpoint API. |

Pada tabel `users`, ditambahkan kolom `role`. Sementara itu, tabel `blogs` ditambahkan kolom `user_id` untuk menyimpan ID pengguna yang membuat blog.

Relasi antara kedua model menggunakan hubungan one-to-many. Artinya, satu pengguna dapat memiliki beberapa blog. Relasi tersebut dibuat melalui fungsi `blogs()` pada model User dan fungsi `user()` pada model Blog.

## 4. Authentication (Autentikasi)

Autentikasi digunakan untuk memastikan bahwa pengguna yang mengakses API sudah terdaftar dan memasukkan data login yang benar. Pada proyek ini, proses autentikasi menggunakan Laravel Sanctum.

Ada empat fitur autentikasi yang dibuat:

1. **Register**, untuk membuat akun pengguna baru.
2. **Login**, untuk memeriksa email dan password, kemudian membuat token akses.
3. **Profile**, untuk menampilkan informasi pengguna yang sedang login.
4. **Logout**, untuk menghapus token yang sedang digunakan.

### Endpoint autentikasi

| Method | Endpoint | Kegunaan |
|---|---|---|
| POST | `/api/register` | Mendaftarkan pengguna baru. |
| POST | `/api/login` | Login dan mendapatkan token. |
| GET | `/api/profile` | Melihat informasi pengguna yang sedang login. |
| POST | `/api/logout` | Menghapus token akses yang sedang digunakan. |

Register dan login dapat diakses tanpa token. Sementara itu, profile dan logout harus menggunakan token karena dilindungi middleware `auth:sanctum`.

Saat login berhasil, API mengembalikan token dengan tipe Bearer dan daftar abilities sesuai mode yang dipilih. Token tersebut kemudian digunakan pada header Authorization ketika mengakses endpoint yang dilindungi.

## 5. Authorization (Otorisasi)

Otorisasi digunakan untuk membatasi tindakan yang dapat dilakukan oleh pengguna. Pada proyek ini, pembatasan akses menggunakan token abilities dari Laravel Sanctum.

Saat login, pengguna dapat mengirimkan parameter `mode`. Terdapat empat mode yang disediakan, yaitu read, edit, delete, dan manage. Jika parameter mode tidak dikirim, sistem menggunakan mode read.

### Pembagian token abilities

| Mode | Hak akses pada token |
|---|---|
| Read | `blogs:read` |
| Edit | `blogs:read`, `blogs:update` |
| Delete | `blogs:read`, `blogs:delete` |
| Manage | `blogs:read`, `blogs:update`, `blogs:create`, `blogs:delete` |

Setiap endpoint blog dipasangi middleware sesuai kemampuan yang diperlukan. Contohnya, pengguna dengan token read dapat melihat daftar blog, tetapi tidak dapat mengubah atau menghapus blog.

Selain abilities, API juga memeriksa kepemilikan blog. Pemeriksaan ini dilakukan melalui `EnsureOwnerTrait`. Jika ID pengguna yang sedang login tidak sama dengan `user_id` pada blog, API mengembalikan HTTP 403.

Pemeriksaan kepemilikan diterapkan pada Read detail, Edit, dan Delete. Sementara itu, Browse menampilkan daftar blog yang tersedia kepada pengguna yang memiliki izin membaca.

### Hasil pengujian otorisasi secara manual

Pengujian dilakukan melalui PowerShell dengan mengirimkan token yang diperoleh dari endpoint login.

| Pengujian | Hasil |
|---|---|
| Token read digunakan untuk membuka daftar blog | Berhasil |
| Token read digunakan untuk mengedit blog | Ditolak, HTTP 403 |
| Token edit digunakan untuk mengedit blog | Berhasil |
| Token delete digunakan untuk menghapus blog | Berhasil |
| Token read digunakan untuk menambahkan blog | Ditolak, HTTP 403 |
| Token manage digunakan untuk menambahkan blog | Berhasil, HTTP 201 |

Dari pengujian tersebut, pembatasan akses berjalan sesuai abilities yang diberikan pada token.

## 6. CRUD (Pengelolaan Data Blog)

Pengelolaan data blog menggunakan pola BREAD, yaitu Browse, Read, Edit, Add, dan Delete. Fitur ini memungkinkan pengguna melihat, menambahkan, mengubah, dan menghapus data blog sesuai hak aksesnya.

### Daftar endpoint blog

| Operasi | Method | Endpoint | Ability |
|---|---|---|---|
| Browse | GET | `/api/blogs` | `blogs:read` |
| Read | GET | `/api/blog/{id}` | `blogs:read` |
| Add | POST | `/api/blogs` | `blogs:create` |
| Edit | PUT | `/api/blog/{id}` | `blogs:update` |
| Delete | DELETE | `/api/blog/{id}` | `blogs:delete` |

### Penjelasan setiap operasi

1. **Browse** digunakan untuk menampilkan daftar blog. Data yang ditampilkan meliputi ID, judul, isi, tanggal, dan informasi pengguna pemilik blog.
2. **Read** digunakan untuk melihat detail blog berdasarkan ID. Sebelum data ditampilkan, sistem memeriksa kepemilikan blog.
3. **Add** digunakan untuk menambahkan blog baru. Blog dibuat melalui relasi pengguna yang sedang login sehingga nilai `user_id` terisi otomatis.
4. **Edit** digunakan untuk mengubah judul dan isi blog. Pengguna harus memiliki ability update dan menjadi pemilik blog tersebut.
5. **Delete** digunakan untuk menghapus blog. Sistem memeriksa ability delete dan kepemilikan blog sebelum penghapusan dilakukan.

## 7. Validation (Validasi)

Validasi digunakan untuk memeriksa data yang dikirim pengguna sebelum diproses oleh aplikasi. Dengan validasi, data yang tidak sesuai aturan dapat ditolak.

Aturan validasi yang diterapkan pada proyek ini adalah sebagai berikut.

### Validasi register

| Field | Aturan |
|---|---|
| name | Wajib diisi, berupa teks, maksimal 255 karakter. |
| email | Wajib diisi, format email harus benar, dan belum digunakan pengguna lain. |
| password | Wajib diisi, berupa teks, minimal 8 karakter, dan harus sesuai dengan password_confirmation. |

### Validasi login

| Field | Aturan |
|---|---|
| email | Wajib diisi dan harus menggunakan format email. |
| password | Wajib diisi dan berupa teks. |
| mode | Boleh tidak diisi. Jika diisi, nilainya harus read, edit, delete, atau manage. |

### Validasi penambahan blog

| Field | Aturan |
|---|---|
| title | Wajib diisi, berupa teks, maksimal 255 karakter. |
| content | Wajib diisi dan berupa teks. |

Jika data tidak sesuai aturan, Laravel akan mengembalikan respons kesalahan validasi. Pada kode yang sekarang, validasi diterapkan pada register, login, dan penambahan blog. Validasi khusus untuk data yang dikirim pada proses Edit belum ditambahkan.

## 8. Unit Testing

Unit Testing dilakukan untuk menguji satu fungsi secara terpisah. Pada proyek ini, pengujian dilakukan terhadap fungsi `BlogOwnership::allows()` yang terdapat pada file `app/Support/BlogOwnership.php`.

Fungsi tersebut membandingkan ID pengguna dengan ID pemilik blog. Jika kedua ID sama, hasilnya true. Jika berbeda atau pemilik blog tidak tersedia, hasilnya false.

### Skenario Unit Testing

| Skenario | User ID | Owner ID | Hasil yang diharapkan |
|---|---:|---:|---|
| Pengguna merupakan pemilik blog | 7 | 7 | true |
| Pengguna berbeda dengan pemilik blog | 8 | 7 | false |
| Blog tidak memiliki owner | 7 | null | false |

Pengujian dijalankan menggunakan perintah:

```powershell
php artisan test tests/Unit/BlogOwnershipTest.php
```

### Hasil Unit Testing

Hasil pengujian yang diperoleh:

```text
PASS  Tests\Unit\BlogOwnershipTest

✓ memeriksa siapa pemilik blog with dataset "pemilik"
✓ memeriksa siapa pemilik blog with dataset "pengguna lain"
✓ memeriksa siapa pemilik blog with dataset "tanpa owner"

Tests: 3 passed (3 assertions)
```

Ketiga skenario berhasil dijalankan dan menghasilkan 3 assertions. Pengujian ini memeriksa fungsi pembanding ID secara terpisah. Pada proses request API, pemeriksaan kepemilikan dilakukan oleh `EnsureOwnerTrait`.

## 9. Integration Testing

Integration Testing dilakukan untuk memastikan beberapa bagian aplikasi dapat bekerja bersama. Pengujian pada proyek ini mencakup endpoint API, controller, model, relasi pengguna dan blog, serta database.

File pengujian yang digunakan adalah `tests/Feature/Api/BlogCrudTest.php`. Pengujian menggunakan `Sanctum::actingAs()` untuk menyiapkan pengguna yang sudah terautentikasi dan `LazilyRefreshDatabase` agar kondisi database pengujian tetap terkelola.

### Skenario Integration Testing

| No. | Skenario | Hasil yang diperiksa |
|---|---|---|
| 1 | Create blog | Blog berhasil dibuat dan tersimpan di database. |
| 2 | Browse blog | Daftar blog berhasil ditampilkan. |
| 3 | Read blog | Detail blog berhasil ditampilkan. |
| 4 | Edit blog | Judul dan isi blog berhasil diperbarui. |
| 5 | Delete blog | Blog berhasil dihapus dari database. |

Pengujian dijalankan menggunakan perintah:

```powershell
php artisan test tests/Feature/Api/BlogCrudTest.php
```

### Hasil Integration Testing

Hasil pengujian yang diperoleh:

```text
PASS  Tests\Feature\Api\BlogCrudTest

✓ it create dan simpan blog testing
✓ it list atau menampilkan daftar blog kepada pengguna yang punya izin membaca
✓ it menampilkan detail blog kepada pengguna yang punya izin membaca
✓ it ubah judul dan isi blog dari milik pribadi
✓ it hapus blog dari milik pribadi dengan izin hapus

Tests: 5 passed (14 assertions)
```

Kelima skenario berhasil dijalankan dengan total 14 assertions. Hasil ini menunjukkan bahwa proses pengelolaan blog yang diuji dapat berjalan melalui endpoint API dan terhubung dengan database pengujian.

## 10. Pengelolaan Proyek dengan Git dan GitHub

Selama pengerjaan, Git digunakan untuk mencatat perubahan kode. Repository proyek disimpan di GitHub dengan nama `praktikum-api`.

Repository dapat diakses melalui tautan berikut:

https://github.com/titahwahyudianlestari-star/praktikum-api

Repository menggunakan branch utama `main` dan telah diatur agar dapat diakses secara publik, sesuai instruksi dosen.

Beberapa commit utama selama pengerjaan antara lain:

| No. | Pesan commit | Perubahan |
|---|---|---|
| 1 | `Push Auth Sanctum` | Menambahkan fitur autentikasi menggunakan Sanctum. |
| 2 | `Tambahin field di table users dan blogs berikut dengan relasinya` | Menambahkan kolom role dan user_id serta relasi model. |
| 3 | `Token abilities` | Menambahkan pembatasan akses berdasarkan abilities dan pemeriksaan kepemilikan blog. |
| 4 | `unit testing sample` | Menambahkan fungsi dan pengujian Unit Testing. |
| 5 | `integration testing sample` | Menambahkan pengujian untuk operasi blog. |

Setelah perubahan selesai, kode dikirim ke GitHub menggunakan perintah `git push origin main`. Status terakhir yang diperoleh setelah push adalah `main...origin/main`, yang berarti branch lokal sudah sama dengan branch pada repository GitHub pada saat perintah tersebut dijalankan.

## 11. Kesimpulan

Dari pengerjaan praktikum ini, saya telah membuat REST API pengelolaan blog menggunakan Laravel. Proyek mencakup enam bagian yang diminta pada tugas, yaitu Authentication, Otorisasi, CRUD, Validation, Integration Testing, dan Unit Testing.

Autentikasi menggunakan Laravel Sanctum untuk menghasilkan token akses. Hak akses dibatasi melalui token abilities, sedangkan pemeriksaan kepemilikan digunakan agar pengguna tidak dapat mengubah atau menghapus blog milik pengguna lain. Fitur blog menyediakan operasi Browse, Read, Add, Edit, dan Delete.

Berdasarkan hasil pengujian yang telah dijalankan, Unit Testing memperoleh 3 pengujian berhasil dengan 3 assertions. Integration Testing memperoleh 5 pengujian berhasil dengan 14 assertions. Pengujian manual melalui PowerShell juga menunjukkan bahwa token dengan hak akses yang tidak sesuai mendapatkan respons HTTP 403.

Masih ada bagian yang dapat dikembangkan, salah satunya menambahkan validasi pada proses Edit. Meskipun demikian, fitur dan skenario pengujian yang sudah dibuat telah berjalan sesuai hasil yang diperoleh selama praktikum.

## 12. Dokumentasi Pengujian

Bagian ini dapat dilengkapi dengan tangkapan layar sebagai bukti pengerjaan. Screenshot yang disarankan:

1. Hasil login dan token abilities untuk mode read, edit, delete, dan manage.
2. Hasil pengujian ketika token read mencoba mengakses fitur edit atau create dan mendapatkan HTTP 403.
3. Hasil penambahan blog menggunakan token manage.
4. Hasil Unit Testing yang menunjukkan 3 pengujian berhasil.
5. Hasil Integration Testing yang menunjukkan 5 pengujian berhasil.
6. Halaman repository GitHub yang menunjukkan repository bersifat publik dan file `REPORT.MD` sudah tersedia.

Pastikan screenshot tidak menampilkan password, token akses, atau isi file `.env`.
