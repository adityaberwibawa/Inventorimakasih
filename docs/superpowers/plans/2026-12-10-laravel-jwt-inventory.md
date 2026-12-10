# Inventorimakasih Laravel + JWT + File Storage Implementation Plan

> **For agentic workers:** REQUIRED SUB-SKILL: Use superpowers:subagent-driven-development (recommended) or superpowers:executing-plans to implement this plan task-by-task. Steps use checkbox (`- [ ]`) syntax for tracking.

**Goal:** Migrasikan Inventorimakasih dari PHP MVC buatan sendiri ke Laravel 13 dengan JWT auth, upload foto barang, dan penyimpanan di disk `public`, tanpa kehilangan fitur atau tampilan lama.

**Architecture:** Satu aplikasi Laravel: Blade untuk web, route `/api` untuk JSON, satu guard JWT (`api`) sebagai default. Web mengirim token lewat cookie httpOnly yang diubah menjadi header Bearer oleh middleware; API memakai header Bearer langsung. Data tetap di tabel `kategori` dan `barang`; foto disimpan di `storage/app/public/barang`.

**Tech Stack:** Laravel 13.x, PHP 8.3, MySQL 8.4, `tymon/jwt-auth` ^2.3, Blade, Tailwind CDN, PHPUnit.

**Spec:** `docs/superpowers/specs/2026-12-10-laravel-jwt-inventory-design.md`

## Global Constraints

- PHP 8.3, Laravel 13.x, `tymon/jwt-auth` ^2.3, MySQL database `inventorimakasih`.
- Nama tabel `users`, `kategori`, `barang`; nama kolom sesuai spec.
- Semua teks antarmuka dan pesan validasi berbahasa Indonesia.
- Ambang stok menipis `5`; item per halaman `10`.
- Foto: jpg/jpeg/png/webp, maks 2.048 KB, disk `public`, folder `barang`.
- JWT TTL 60 menit; cookie `jwt_token` httpOnly, SameSite=Lax.
- Tailwind via CDN; tanpa Vite/npm.
- Aksen visual indigo-600, netral slate, kartu putih `rounded-xl`, lebar `max-w-6xl`; dial ENERGY 1 / RHYTHM 1 / MOTION 1.
- Jangan menambah role, reset password, verifikasi email, atau halaman register web.

## Review Focus

1. Token JWT kedaluwarsa/rusak di cookie: harus redirect ke `/login`, bukan 500 atau redirect loop.
2. Update barang multipart dengan `_method=PUT` dan tanpa file baru: foto lama harus tetap ada.
3. Hapus kategori yang masih punya barang: harus pesan ramah, bukan 500.
4. Upload berhasil tetapi insert/update DB gagal: file baru tidak boleh menjadi orphan; row tidak boleh menunjuk file hilang.
5. Export CSV dengan teks berawalan `= + - @`, tanda `;`, dan kutip: tetap satu sel dan dinetralkan.

---

### Task 1: Skeleton Laravel + aset + layout dasar

**Files:**
- Create: seluruh skeleton Laravel 13 (`artisan`, `bootstrap/`, `config/`, `public/index.php`, `resources/`, `routes/`, `storage/`, `tests/`, `composer.json`, `phpunit.xml`, `.env.example`)
- Create: `public/assets/css/style.css`, `public/assets/js/script.js` (salin dari aplikasi lama)
- Create: `resources/views/layouts/app.blade.php`, `resources/views/layouts/guest.blade.php`
- Delete: `app/`, `config/`, `database/`, `public/`, `router.php`, `database/*.sql` lama (setelah stash)
- Modify: `README.md` (nanti di Task 7), `.gitignore`

**Interfaces:**
- Produces: layout `layouts.app` dengan slot `$title`, `$active`, `{{ $slot }}`; layout `layouts.guest` untuk halaman login; route `/up` bawaan Laravel untuk health check.

- [ ] **Step 1: Amankan pekerjaan lokal dan buat branch**

```bash
git stash push -m "pre-laravel: form indent + harga INT" -- app/Views/barang/_form.php database/Inventorimakasih.sql
git switch -c feature/laravel-migration
```

- [ ] **Step 2: Buat skeleton Laravel 13 di folder sementara**

```bash
composer create-project laravel/laravel:^13.0 C:/Users/adity/AppData/Local/Temp/opencode/inventorimakasih-laravel --no-interaction
```

- [ ] **Step 3: Salin skeleton ke root repo**

Salin seluruh isi folder sementara ke `C:\laragon\www\Invetorimakasih`, lalu hapus folder `app`, `config`, `database`, `public`, `public/router.php`, `public/index.php`, `public/.htaccess`, `public/assets`, dan `database/*.sql` versi lama sebelum menyalin. Pertahankan `.git`, `PRD.md`, `docs/`.

- [ ] **Step 4: Salin aset lama**

Salin `style.css` dan `script.js` lama ke `public/assets/css/style.css` dan `public/assets/js/script.js` (ambil dari `git show main:public/assets/...`).

- [ ] **Step 5: Konfigurasi dasar**

`.env`: `APP_NAME=Inventorimakasih`, `APP_URL=http://localhost:8000`, `DB_CONNECTION=mysql`, `DB_DATABASE=inventorimakasih`, `DB_USERNAME=root`, `DB_PASSWORD=`. Samakan di `.env.example`. Jalankan `php artisan key:generate`.

- [ ] **Step 6: Buat layout Blade**

`layouts/app.blade.php`: header dengan logo huruf `I`, nama aplikasi, nav Barang/Kategori, email pengguna dan tombol keluar (form POST `route('logout')`), partial flash `components/flash`, `<main class="mx-auto w-full max-w-6xl px-4 py-8">`, footer, `@vite` tidak dipakai, muat Tailwind CDN + `asset('assets/css/style.css')` + `asset('assets/js/script.js')`. `layouts/guest.blade.php`: versi tanpa nav untuk login.

- [ ] **Step 7: Verifikasi skeleton**

Run: `php artisan about` lalu `php artisan serve --port=8000` dan `curl -I http://127.0.0.1:8000/up`
Expected: halaman 200; tidak ada error autoload.

- [ ] **Step 8: Commit**

```bash
git add -A
git commit -m "chore: scaffold laravel 13 and base layouts"
```

---

### Task 2: Database, model, factory, seeder

**Files:**
- Create: `database/migrations/*_create_users_table.php` (bawaan), `*_create_kategori_table.php`, `*_create_barang_table.php`
- Create/Modify: `app/Models/User.php`, `app/Models/Kategori.php`, `app/Models/Barang.php`
- Create: `database/factories/KategoriFactory.php`, `database/factories/BarangFactory.php`
- Modify: `database/seeders/DatabaseSeeder.php`
- Test: `tests/Feature/ModelTest.php`

**Interfaces:**
- Produces: `Kategori::barang(): HasMany`; `Barang::kategori(): BelongsTo`; `Barang::STOK_MENIPIS = 5`; `Barang::PER_PAGE = 10`; accessor `Barang::kode` (`BRG-0001`); `Barang::scopeFilter(Builder $query, array $filters): Builder`; `Kategori`/`Barang` factories.
- `Barang::scopeFilter` menerima `q`, `kategori`, `status` (`habis|menipis|aman|restock`), `sort` (`created_at|nama|stok|harga`), `dir` (`ASC|DESC`); escape `%`, `_`, `\` pada `q`.

- [ ] **Step 1: Buat test model yang gagal**

`tests/Feature/ModelTest.php`:

```php
public function test_barang_belongs_to_kategori_and_has_kode(): void
public function test_kategori_cannot_be_deleted_while_it_has_barang(): void
public function test_filter_status_restock_returns_items_with_stock_at_or_below_five(): void
public function test_filter_search_escapes_like_wildcards(): void
```

Assertions: kode `BRG-0001`; hapus kategori berisi barang melempar `QueryException`; filter `restock` mengembalikan stok 0 dan 5 tetapi bukan 6; pencarian `%` tidak cocok dengan semua baris (kembali kosong).

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=ModelTest`
Expected: FAIL karena tabel/kelas belum ada.

- [ ] **Step 3: Tulis migration dan model**

Migration `kategori`: `id`, `nama` string(100), `deskripsi` text nullable, timestamps. Migration `barang`: `id`, `nama` string(150), `foreignId('kategori_id')->constrained('kategori')->restrictOnDelete()`, `stok` integer default 0, `harga` decimal(12,2) default 0, `deskripsi` text nullable, `gambar` string nullable, timestamps. Model mengisi `$fillable`, relasi, `$appends = ['kode', 'gambar_url']` (gambar_url menyusul di Task 6; sementara hanya `kode`). Scope filter memakai `when` + `where(function ...)` untuk q pada `nama`, `deskripsi`, dan relasi kategori.

- [ ] **Step 4: Seeder + factory**

`DatabaseSeeder`: buat user `admin@inventorimakasih.test` password `password`; 6 kategori dan 23 barang dari data lama (10 awal + 13 demo). Factory menyediakan data acak untuk test.

- [ ] **Step 5: Verifikasi**

Run: `php artisan migrate:fresh --seed` dan `php artisan test --filter=ModelTest`
Expected: migrasi dan seed sukses; 4 test PASS.

- [ ] **Step 6: Commit**

```bash
git add database app/Models tests/Feature/ModelTest.php
git commit -m "feat: add database schema, models, and seed data"
```

---

### Task 3: Autentikasi JWT web dan API

**Files:**
- Modify: `composer.json` (`tymon/jwt-auth`), `config/auth.php`, `config/jwt.php` (publish), `bootstrap/app.php`
- Modify: `app/Models/User.php` (implements `JWTSubject`)
- Create: `app/Http/Middleware/JwtFromCookie.php`
- Create: `app/Http/Requests/LoginRequest.php`
- Create: `app/Http/Controllers/AuthController.php`, `app/Http/Controllers/Api/AuthController.php`
- Create: `resources/views/auth/login.blade.php`
- Modify: `routes/web.php`, `routes/api.php`
- Test: `tests/Feature/AuthTest.php`

**Interfaces:**
- Produces: middleware `JwtFromCookie` (membaca cookie `jwt_token`, mengisi header `Authorization: Bearer <token>` bila header kosong); route name `login`, `logout`; `routes/api.php` prefix `/api`; guard `api` driver `jwt`; `api` sebagai default guard.
- `JwtFromCookie::handle(Request $request, Closure $next): Response`.

- [ ] **Step 1: Pasang paket dan test gagal**

```bash
composer require tymon/jwt-auth:^2.3
php artisan vendor:publish --provider="Tymon\JWTAuth\Providers\LaravelServiceProvider"
php artisan jwt:secret
```

Tulis `tests/Feature/AuthTest.php` dengan test:

```php
public function test_guest_is_redirected_to_login(): void
public function test_web_login_sets_cookie_and_allows_inventory(): void
public function test_web_login_rejects_wrong_password(): void
public function test_web_logout_clears_cookie(): void
public function test_api_login_returns_token_and_me_works(): void
public function test_api_requires_token(): void
public function test_expired_or_invalid_token_redirects_to_login(): void
```

Assertions kunci: `GET /barang` → redirect `/login`; login benar → redirect `/barang`, cookie `jwt_token` ada, `GET /barang` → 200; password salah → session error `email`; logout → cookie terhapus dan `GET /barang` redirect login; `POST /api/auth/login` → JSON `access_token`; `GET /api/barang` tanpa token → 401 JSON; cookie berisi string acak → redirect `/login` (bukan 500).

- [ ] **Step 2: Jalankan test, pastikan gagal**

Run: `php artisan test --filter=AuthTest`
Expected: FAIL karena route/controller belum ada.

- [ ] **Step 3: Konfigurasi auth**

`config/auth.php`: `defaults.guard = 'api'`, `guards.api = ['driver' => 'jwt', 'provider' => 'users']`. `User` implements `JWTSubject` dengan `getJWTIdentifier()` = `$this->getKey()`, `getJWTCustomClaims()` = `[]`. `JWT_TTL=60` di `.env`/`.env.example`.

- [ ] **Step 4: Middleware cookie**

`JwtFromCookie`: jika `! $request->hasHeader('Authorization')` dan `$request->cookie('jwt_token')` berupa string tidak kosong, set header Bearer. Daftarkan dengan `$middleware->web(append: [JwtFromCookie::class])` di `bootstrap/app.php`.

- [ ] **Step 5: Web login/logout**

`AuthController@create` → view `auth.login`. `@store`: validasi `LoginRequest` (email required email, password required), `Auth::guard('api')->attempt($credentials)`, jika gagal `back()->withErrors(['email' => 'Email atau password salah.'])->onlyInput('email')`, rate limit via `RateLimiter` 5/menit per `email|ip`. Jika sukses, `redirect()->intended(route('barang.index'))->withCookie(cookie('jwt_token', $token, config('jwt.ttl'), '/', null, app()->isProduction(), true, false, 'lax'))`. `@destroy`: `Auth::guard('api')->logout()` di dalam try/catch `JWTException`, lalu `redirect()->route('login')->withoutCookie('jwt_token')`.

Route: `GET /login` name `login` (middleware `guest`), `POST /login` name `login.store` (throttle), `POST /logout` name `logout` (auth).

- [ ] **Step 6: API auth**

`POST /api/auth/register` (name, email unique, password confirmed) → buat user, token. `POST /api/auth/login` → token + user. Di grup `auth:api`: `GET /api/auth/me`, `POST /api/auth/logout`, `POST /api/auth/refresh` (respond `access_token`, `token_type`, `expires_in`). `bootstrap/app.php`: `$exceptions->shouldRenderJsonWhen(fn (Request $r) => $r->is('api/*') || $r->expectsJson())`, dan render `Tymon\JWTAuth\Exceptions\JWTException` (termasuk token expired/invalid): `api/*` → 401 JSON, selain itu → `redirect()->route('login')->withCookie(Cookie::forget('jwt_token'))` agar cookie rusak tidak menyebabkan 500 atau loop.

- [ ] **Step 7: Login view**

Form email/password dengan `@csrf`, label terlihat, error per field, tombol `Masuk`, tautan kembali ke beranda. Tanpa kredensial demo di halaman.

- [ ] **Step 8: Verifikasi**

Run: `php artisan test --filter=AuthTest`
Expected: 7 test PASS, termasuk token rusak → redirect login.

- [ ] **Step 9: Commit**

```bash
git add composer.json composer.lock config app bootstrap routes resources/views/auth tests/Feature/AuthTest.php .env.example
git commit -m "feat: add jwt authentication for web and api"
```

---

### Task 4: CRUD Kategori web + API

**Files:**
- Create: `app/Http/Requests/KategoriRequest.php`
- Create: `app/Http/Controllers/KategoriController.php`, `app/Http/Controllers/Api/KategoriController.php`
- Create: `resources/views/kategori/index.blade.php`, `create.blade.php`, `edit.blade.php`, `_form.blade.php`
- Modify: `routes/web.php`, `routes/api.php`
- Test: `tests/Feature/KategoriTest.php`

**Interfaces:**
- Consumes: `Kategori` model, layout `layouts.app`.
- Produces: resource route web `kategori.*` dengan name `kategori.index|create|store|edit|update|destroy`; API `api/kategori` (index, store, show, update, destroy).

- [ ] **Step 1: Test gagal**

```php
public function test_kategori_index_lists_items(): void
public function test_kategori_can_be_created_with_valid_data(): void
public function test_kategori_name_is_required(): void
public function test_kategori_can_be_updated(): void
public function test_kategori_with_barang_cannot_be_deleted(): void
public function test_empty_kategori_can_be_deleted(): void
public function test_kategori_api_crud_with_jwt(): void
```

Assertions: flash `success` dan row ada; nama kosong → error `nama`; hapus kategori berisi barang → redirect dengan flash `error` dan row tetap ada; hapus kosong → row hilang; API tanpa token 401, dengan token 200/201/204.

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `php artisan test --filter=KategoriTest`
Expected: FAIL.

- [ ] **Step 3: FormRequest**

`nama` required|string|max:100, `deskripsi` nullable|string|max:5000. Pesan Indonesia: `Nama kategori wajib diisi.`, `Nama kategori maksimal 100 karakter.`, `Deskripsi maksimal 5.000 karakter.`.

- [ ] **Step 4: Controller web + view**

Index memakai `Kategori::withCount('barang')->orderBy('nama')->get()`, view mempertahankan tabel lama (No, Nama, Deskripsi, Jumlah Barang, Dibuat, Aksi) dan empty state. Store/update dengan flash `Kategori "..." berhasil ditambahkan/diperbarui.`. Destroy menangkap `QueryException` kode `23000` → flash `error` `Kategori "..." tidak dapat dihapus karena masih memiliki barang.`, selain itu rethrow. Semua route di grup `middleware('auth')`.

- [ ] **Step 5: Controller API**

Index `Kategori::withCount('barang')->get()`; store 201; show 200; update 200; destroy 204. Destroy dengan `QueryException` 23000 → 422 JSON `{message: ...}`. Route di grup `auth:api`.

- [ ] **Step 6: Verifikasi**

Run: `php artisan test --filter=KategoriTest`
Expected: 7 test PASS.

- [ ] **Step 7: Commit**

```bash
git add app/Http/Requests/KategoriRequest.php app/Http/Controllers/KategoriController.php app/Http/Controllers/Api/KategoriController.php resources/views/kategori routes tests/Feature/KategoriTest.php
git commit -m "feat: migrate kategori crud to web and api"
```

---

### Task 5: CRUD Barang, filter, statistik, export CSV

**Files:**
- Create: `app/Http/Requests/BarangRequest.php`
- Create: `app/Http/Controllers/BarangController.php`, `app/Http/Controllers/Api/BarangController.php`
- Create: `app/Support/helpers.php` (`rupiah`)
- Create: `resources/views/barang/index.blade.php`, `create.blade.php`, `edit.blade.php`, `_form.blade.php`, `resources/views/components/flash.blade.php`, `resources/views/components/stock-badge.blade.php`
- Modify: `composer.json` autoload files (`app/Support/helpers.php`), `routes/web.php`, `routes/api.php`, `public/assets/js/script.js` (sesuaikan bila perlu)
- Test: `tests/Feature/BarangTest.php`

**Interfaces:**
- Consumes: `Barang::scopeFilter`, `Kategori`, layout, `rupiah()`.
- Produces: web `barang.index|create|store|edit|update|destroy|export`; API `api/barang` + `POST /api/barang/{barang}` untuk update multipart.
- `BarangRequest` rules: nama required|string|max:150; kategori_id required|integer|exists:kategori,id; stok required|integer|min:0|max:1000000; harga required|numeric|min:0|max:9999999999.99; deskripsi nullable|string|max:5000; gambar nullable|image|mimes:jpg,jpeg,png,webp|max:2048; hapus_gambar nullable|boolean.

- [ ] **Step 1: Test gagal**

```php
public function test_barang_index_shows_stats_and_filters(): void
public function test_barang_can_be_created(): void
public function test_stok_negative_is_rejected(): void
public function test_harga_with_comma_is_stored_as_decimal(): void
public function test_barang_can_be_updated(): void
public function test_barang_can_be_deleted(): void
public function test_export_returns_csv_with_active_filter(): void
public function test_export_neutralizes_formula_cells(): void
public function test_barang_api_crud_with_jwt(): void
```

Assertions: index 200 memuat total; stok `-1` → error `stok`; harga `15,5` → DB `15.50`; delete → row hilang; export header `Content-Disposition` dan isi diawali BOM; barang bernama `=SUM(A1:A2)` muncul sebagai `'=SUM(A1:A2)`; API tanpa token 401.

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `php artisan test --filter=BarangTest`
Expected: FAIL.

- [ ] **Step 3: FormRequest**

`prepareForValidation`: `harga` string → `str_replace(',', '.', ...)`. Pesan Indonesia sesuai README lama: `Nama barang wajib diisi.`, `Nama barang maksimal 150 karakter.`, `Pilih kategori yang valid.`, `Stok harus bilangan bulat antara 0 dan 1.000.000.`, `Harga harus berupa angka 0 atau lebih.`, `Harga maksimal Rp 9.999.999.999,99.`, `Deskripsi maksimal 5.000 karakter.`, `Foto harus berupa gambar JPG, PNG, atau WEBP maksimal 2 MB.`.

- [ ] **Step 4: Controller web**

`index`: baca filter `q`, `kategori`, `status`, `sort`, `dir`, `page` dengan whitelist; `Barang::with('kategori')->filter($filters)->orderBy(...)->paginate(10)->withQueryString()`; statistik via query agregat; kirim `$barang`, `$filters`, `$kategori`, `$stats`, `$lowStockThreshold`. Store/update memakai `BarangRequest`, flash sukses + peringatan stok (`habis` bila 0, `menipis` bila <= 5). Export memakai `response()->streamDownload` dengan BOM `\xEF\xBB\xBF`, delimiter `;`, kolom `ID;Kode;Nama;Kategori;Stok;Harga;Nilai;Deskripsi;Dibuat`, nilai formula diberi prefix `'`.

- [ ] **Step 5: View web**

Pindahkan tampilan lama ke Blade: kartu statistik, filter form auto-submit, tabel desktop + kartu mobile, badge stok (Habis/Menipis/Aman dengan kelas warna lama), pagination, empty state, form tambah/edit dengan tombol stok +/- dan penghitung karakter. Form memakai `enctype="multipart/form-data"`.

- [ ] **Step 6: Controller API**

Index JSON dengan `data`, `meta` (total, per_page, current_page, last_page), filter sama, `per_page` dibatasi 1..100. Store 201, show 200 (with kategori), update 200, destroy 204. Update menerima `POST` + `_method=PUT`.

- [ ] **Step 7: Verifikasi**

Run: `php artisan test --filter=BarangTest`
Expected: 9 test PASS.

- [ ] **Step 8: Commit**

```bash
git add app/Http/Requests/BarangRequest.php app/Http/Controllers/BarangController.php app/Http/Controllers/Api/BarangController.php app/Support resources/views/barang resources/views/components routes composer.json public/assets/js/script.js tests/Feature/BarangTest.php
git commit -m "feat: migrate barang crud, filters, and csv export"
```

---

### Task 6: Foto barang: upload, ganti, hapus, storage

**Files:**
- Create: `app/Http/Controllers/Concerns/HandlesFotoBarang.php`
- Modify: `app/Http/Controllers/BarangController.php`, `app/Http/Controllers/Api/BarangController.php`, `app/Models/Barang.php`, `resources/views/barang/index.blade.php`, `_form.blade.php`
- Modify: `.gitignore` (pastikan isi `storage/app/public` diabaikan)
- Test: `tests/Feature/BarangUploadTest.php`

**Interfaces:**
- Consumes: `BarangRequest` (`gambar`, `hapus_gambar`), `Storage::disk('public')`.
- Produces: kolom `barang.gambar` (path relatif); accessor `Barang::gambar_url`; trait method `simpanFotoBaru(Request $request): ?string`, `perbaruiFoto(Request $request, Barang $barang, array $data): array`; model event `deleting` menghapus file.

- [ ] **Step 1: Test gagal**

```php
public function test_upload_stores_file_and_path_on_create(): void
public function test_update_replaces_old_photo_and_deletes_old_file(): void
public function test_update_without_new_photo_keeps_old_photo(): void
public function test_hapus_gambar_removes_photo(): void
public function test_deleting_barang_deletes_photo_file(): void
public function test_non_image_file_is_rejected(): void
public function test_file_larger_than_two_mb_is_rejected(): void
public function test_failed_create_does_not_leave_orphan_file(): void
```

Pakai `Storage::fake('public')` dan `UploadedFile::fake()->image('foto.jpg', 800, 600)->size(500)`. Untuk ukuran >2 MB gunakan `->size(3000)`. Untuk non-image gunakan `UploadedFile::fake()->create('dokumen.pdf', 100, 'application/pdf')`.

- [ ] **Step 2: Jalankan, pastikan gagal**

Run: `php artisan test --filter=BarangUploadTest`
Expected: FAIL.

- [ ] **Step 3: Implementasi trait dan model**

`simpanFotoBaru`: `$request->file('gambar')?->store('barang', 'public')`. Store: simpan file, lalu `try { Barang::create($data); } catch (Throwable $e) { Storage::disk('public')->delete($path); throw $e; }`. `perbaruiFoto`: jika ada file baru, simpan; jika `hapus_gambar` true, set null; jika tidak ada perubahan, kembalikan data apa adanya. Setelah update sukses, hapus file lama bila path berubah. Model `static::deleting(fn ($barang) => filled($barang->gambar) && Storage::disk('public')->delete($barang->gambar))`; accessor `gambar_url` = `Storage::disk('public')->url($this->gambar)`.

- [ ] **Step 4: View**

Index: thumbnail 40x40 (`width="40" height="40"`) dengan `alt="Foto {{ $barang->nama }}"`, tautan ke `gambar_url` di tab baru; jika tidak ada gambar, kotak placeholder netral bertuliskan `-`. Form: input `type="file" name="gambar" accept="image/jpeg,image/png,image/webp"`, teks bantuan `JPG, PNG, atau WEBP. Maksimal 2 MB.`, pratinjau gambar saat ini di edit, dan checkbox `hapus_gambar` hanya di edit.

- [ ] **Step 5: Verifikasi**

Run: `php artisan storage:link` lalu `php artisan test --filter=BarangUploadTest`
Expected: 8 test PASS.

- [ ] **Step 6: Commit**

```bash
git add app/Http/Controllers/Concerns app/Http/Controllers app/Models/Barang.php resources/views/barang .gitignore tests/Feature/BarangUploadTest.php
git commit -m "feat: add barang photo upload and public storage lifecycle"
```

---

### Task 7: README, verifikasi penuh, delivery gate

**Files:**
- Modify: `README.md`
- Modify: `docs/superpowers/specs/2026-12-10-laravel-jwt-inventory-design.md` (catat penyimpangan bila ada)

**Interfaces:**
- Consumes: semua task sebelumnya.

- [ ] **Step 1: Tulis README**

Isi: fitur, stack, kebutuhan, instalasi (`composer install`, `key:generate`, `jwt:secret`, `migrate:fresh --seed`, `storage:link`, `serve`), akun demo, rute web, endpoint API + contoh `curl` login/CRUD/upload, aturan upload, catatan keamanan (JWT cookie httpOnly, CSRF web, escape LIKE, formula CSV), alur test, troubleshooting. Hapus instruksi PDO/XAMPP lama.

- [ ] **Step 2: Verifikasi dari keadaan bersih**

Run: `php artisan migrate:fresh --seed`, `php artisan storage:link`, `php artisan test`
Expected: semua test PASS, tidak ada error.

- [ ] **Step 3: Jalankan aplikasi dan klik-tempuh**

Run: `php artisan serve --port=8000`. Dengan Playwright: buka `/` → redirect `/login`; login admin; buka `/barang`, filter restock, sort, pagination; tambah barang tanpa foto lalu dengan foto; edit ganti foto; hapus barang; tambah/edit/hapus kategori; coba hapus kategori terpakai; export CSV; logout; coba akses `/barang` lagi → login. Catat setiap langkah dan hasil. Cek console browser bersih.

- [ ] **Step 4: Uji API dengan curl**

Login → simpan token → `GET /api/barang` dengan Bearer (200), tanpa token (401), upload multipart (`-F gambar=@...`), update `-F _method=PUT`, delete. Catat hasil.

- [ ] **Step 5: Delivery gate antislop**

Jalankan checklist Hard Gate, Purpose-Gate, Liveliness, dan Craftsmanship. Perbaiki temuan sebelum menyerahkan. Laporkan PASS/FAIL dengan bukti per item.

- [ ] **Step 6: Commit**

```bash
git add README.md docs
git commit -m "docs: rewrite readme for laravel jwt and uploads"
```
