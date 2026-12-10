# Desain: Migrasi Inventorimakasih ke Laravel + JWT + File Storage

Tanggal: 10 Desember 2026
Status: menunggu persetujuan

## Intent

Aplikasi Inventorimakasih saat ini adalah PHP MVC buatan sendiri (PRD v1.2): CRUD kategori dan barang, dashboard ringkasan, pencarian/filter/sort/pagination, badge stok, export CSV, proteksi CSRF, Tailwind via CDN, MySQL `inventorimakasih`.

Tujuannya memindahkan seluruh aplikasi ke Laravel 13 tanpa kehilangan fitur atau mengubah tampilan, lalu melengkapi:

- autentikasi JWT untuk halaman web dan API,
- upload foto barang,
- penyimpanan file di disk `public` Laravel.

Konteks: tugas mata kuliah Pemrograman Web. Satu pengguna berperan sebagai admin inventaris.

## Goals

- Semua fitur yang ada berjalan di Laravel: CRUD, statistik, pencarian, filter status/kategori, sort whitelist, pagination, badge stok, flash, validasi, export CSV, layout responsif.
- Semua halaman inventaris hanya bisa diakses setelah login.
- API JSON dilindungi JWT Bearer: register, login, logout, me, refresh, CRUD kategori, CRUD barang (termasuk upload).
- Foto barang: satu gambar per barang, jpg/jpeg/png/webp, maksimal 2 MB, disimpan di `storage/app/public/barang`, file lama terhapus saat diganti atau barang dihapus.
- Seeder menyediakan akun demo dan data kategori/barang yang sekarang ada.
- Test otomatis untuk auth, upload lifecycle, dan validasi.
- README diperbarui dengan langkah instalasi, akun demo, contoh API, dan aturan upload.

## Non-goals

- Role/permission, verifikasi email, reset password, 2FA.
- Halaman register di web. Akun dibuat lewat seeder; endpoint register hanya ada di API untuk demo.
- S3 atau disk selain `public`. Tanpa resize/thumbnail; file asli disajikan (maks 2 MB).
- Mempertahankan URL lama (`/barang/tambah`, `/barang/simpan`). URL mengikuti konvensi Laravel.
- Build pipeline frontend (Vite) saat menjalankan aplikasi. CSS Tailwind dikompilasi sekali ke aset statis.
- Folder `legacy/`. Kode lama tetap ada di riwayat Git.

## Constraints

- Laravel 13.x, PHP 8.3, MySQL 8.4, database `inventorimakasih`.
- Bahasa antarmuka dan pesan validasi: Indonesia.
- Arah visual: mempertahankan UI yang ada. Aksen indigo-600, netral slate, kartu putih, radius `rounded-xl`, lebar `max-w-6xl`. Dial: ENERGY 1 / RHYTHM 1 / MOTION 1 karena ini alat kerja admin, bukan halaman marketing.
- Keamanan: password hashed, CSRF pada form web (default Laravel), JWT di cookie httpOnly + SameSite=Lax, wildcard LIKE di-escape, sel CSV yang diawali `= + - @` dinetralkan, tipe file divalidasi dari isi (bukan ekstensi).

## Pendekatan

1. **Dipilih: `tymon/jwt-auth` ^2.3** dengan guard `api` sebagai default. Web memakai token yang sama lewat cookie httpOnly; API memakai header Bearer. Satu guard, satu jalur auth, tidak ada dua mekanisme login.
2. **Sanctum** ditolak karena tokennya opaque, bukan JWT. Requirement menyebut JWT secara eksplisit.
3. **Custom guard di atas `firebase/php-jwt`** ditolak karena harus menulis sendiri guard, refresh, blacklist, dan klaim; lebih banyak kode untuk hasil yang sama.

## Desain

### Model data

Nama tabel Indonesia dipertahankan agar sesuai PRD dan data lama.

- `users`: id, name, email unik, password, timestamps. Model `User` implements `JWTSubject`.
- `kategori`: id, nama varchar(100), deskripsi text nullable, timestamps. `hasMany` barang.
- `barang`: id, nama varchar(150), kategori_id FK `ON DELETE RESTRICT`, stok int default 0, harga decimal(12,2) default 0, deskripsi text nullable, gambar varchar(255) nullable, timestamps. `belongsTo` kategori.

Model `Barang`:

- konstanta `STOK_MENIPIS = 5`, `PER_PAGE = 10`
- accessor `kode` (`BRG-0001`)
- accessor `gambar_url` dari `Storage::disk('public')->url()`
- scope filter (q, kategori, status, sort, dir) dengan escape wildcard LIKE dan whitelist sort
- event `deleting` menghapus file gambar

Seeder: 1 akun admin (`admin@inventorimakasih.test` / `password`), 6 kategori, 23 barang (10 data awal + 13 data demo).

### Alur autentikasi

- `config/auth.php`: `defaults.guard = api`; guard `api` driver `jwt`, provider `users`; provider `users` memakai tabel users dan hash password.
- `JWT_SECRET` dibuat dengan `php artisan jwt:secret`; `JWT_TTL=60`.
- **Web**:
  - `GET /login` menampilkan form (email, password).
  - `POST /login` memanggil `Auth::guard('api')->attempt()`. Jika berhasil, token disimpan di cookie `jwt_token` (httpOnly, SameSite=Lax, `secure` di production, umur = TTL) lalu redirect ke `/barang` atau URL yang dituju sebelumnya.
  - Gagal: error validasi di field email, rate limit 5 percobaan/menit per email+IP.
  - `POST /logout`: invalidate token (blacklist), hapus cookie, redirect `/login`.
- Middleware `JwtFromCookie` ditambahkan ke grup `web`: jika tidak ada header Authorization dan cookie `jwt_token` ada, isi header `Authorization: Bearer <token>`. Semua route inventaris memakai middleware `auth`.
- Tamu di route web diarahkan ke `/login`. Request `api/*` yang tidak terautentikasi mendapat 401 JSON (`shouldRenderJsonWhen` untuk `api/*`).
- **API**:
  - `POST /api/auth/register` (name, email, password, password_confirmation) â†’ token + user.
  - `POST /api/auth/login` â†’ `{access_token, token_type, expires_in, user}`.
  - Di dalam `auth:api`: `GET /api/auth/me`, `POST /api/auth/logout`, `POST /api/auth/refresh`.
- Sesi Laravel tetap aktif hanya untuk flash message dan CSRF. Identitas pengguna selalu berasal dari JWT, bukan session.

### Route

Web:

```text
GET  /login                 auth.login
POST /login                 auth.login.store
POST /logout                auth.logout
GET  /                      redirect /barang
GET  /barang                barang.index
GET  /barang/create         barang.create
POST /barang                barang.store
GET  /barang/export         barang.export
GET  /barang/{barang}/edit  barang.edit
PUT  /barang/{barang}       barang.update
DELETE /barang/{barang}     barang.destroy
GET  /kategori              kategori.index
GET  /kategori/create       kategori.create
POST /kategori              kategori.store
GET  /kategori/{kategori}/edit  kategori.edit
PUT  /kategori/{kategori}   kategori.update
DELETE /kategori/{kategori} kategori.destroy
```

API:

```text
POST /api/auth/register
POST /api/auth/login
GET  /api/auth/me
POST /api/auth/logout
POST /api/auth/refresh

GET    /api/kategori
POST   /api/kategori
GET    /api/kategori/{kategori}
PUT    /api/kategori/{kategori}
DELETE /api/kategori/{kategori}

GET    /api/barang
POST   /api/barang
GET    /api/barang/{barang}
POST   /api/barang/{barang}   (update multipart, method spoofing _method=PUT)
DELETE /api/barang/{barang}
```

`/api/barang` menerima filter yang sama: `q`, `kategori`, `status`, `sort`, `dir`, `page`, `per_page` (maks 100).

### Controller dan validasi

- Web: `AuthController`, `BarangController`, `KategoriController`.
- API: `Api\AuthController`, `Api\BarangController`, `Api\KategoriController`.
- FormRequest dipakai bersama web dan API: `LoginRequest`, `BarangRequest`, `KategoriRequest`, dengan pesan Indonesia.

Aturan `BarangRequest`:

| Field | Aturan |
|---|---|
| nama | required, string, maks 150 |
| kategori_id | required, integer, exists:kategori,id |
| stok | required, integer, 0..1.000.000 |
| harga | required, numeric, 0..9.999.999.999,99; koma diubah ke titik di `prepareForValidation` |
| deskripsi | nullable, string, maks 5.000 |
| gambar | nullable, image, mimes:jpg,jpeg,png,webp, maks 2.048 KB |
| hapus_gambar | nullable, boolean |

Aturan `KategoriRequest`: nama required maks 100; deskripsi nullable maks 5.000.

Perilaku yang dipertahankan:

- Flash sukses/error/warning dengan kalimat yang sama seperti sekarang.
- Peringatan stok habis/menipis setelah simpan/update.
- Hapus kategori yang masih punya barang ditolak dengan pesan ramah (tangkap QueryException kode 23000).
- Export CSV: BOM UTF-8, delimiter `;`, kolom ID, Kode, Nama, Kategori, Stok, Harga, Nilai, Deskripsi, Dibuat; filter dan sort aktif ikut; formula dinetralkan.
- Statistik: total barang, total kategori, nilai stok (`SUM(stok*harga)`), perlu restock (`stok <= 5`).

### Lifecycle file

- Kolom `gambar` menyimpan path relatif, mis. `barang/abc123.jpg`.
- `php artisan storage:link` menghubungkan `public/storage` ke `storage/app/public`.
- Simpan: validasi â†’ simpan file â†’ buat row. Jika insert gagal, file yang baru disimpan dihapus.
- Update: simpan file baru â†’ update row â†’ hapus file lama hanya jika path berubah. `hapus_gambar=1` mengosongkan kolom dan menghapus file.
- Hapus barang: event model `deleting` menghapus file.
- Nama file acak dari Laravel, bukan nama asli pengguna.
- Web: input file `accept="image/jpeg,image/png,image/webp"` dengan teks bantuan format dan batas ukuran; thumbnail 40x40 di daftar dengan `width`, `height`, dan `alt`; tautan ke gambar penuh; pratinjau gambar saat ini di form edit.
- API: `multipart/form-data`, field `gambar`; respons menyertakan `gambar_url`.

### UI

- Layout Blade `resources/views/layouts/app.blade.php`: header dan navigasi sama seperti sekarang, ditambah email pengguna dan tombol keluar. Partial flash, footer.
- Halaman: `auth/login`, `barang/index|create|edit` + partial form, `kategori/index|create|edit` + partial form, `errors/419`, `errors/404`.
- Aset: `public/assets/css/tailwind.css` (hasil kompilasi), `public/assets/css/style.css`, dan `public/assets/js/script.js`.
- Komponen: alert flash, kartu statistik, badge stok, pagination Tailwind, pesan error per field.
- Empty state untuk daftar kosong. Loading state: tombol submit nonaktif saat form dikirim (vanilla JS yang sudah ada). Error state: halaman 404/419 dan error validasi.
- Aksesibilitas: label terlihat, focus ring, `alt` gambar, `lang="id"`, landmark, satu `h1` per halaman. Target sentuh 44px diterapkan pada kontrol utama; tombol aksi tabel/kartu mempertahankan ukuran lama.

### Konfigurasi

- `.env.example`: `APP_NAME=Inventorimakasih`, `APP_URL=http://localhost:8000`, `DB_DATABASE=inventorimakasih`, `DB_USERNAME=root`, `DB_PASSWORD=`, `JWT_TTL=60`.
- `FILESYSTEM_DISK=local`; upload selalu eksplisit ke disk `public`.

### Test

- `AuthTest`: tamu diarahkan ke login; login web sukses mengeset cookie dan bisa membuka `/barang`; kredensial salah ditolak; logout menghapus cookie; login API mengembalikan token; API tanpa token 401; `/api/auth/me` dengan token 200.
- `BarangUploadTest`: upload menyimpan file dan row; update mengganti dan menghapus file lama; `hapus_gambar` menghapus file; hapus barang menghapus file; mime tidak valid ditolak; file lebih dari 2 MB ditolak.
- `BarangValidationTest`: stok negatif ditolak; harga `15,5` tersimpan `15.50`.
- `KategoriTest`: kategori yang masih dipakai tidak bisa dihapus; kategori kosong bisa dihapus.
- `ExportTest`: CSV berisi BOM dan header; sel formula diberi prefix `'`.

Test memakai SQLite in-memory (`phpunit.xml` default Laravel) dan `Storage::fake('public')`.

### Mekanisme migrasi

- Branch baru `feature/laravel-migration`.
- Dua perubahan lokal yang belum di-commit (`app/Views/barang/_form.php`, `database/Inventorimakasih.sql`) di-stash dengan pesan, tidak dibuang, karena file lamanya akan dihapus.
- Skeleton Laravel 13 dibuat di folder sementara lalu disalin ke root repo. Folder lama (`app`, `config`, `database`, `public`, `resources`, `routes`) diganti struktur Laravel. `PRD.md` dipertahankan sebagai riwayat; `README.md` ditulis ulang.
- `.gitignore` mengikuti Laravel (isi `storage/app/public/barang` tidak masuk Git).
- Menjalankan: `composer install`, `php artisan key:generate`, `php artisan jwt:secret`, `php artisan migrate:fresh --seed`, `php artisan storage:link`, `php artisan serve`.

### Kriteria penerimaan

- `php artisan migrate:fresh --seed` dan `php artisan storage:link` berhasil; aplikasi jalan dengan `php artisan serve`.
- Tamu diarahkan ke `/login`; login, logout, dan redirect kembali bekerja.
- CRUD kategori dan barang lengkap dengan validasi dan flash seperti versi lama.
- Foto barang tampil; ganti/hapus foto membersihkan storage; ganti/hapus barang membersihkan file.
- Alur API dengan curl berhasil: login -> token -> CRUD; tanpa token 401 JSON.
- `php artisan test` lulus. Tidak butuh `npm install`.
- README memuat setup, akun demo, contoh API, batas upload, dan catatan keamanan.

## Keputusan yang saya ambil

- Nama tabel dan URL Indonesia dipertahankan, bukan diterjemahkan ke Inggris.
- Tailwind memakai CSS terkompilasi yang di-commit; tidak perlu build frontend untuk menjalankan aplikasi.
- Tanpa halaman register web; akun admin dari seeder, register hanya di API.
- TTL token 60 menit; web tidak melakukan refresh otomatis, pengguna login ulang.
- Gambar disajikan apa adanya (maks 2 MB), tanpa resize.
- Endpoint API register dibuka tanpa pembatasan role karena ini demo; dicatat di README.

## Catatan implementasi

- Seeder berisi 21 barang, mengikuti data SQL versi lama. Rencana awal menyebut 23 barang, tetapi angka 21 yang dipakai agar data demo sama dengan aplikasi sebelumnya.
- URL web memakai resource route Laravel (`/barang/create`, `/barang/{id}/edit`) dan method `PUT`/`DELETE`. Versi lama memakai `/barang/tambah`, `/barang/edit/{id}`, dan `/barang/hapus`. Teks, ukuran, dan struktur tampilan tetap dipertahankan.
- Middleware `JwtFromCookie` ditempatkan tepat setelah `EncryptCookies` lewat priority list Laravel. Tanpa urutan ini, middleware `auth` berjalan lebih dulu dan cookie JWT yang masih terenkripsi tidak terbaca.
- `BarangValidationTest` dan `ExportTest` digabung ke `BarangTest`. Total ada 35 test: `AuthTest` 7, `KategoriTest` 7, `BarangTest` 9, `BarangUploadTest` 8, dan `ModelTest` 4.
- Thumbnail dan placeholder foto memakai Blade component `resources/views/components/barang-photo.blade.php` agar markup tabel desktop dan kartu mobile tidak duplikat.
- Target sentuh 44px tidak dipaksakan pada tombol aksi tabel/kartu dan pagination; ukurannya dipertahankan seperti UI lama demi paritas visual. Kontras teks tetap memenuhi WCAG AA setelah penyesuaian `text-slate-400`/`text-slate-500` pada latar terang.
- Selama delivery gate, dev server port 8000 dipakai proyek lain; verifikasi akhir dijalankan di port 8010 dengan `APP_URL` sementara. Tidak ada perubahan konfigurasi tetap.
- Tailwind Play CDN diganti CSS terkompilasi di `public/assets/css/tailwind.css` (input `resources/css/tailwind.css`) agar tidak ada script pihak ketiga yang memblokir render dan aplikasi tetap tampil tanpa internet. Runtime tidak membutuhkan Node; rebuild hanya perlu saat class Tailwind berubah.
