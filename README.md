# Inventorimakasih

Aplikasi manajemen inventaris barang dengan antarmuka web dan API JSON. Dibangun dengan Laravel 13 dan autentikasi JWT dari `tymon/jwt-auth`.

## Fitur

- Login web memakai JWT di cookie httpOnly; API memakai Bearer token.
- CRUD barang dan kategori dengan validasi berbahasa Indonesia.
- Filter barang: pencarian nama/deskripsi/kategori, kategori, status stok (habis, menipis, aman, perlu restock), urutan, dan arah.
- Statistik total barang, total kategori, nilai stok, dan jumlah barang yang perlu restock. Ambang stok menipis adalah 5.
- Export CSV sesuai filter aktif, dengan BOM UTF-8 dan delimiter `;`.
- Foto barang: unggah JPG/PNG/WEBP maksimal 2 MB, ganti foto, hapus foto, dan pembersihan file lama.
- Pagination 10 barang per halaman, empty state, dan flash message.

## Stack

- PHP 8.3 atau lebih baru
- Laravel 13
- MySQL 8 (test memakai SQLite in-memory)
- Tailwind CSS 3, CSS terkompilasi di `public/assets/css/tailwind.css`
- `tymon/jwt-auth` 2.3

## Kebutuhan

- PHP 8.3+ dengan ekstensi standar Laravel
- Composer 2
- MySQL 8, atau SQLite bila ingin database file

Tidak perlu Node.js atau npm untuk menjalankan aplikasi. Node hanya diperlukan bila mengubah class Tailwind dan ingin membangun ulang CSS.

## Instalasi

```bash
composer install
cp .env.example .env
php artisan key:generate
php artisan jwt:secret
```

Atur koneksi database di `.env`:

```dotenv
DB_CONNECTION=mysql
DB_HOST=127.0.0.1
DB_PORT=3306
DB_DATABASE=inventorimakasih
DB_USERNAME=root
DB_PASSWORD=
```

Lalu jalankan:

```bash
php artisan migrate:fresh --seed
php artisan storage:link
php artisan serve
```

Buka `http://127.0.0.1:8000`.

Samakan `APP_URL` di `.env` dengan alamat yang dipakai. URL foto mengikuti nilai tersebut.

## Mengubah gaya Tailwind

CSS hasil kompilasi sudah ada di `public/assets/css/tailwind.css`, jadi aplikasi tidak memuat Tailwind dari CDN. Setelah mengubah class di `resources/views`, bangun ulang:

```bash
npx --yes tailwindcss@3.4.17 -i resources/css/tailwind.css -o public/assets/css/tailwind.css --content "./resources/views/**/*.blade.php" --minify
```

## Akun demo

| Email | Password |
| --- | --- |
| `admin@inventorimakasih.test` | `password` |

Seeder membuat 1 akun admin, 6 kategori, dan 21 barang.

## Tangkapan layar

**Halaman login**

![Halaman login](docs/screenshots/login.png)

**Daftar barang: statistik, filter, tabel, dan pagination**

![Daftar barang](docs/screenshots/daftar-barang.png)

**Form edit barang dengan pratinjau foto**

![Form barang dengan foto](docs/screenshots/form-barang-foto.png)

**Daftar kategori**

![Daftar kategori](docs/screenshots/kategori.png)

**Tampilan mobile (390px)**

![Daftar barang di mobile](docs/screenshots/daftar-barang-mobile.png)

## Rute web

| Method | URI | Keterangan |
| --- | --- | --- |
| GET | `/login` | Halaman login |
| POST | `/login` | Proses login |
| POST | `/logout` | Logout dan hapus cookie JWT |
| GET | `/barang` | Daftar barang, filter, statistik |
| GET | `/barang/create` | Form tambah barang |
| POST | `/barang` | Simpan barang |
| GET | `/barang/{barang}/edit` | Form edit barang |
| PUT | `/barang/{barang}` | Simpan perubahan barang |
| DELETE | `/barang/{barang}` | Hapus barang |
| GET | `/barang/export` | Export CSV sesuai filter |
| GET | `/kategori` | Daftar kategori |
| GET | `/kategori/create` | Form tambah kategori |
| POST | `/kategori` | Simpan kategori |
| GET | `/kategori/{kategori}/edit` | Form edit kategori |
| PUT | `/kategori/{kategori}` | Simpan perubahan kategori |
| DELETE | `/kategori/{kategori}` | Hapus kategori |

Semua rute selain login membutuhkan autentikasi.

## API

Endpoint API memakai prefix `/api`. Kecuali register dan login, sertakan header:

```
Authorization: Bearer <token>
Accept: application/json
```

| Method | Endpoint | Keterangan |
| --- | --- | --- |
| POST | `/api/auth/register` | Daftar akun |
| POST | `/api/auth/login` | Ambil access token |
| GET | `/api/auth/me` | Data pengguna aktif |
| POST | `/api/auth/logout` | Cabut token |
| POST | `/api/auth/refresh` | Perbarui token |
| GET | `/api/kategori` | Daftar kategori |
| POST | `/api/kategori` | Tambah kategori |
| GET | `/api/kategori/{id}` | Detail kategori |
| PUT | `/api/kategori/{id}` | Ubah kategori |
| DELETE | `/api/kategori/{id}` | Hapus kategori |
| GET | `/api/barang` | Daftar barang dengan filter dan pagination |
| POST | `/api/barang` | Tambah barang, mendukung multipart |
| GET | `/api/barang/{id}` | Detail barang |
| PUT | `/api/barang/{id}` | Ubah barang |
| POST | `/api/barang/{id}` | Ubah barang lewat multipart |
| DELETE | `/api/barang/{id}` | Hapus barang |

Filter yang didukung `GET /api/barang`: `q`, `kategori`, `status` (`habis`, `menipis`, `aman`, `restock`), `sort` (`created_at`, `nama`, `stok`, `harga`), `dir` (`ASC`, `DESC`), `per_page` (1 sampai 100), dan `page`.

### Login

```bash
curl -s -X POST http://127.0.0.1:8000/api/auth/login \
  -H "Content-Type: application/json" \
  -H "Accept: application/json" \
  -d '{"email":"admin@inventorimakasih.test","password":"password"}'
```

Respons berisi `access_token`, `token_type`, `expires_in`, dan `user`. Simpan token:

```bash
export TOKEN="token-dari-respons"
```

### Daftar barang

```bash
curl -s "http://127.0.0.1:8000/api/barang?status=restock&sort=stok&dir=ASC&per_page=10" \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"
```

Respons berisi `data` dan `meta` (`total`, `per_page`, `current_page`, `last_page`).

### Tambah barang dengan foto

```bash
curl -s -X POST http://127.0.0.1:8000/api/barang \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json" \
  -F "nama=Kamera" \
  -F "kategori_id=1" \
  -F "stok=3" \
  -F "harga=4500000" \
  -F "deskripsi=Kamera mirrorless." \
  -F "gambar=@foto.jpg"
```

Respons `201` dan menyertakan `gambar_url`.

### Ubah barang lewat multipart

```bash
curl -s -X POST http://127.0.0.1:8000/api/barang/1 \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json" \
  -F "_method=PUT" \
  -F "nama=Kamera Baru" \
  -F "kategori_id=1" \
  -F "stok=5" \
  -F "harga=4700000"
```

### Hapus barang

```bash
curl -s -o /dev/null -w "%{http_code}\n" -X DELETE \
  http://127.0.0.1:8000/api/barang/1 \
  -H "Authorization: Bearer $TOKEN" \
  -H "Accept: application/json"
```

Respons `204`.

## Upload foto

- Format: JPG, JPEG, PNG, WEBP.
- Ukuran maksimal 2 MB.
- File disimpan di `storage/app/public/barang`.
- URL publik: `/storage/barang/...` setelah `php artisan storage:link`.
- Saat foto diganti, file lama dihapus. Saat barang dihapus, fotonya juga dihapus.
- Centang `hapus_gambar` di form edit untuk menghapus foto tanpa menggantinya.
- File bukan gambar atau lebih dari 2 MB menghasilkan error validasi `422` pada API dan pesan error di form web.

## Keamanan

- JWT web disimpan di cookie httpOnly dan SameSite Lax, sehingga tidak bisa dibaca JavaScript.
- API memakai Bearer token. Token kedaluwarsa setelah 60 menit; login ulang untuk memperbarui.
- Semua form web memakai CSRF token Laravel.
- Password di-hash dengan bcrypt.
- Pencarian `q` meng-escape wildcard LIKE (`%`, `_`, `!`).
- Export CSV memberi prefix `'` pada sel yang diawali `=`, `+`, `-`, atau `@` untuk mencegah formula injection.
- Validasi dan otorisasi dilakukan di server. Route web dan API dilindungi middleware `auth`.

Endpoint register API terbuka untuk keperluan demo. Di produksi, tutup endpoint ini atau tambahkan aturan pendaftaran.

## Test

```bash
php artisan test
```

Test memakai SQLite in-memory dan `Storage::fake('public')`, jadi tidak mengubah database MySQL atau file storage asli.

Cakupan test:

- `AuthTest`: login web, cookie JWT, logout, login API, akses tanpa token.
- `KategoriTest`: CRUD kategori web dan API, kategori terpakai tidak bisa dihapus.
- `BarangTest`: index, filter/statistik, validasi, create/update/delete, export CSV, CRUD API.
- `BarangUploadTest`: unggah, ganti, hapus foto, validasi mime/ukuran, pembersihan file gagal simpan.
- `ModelTest`: relasi, kode barang, filter stok, escape LIKE.

## Troubleshooting

- `419 Page Expired`: muat ulang halaman login lalu coba lagi. Cookie sesi mungkin sudah kedaluwarsa.
- Login berhasil tetapi kembali ke halaman login: jalankan `php artisan config:clear`, lalu pastikan `JWT_SECRET` terisi dari `php artisan jwt:secret`.
- Foto tidak muncul: jalankan `php artisan storage:link` dan pastikan `APP_URL` sesuai alamat aplikasi.
- `Connection refused` ke MySQL: nyalakan MySQL/MariaDB, lalu cek `DB_HOST`, `DB_PORT`, dan kredensial di `.env`.
- Di Linux, izin tulis dibutuhkan untuk `storage` dan `bootstrap/cache`.
