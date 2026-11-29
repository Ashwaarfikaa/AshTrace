# CargoTrace (AshTrace) - Platform Visibilitas & Pelacakan Pengiriman Kargo Global

CargoTrace (nama brand proyek: AshTrace, dapat disesuaikan melalui `CARGOTRACE_BRAND` pada file `.env`) adalah aplikasi web dan REST API berbasis Laravel yang dirancang untuk perusahaan logistik internasional dan para pelanggannya. Aplikasi ini menyediakan satu pusat komando terpadu untuk memantau seluruh proses pengiriman barang dari pemesanan (booking) hingga penyerahan kargo di tujuan akhir (delivered).

> **Tugas Akhir / UAS Pemrograman Web 2**  
> Proyek ini dibangun sesuai seluruh kriteria evaluasi teknis pada dokumen *CargoTrace UAS Final Project Brief*: arsitektur berlapis murni (Layered Architecture), state machine yang divalidasi ketat, linimasa berprinsip append-only, deteksi keterlambatan berbasis aturan deterministik, penanganan gangguan (exception management), visualisasi peta rute interaktif, integrasi API eksternal (Nominatim & Open-Meteo), serta dukungan **Dua Bahasa (Bahasa Indonesia & English)** dengan pengalih bahasa instan.

---

## 🇮🇩 Pilihan Bahasa (Bilingual Support: ID / EN)

Aplikasi ini mendukung pilihan bahasa penuh:
- **Bahasa Indonesia (ID)**: Seluruh antarmuka, istilah logistik, status pengiriman, formulir input, analitik dasbor, dan notifikasi ditampilkan dalam Bahasa Indonesia alami.
- **English (EN)**: Standar internasional industri freight forwarding.

### Cara Mengganti Bahasa:
1. Pada bagian atas (header bar) halaman web (baik saat belum login maupun di dalam dasbor), terdapat tombol pengalih bahasa:  
   `[ 🇮🇩 ID | 🇬🇧 EN ]`
2. Klik tombol bahasa yang diinginkan. Pilihan bahasa Anda akan disimpan secara otomatis pada sesi pengguna (`session(['locale' => $locale])`) dan langsung diterapkan ke seluruh halaman tanpa keluar (log out).
3. Anda juga dapat beralih bahasa secara langsung melalui rute GET `/locale/{locale}` (contoh: `/locale/id` atau `/locale/en`).

---

## Ringkasan Masalah & Solusi Bisnis

### Masalah dalam Industri Logistik:
- Informasi pengiriman kargo sering terfragmentasi di berbagai sistem, email, dan spreadsheet manual.
- Pelanggan (Customer) mengalami kebutaan informasi (*blind spots*) mengenai posisi nyata kargo mereka.
- Keterlambatan dan kendala lapangan (seperti penahanan bea cukai atau cuaca buruk) baru disadari setelah melewati batas waktu (*SLA breach*).
- Operator logistik tidak memiliki tampilan prioritas untuk segera memitigasi kiriman yang berisiko tinggi.

### Solusi yang Dihadirkan CargoTrace:
1. **Sentralisasi Data**: Menyatukan data pengiriman, operator pengangkut (*carrier*), pelabuhan/hub perlintasan (*location*), dan rincian barang konsinyasi (*shipment items*).
2. **Keterlambatan Deterministik**: Mesin hitung keterlambatan otomatis yang membandingkan estimasi kedatangan (ETA) dengan jadwal ekspektasi, lengkap dengan klasifikasi tingkat keparahan (Rendah, Sedang, Tinggi).
3. **Visibilitas Gangguan Real-Time**: Pencatatan gangguan (*exceptions*) dengan alur investigasi dan penandaan visual kontras pada linimasa dan peta.
4. **Dasbor Berbasis Peran (RBAC)**: Operator dan Administrator mendapatkan visibilitas armada secara menyeluruh, sedangkan Customer hanya dapat mengakses data kargo miliknya sendiri.

---

## Fitur Utama Berdasarkan Spesifikasi UAS

| Fitur | Deskripsi Teknis |
|---|---|
| **Siklus Hidup Pengiriman (*Lifecycle*)** | State machine ketat: `CREATED` &rarr; `BOOKED` &rarr; `PICKED_UP` &rarr; `IN_TRANSIT` &rarr; `DELIVERED` (serta `CANCELLED` sebelum kargo diambil). Transisi divalidasi di layer service (`ShipmentService`); status final tidak dapat diubah kembali. |
| **Rincian Barang (*Shipment Items*)** | Mendukung manifes barang multi-item (deskripsi barang, kode HS internasional, kuantitas, berat kilogram, dan jenis kemasan seperti palet, peti, atau karton). Dapat ditambah/diubah pada formulir *create* dan *edit*. |
| **Linimasa Bersifat *Append-Only*** | Setiap rekaman titik pelacakan (*tracking event*) bersifat permanen dan tidak dapat ditimpa/dihapus (*immutable*). Urutan waktu divalidasi ketat (tidak boleh lebih lampau dari titik sebelumnya dan tidak boleh di masa depan). |
| **Engine Perhitungan ETA & Keterlambatan** | 100% deterministik dan teruji unit test. Menghitung deviasi jam keberangkatan (*departure slip*) atau mengadopsi ETA terbaru dari operator secara transparan. |
| **Manajemen Gangguan (*Exception Management*)** | 6 tipe gangguan standar logistik: `CUSTOMS_HOLD`, `WEATHER_DELAY`, `PORT_CONGESTION`, `DAMAGED`, `MISROUTED`, `DOCUMENTATION_ISSUE`. Siklus status: `OPEN` &rarr; `INVESTIGATING` &rarr; `RESOLVED`. Waktu penyelesaian dihitung otomatis untuk metrik MTTR. |
| **Peta Rute Interaktif (Leaflet.js & OSM)** | Menampilkan titik asal, titik tujuan, koordinat pelacakan terkini, garis lintasan perjalanan (garis solid = terlalui, putus-putus = sisa rute), serta penanda warna berdasarkan status keterlambatan. Dilengkapi mekanisme fallback saat koneksi ubin peta terputus. |
| **Integrasi API Eksternal** | 1. **Nominatim OpenStreetMap**: Pencarian koordinat (geocoding) otomatis berdasarkan nama pelabuhan/kota.<br>2. **Open-Meteo**: Menampilkan suhu, kecepatan angin, dan kondisi cuaca di lokasi pelacakan terakhir kargo secara informasional dengan caching performa. |
| **Dasbor Operasional & Analitik** | Menampilkan metrik nyata langsung dari database: Total kiriman, Dalam perjalanan, Terkirim, Terlambat aktif, Gangguan terbuka, Tingkat keterlambatan (%), Tingkat gangguan (%), serta 3 KPI Kelompok. Tampilan otomatis disesuaikan dengan hak akses pengguna. |
| **Pencarian, Filter & Paginasi Server-Side** | Pencarian nomor pengiriman, filter status, filter operator pengangkut, pelabuhan asal/tujuan, rentang tanggal keberangkatan, kondisi keterlambatan, pengurutan aman (*whitelisted*), dan paginasi penuh di server. |
| **Notifikasi Sistem (*In-App Notifications*)** | Notifikasi lonceng & kotak masuk untuk setiap perubahan status kargo, terjadinya gangguan baru, gangguan terselesaikan, dan peringatan pelanggaran SLA. |
| **Log Audit Lengkap (*System Audit Log*)** | Mencatat riwayat operasional secara *append-only*: siapa yang melakukan (*actor*), aksi (*action*), entitas terkait, waktu kejadian, serta perbandingan nilai lama dan nilai baru (*old vs new values* format JSON). |
| **Otorisasi Multi-Peran (RBAC)** | Tiga peran pengguna: **Administrator**, **Logistics Operator**, dan **Customer**. Diproteksi secara ketat di sisi backend melalui Laravel Policies dan Middleware. |

---

## Matriks Hak Akses Peran (RBAC)

| Kemampuan Operasional | Administrator | Logistics Operator | Customer |
|---|:--:|:--:|:--:|
| Melihat seluruh pengiriman global | &check; | &check; | &cross; (Hanya kargo milik sendiri) |
| Membuat & mengubah data pengiriman | &check; | &check; | &cross; |
| Menambah titik pelacakan (*tracking event*) | &check; | &check; | &cross; |
| Melaporkan & menyelesaikan gangguan (*exception*) | &check; | &check; | &cross; |
| Menghapus kargo (hanya status `CREATED` / `CANCELLED`) | &check; | &cross; | &cross; |
| Mengelola Master Data Operator (*Carriers*) | &check; | Hanya melihat | &cross; |
| Mengelola Master Data Pelabuhan (*Locations*) | &check; | Hanya melihat | &cross; |
| Mengubah batas keterlambatan (*Delay Settings*) | &check; | &cross; | &cross; |
| Manajemen Pengguna & Melihat Log Audit | &check; | &cross; | &cross; |
| Mengakses Peta, Linimasa, & Menerima Notifikasi | &check; | &check; | &check; |

---

## Logika Bisnis & Aturan Keterlambatan (Bahan Ujian Sidang / Code Defense)

Perhitungan keterlambatan dalam CargoTrace dirancang secara deterministik tanpa ketergantungan pada API luar (sehingga 100% konsisten dan dapat diuji unit test):

```
1. Estimasi Kedatangan (ETA):
   - Jika status DELIVERED  -> Menggunakan waktu kedatangan aktual (actual_arrival)
   - Jika status CANCELLED  -> Kosong / null
   - Status lainnya         -> Base ETA, dengan ketentuan tidak boleh lebih lampau dari waktu sekarang (now).
     * Base ETA = ETA terbaru yang dilaporkan operator pada tracking event terakhir,
                  ATAU (expected_arrival + departure_slip)
     * Departure Slip = Keterlambatan keberangkatan dari pelabuhan asal.

2. Jam Keterlambatan (delay_hours):
   delay_hours = ceil((ETA - expected_arrival) dalam satuan jam), nilai minimum 0.
   delayed = true jika delay_hours > 0.

3. Tingkat Keparahan (Severity):
   - LOW     : Keterlambatan <= batas LOW (default: 6 jam)
   - MEDIUM  : Keterlambatan <= batas MEDIUM (default: 24 jam)
   - HIGH    : Keterlambatan > batas MEDIUM (> 24 jam)

4. Pelanggaran SLA Kelompok (SLA Breach):
   sla_breached = delay_hours >= ambang batas SLA kelompok (default: 12 jam)
```

> **Catatan Penting untuk Sidang**: Ambang batas keterlambatan (Low, Medium, SLA Threshold) tersimpan di konfigurasi sistem dan dapat diubah secara langsung oleh Administrator melalui menu **Settings** tanpa perlu merestart atau deploy ulang aplikasi.

---

## Skenario Khusus Kelompok (Group Configuration)

Aplikasi telah disiapkan agar mudah disesuaikan dengan skenario kelompok Anda melalui file `.env`:

```env
# Konfigurasi Skenario Kelompok pada file .env
CARGOTRACE_GROUP_NAME="Group B - Middle East Corridor"
CARGOTRACE_CORRIDOR="Southeast Asia -> Middle East (Jebel Ali / Dubai)"
CARGOTRACE_MAIN_EXCEPTION="CUSTOMS_HOLD"
CARGOTRACE_SLA_HOURS=12
CARGOTRACE_LOW_THRESHOLD_HOURS=6
CARGOTRACE_MEDIUM_THRESHOLD_HOURS=24
```

### Pilihan Template Skenario:
- **Skenario A (Asia - Eropa)**: Rute Tanjung Priok ke Rotterdam, gangguan utama `PORT_CONGESTION`, batas SLA 24 jam.
- **Skenario B (Asia - Timur Tengah)**: Rute Tanjung Priok ke Jebel Ali, gangguan utama `CUSTOMS_HOLD`, batas SLA 12 jam.
- **Skenario C (Intra-Asia)**: Rute Tanjung Priok ke Singapore/Shanghai, gangguan utama `WEATHER_DELAY`, batas SLA 8 jam.

Widget skenario kelompok akan otomatis muncul di bagian atas dasbor operasional dengan menampilkan rute utama, batas keterlambatan, dan target KPI kelompok yang aktif.

---

## Panduan Menghadapi Pertanyaan Sidang Dosen (*Code Ownership Interview*)

Berikut adalah ringkasan jawaban teknis atas pertanyaan yang sering diajukan dosen penguji saat sesi pembuktian kode (*defense*):

### 1. Di mana logika perhitungan ETA dan deteksi keterlambatan diletakkan?
> **Jawaban**: Logika tersebut berada di kelas domain service `app/Services/EtaService.php` (method `calculate()`). Logika ini murni (*pure calculation*), tidak bergantung pada state eksternal, dan menerima data waktu expected departure, expected arrival, actual departure, serta tracking event terakhir. Logika ini diuji secara menyeluruh di unit test `tests/Unit/EtaServiceTest.php`.

### 2. Bagaimana aplikasi mencegah Customer melihat atau memodifikasi pengiriman milik perusahaan lain?
> **Jawaban**: Perlindungan dilakukan berlapis di sisi backend:
> 1. Pada level query di `ShipmentService::listShipments()`, jika pengguna memiliki peran `CUSTOMER`, query otomatis ditambahkan klausul `where('customer_id', $user->id)`.
> 2. Pada level akses individual, otorisasi diperiksa menggunakan Laravel Policy `app/Policies/ShipmentPolicy.php` (method `view`, `update`, `delete`). Jika ID customer tidak cocok, server langsung mengembalikan respons `403 Forbidden`.

### 3. Mengapa tracking timeline dibuat *append-only* dan tidak menyediakan fitur Edit/Delete?
> **Jawaban**: Dalam industri rantai pasok global dan audit compliance, riwayat perjalanan kargo harus memiliki integritas tinggi (*tamper-proof*). Setiap titik pelacakan adalah fakta historis pada waktu tertentu. Koreksi operasional dilakukan dengan menambahkan catatan peristiwa baru (*corrective checkpoint*), bukan menghapus riwayat yang sudah terjadi. Validasi di `TrackingService` juga memastikan timestamp peristiwa baru tidak boleh lebih lampau dari titik sebelumnya.

### 4. Bagaimana integrasi dengan API eksternal Nominatim dan Open-Meteo ditangani jika layanan tersebut lambat atau *down*?
> **Jawaban**: Ditangani di `GeocodingService` dan `WeatherService` menggunakan `Illuminate\Support\Facades\Http`:
> 1. Dilengkapi pengaturan batas waktu respons (*timeout* 3 detik).
> 2. Menggunakan blok `try-catch` dengan penanganan graceful degradation (jika API gagal, aplikasi tetap berjalan lancar dan mengembalikan nilai fallback yang aman tanpa memicu crash 500).
> 3. Hasil respons disimpan dalam cache memori (`Cache::remember()`) untuk menghemat kuota request dan mempercepat performa halaman.

### 5. Bagaimana fitur bilingual (Bahasa Indonesia & Inggris) diimplementasikan?
> **Jawaban**:
> 1. Menggunakan file kamus bahasa standar Laravel `lang/id.json` dan `lang/en.json`.
> 2. Pengguna memilih bahasa melalui komponen `resources/views/partials/language-switcher.blade.php`.
> 3. Controller `LocaleController` menyimpan pilihan bahasa pada sesi pengguna (`session(['locale' => $locale])`).
> 4. Middleware `App\Http\Middleware\SetLocale` membaca nilai sesi tersebut pada setiap request HTTP dan memanggil `App::setLocale()` serta `Carbon::setLocale()`.

---

## Panduan Instalasi & Menjalankan Proyek

### Prasyarat Sistem:
- PHP versi 8.3 atau lebih baru (ekstensi `mbstring`, `curl`, `pdo_mysql`, `xml` aktif)
- Composer versi 2+
- Node.js versi 20+ dan npm
- Database MySQL versi 8+

### Langkah-Langkah Menjalankan:

1. **Clone repositori dan masuk ke direktori proyek**:
   ```bash
   git clone https://github.com/Ashwaarfikaa/AshTrace.git
   cd AshTrace
   ```

2. **Instal dependensi backend (Composer)**:
   ```bash
   composer install
   ```

3. **Salin file konfigurasi lingkungan**:
   ```bash
   cp .env.example .env
   php artisan key:generate
   ```

4. **Konfigurasi database MySQL pada file `.env`**:
   Pastikan konfigurasi database di `.env` sudah sesuai:
   ```env
   DB_CONNECTION=mysql
   DB_HOST=127.0.0.1
   DB_PORT=3306
   DB_DATABASE=cargotrace
   DB_USERNAME=root
   DB_PASSWORD=
   ```

5. **Buat database dan jalankan migrasi beserta data seeder**:
   ```bash
   # Buat database jika belum ada
   mysql -u root -e "CREATE DATABASE IF NOT EXISTS cargotrace CHARACTER SET utf8mb4 COLLATE utf8mb4_unicode_ci;"

   # Jalankan migrasi dan isi data simulasi
   php artisan migrate --seed
   ```

6. **Kompilasi asset frontend (Tailwind CSS)**:
   ```bash
   npm install
   npm run build
   # Atau gunakan `npm run dev` jika ingin mode hot-reload saat pengembangan
   ```

7. **Jalankan server aplikasi**:
   ```bash
   php artisan serve
   ```
   Buka peramban (browser) di alamat: `http://127.0.0.1:8000`

---

## 🚀 Panduan Deployment ke Vercel (Online Serverless)

Aplikasi telah dilengkapi konfigurasi bawaan siap deploy ke **Vercel** (`vercel.json`, `api/index.php`, `.vercelignore`, dan database demo bawaan).

### Langkah Deploy ke Vercel:
1. **Push repositori ke GitHub Anda**:
   ```bash
   git add .
   git commit -m "feat: add Vercel serverless deployment config"
   git push origin main
   ```
2. **Buka Dashboard Vercel** ([vercel.com](https://vercel.com)):
   - Klik **"Add New..."** &rarr; **"Project"**.
   - Pilih dan **"Import"** repositori GitHub proyek CargoTrace Anda.
3. **Pengaturan Project & Environment Variables**:
   - Framework Preset: **Other** (akan otomatis membaca `vercel.json`).
   - Buka bagian **Environment Variables** dan tambahkan:
     * `APP_KEY`: Masukkan key Laravel Anda (dapat diambil dari `.env` lokal atau jalankan `php artisan key:generate --show`). Jika variabel ini tidak diisi, aplikasi memakai **demo key** bawaan agar tetap bisa dibuka (disarankan tetap mengisi `APP_KEY` sendiri untuk produksi).
     * `APP_NAME`: `CargoTrace`
     * `APP_URL`: URL Vercel Anda (contoh: `https://ash-trace-tan.vercel.app`).
     * *(Opsional jika memakai MySQL online seperti TiDB Cloud / Aiven / Supabase)*:
       `DB_CONNECTION=mysql`, `DB_HOST=...`, `DB_PORT=3306`, `DB_DATABASE=...`, `DB_USERNAME=...`, `DB_PASSWORD=...`.
     * *(Catatan)*: Jika variabel MySQL tidak diisi, aplikasi akan **otomatis menggunakan database pre-seeded SQLite bawaan** (`database/seed_demo.sqlite`) di `/tmp/database.sqlite` sehingga website langsung berjalan dengan seluruh data demo dan akun login tanpa setup database eksternal!
4. **Klik Deploy**:
   - Vercel akan otomatis mengompilasi CSS/JS (Vite) dan mengaktifkan fungsi serverless PHP (`vercel-php@0.7.4`).
   - Setelah selesai, aplikasi langsung dapat diakses online melalui URL Vercel!
5. **Matikan Deployment Protection** (agar dosen/penguji bisa membuka tanpa login Vercel):
   - Buka **Project Settings** &rarr; **Deployment Protection** &rarr; matikan **Vercel Authentication** untuk environment **Production**.
   - Jika tidak dimatikan, pengunjung akan diarahkan ke halaman login Vercel, bukan ke aplikasi.

---

## Akun Demo Cepat (1-Klik Login)

Pada halaman login (`/login`), tersedia tombol 1-klik untuk langsung mengisi kredensial akun uji coba:

| Peran | Email | Kata Sandi | Deskripsi |
|---|---|---|---|
| **Administrator** | `admin@cargotrace.test` | `password` | Akses penuh: manajemen pengguna, master data, pengaturan sistem, dan log audit. |
| **Logistics Operator** | `operator@cargotrace.test` | `password` | Operasional: input pengiriman, input tracking, pelaporan dan resolusi gangguan. |
| **Customer (Pelanggan)** | `customer@cargotrace.test` | `password` | Pelanggan kargo: hanya melihat kargo miliknya sendiri, peta rute, dan linimasa perjalanan. |

---

## Dokumentasi REST API

Aplikasi menyediakan REST API lengkap dengan autentikasi berbasis Bearer Token (Laravel Sanctum).

- **Dokumentasi Lengkap API**: Tersedia pada berkas [`docs/API.md`](docs/API.md).
- **Koleksi Postman**: Tersedia berkas siap pakai di [`docs/postman/CargoTrace.postman_collection.json`](docs/postman/CargoTrace.postman_collection.json).

### Contoh Endpoint Utama:
- `POST /api/login`: Otentikasi dan penerbitan API Bearer Token.
- `GET /api/me`: Mendapatkan profil pengguna yang sedang login beserta perannya.
- `GET /api/dashboard`: Statistik dan ringkasan metrik dasbor dalam format JSON.
- `GET /api/shipments`: Daftar kargo dengan parameter filter, sorting, dan pagination.
- `POST /api/shipments`: Membuat kargo baru (lengkap dengan data `items`).
- `GET /api/shipments/{id}`: Detail kargo, status ETA, rute, dan koordinat terakhir.
- `POST /api/shipments/{id}/tracking`: Menambahkan rekaman titik pelacakan baru.
- `POST /api/shipments/{id}/exceptions`: Melaporkan gangguan perjalanan baru.
- `PATCH /api/exceptions/{id}`: Memperbarui status gangguan (`INVESTIGATING` / `RESOLVED`).

---

## Menjalankan Pengujian Otomatis (Automated Testing)

Untuk memverifikasi keandalan seluruh fungsi sistem, jalankan suite pengujian PHPUnit:

```bash
php artisan test
```

Suite pengujian mencakup:
- Pengujian Unit Test untuk rumus deterministik ETA & SLA (`EtaServiceTest`).
- Pengujian transisi status pengiriman dan siklus hidup kargo (`ShipmentLifecycleTest`).
- Pengujian keamanan otorisasi antar customer (*Multi-tenant security policy*).
- Pengujian validasi linimasa pelacakan (*append-only sequence*).
- Pengujian fungsionalitas pengalih bahasa bilingual (ID / EN) (`LocalizationTest`).
- Pengujian sinkronisasi rincian barang konsinyasi (*shipment items update*).
