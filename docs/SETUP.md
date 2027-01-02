# Panduan teknis, instalasi, dan pemeriksaan

<p align="left"><img src="readme-assets/icon-book.png" width="24" alt="" /> <strong>Panduan checkout, konfigurasi, simulasi telemetri, pengujian, dan rilis.</strong></p>

[README](../README.md) · [Operator](../MANUAL_BOOK.md) · [Dokumentasi sistem](../DOCUMENTATION.md) · [DevOps](DEVOPS.md)

**Daftar isi**

[Alur data](#alur-data) · [Memilih cara instalasi](#memilih-cara-instalasi) · [Instalasi dari checkout bersih](#instalasi-dari-checkout-bersih) · [Menampilkan sampel pertama](#menampilkan-sampel-pertama) · [Pemeriksaan](#pemeriksaan) · [Rilis](#rilis)

---

## Alur data

~~~mermaid
flowchart LR
    B[BH1750] --> E[ESP32]
    S[Sensor lainnya] --> E
    E -->|Kendali lokal| R[Relay]
    E -->|Telemetri| M[Broker MQTT]
    M --> W[Worker Laravel]
    W -->|Simpan| D[(MySQL)]
    D --> L[Laravel 13]
    L -->|HTML dan data| U[Blade dan Chart.js]
~~~

**Aturan relay**

- Ketika sensor berfungsi normal, cahaya **di atas 1.050 lux** menyalakan relay dan **di bawah 950 lux** mematikannya.
- Di antara kedua batas, termasuk tepat pada batas, status sebelumnya dipertahankan.
- Lihat [penanganan kegagalan sensor](../MANUAL_BOOK.md#bagaimana-penyiraman-bekerja) sebelum menafsirkan data.

**Akses dan navigasi**

- Pendaftaran terbuka.
- Setelah verifikasi email, pengguna meminta izin untuk tiap perangkat kepada admin.
- Gunakan **Ringkasan** untuk melihat data terkini, **Penyiraman** untuk status relay, dan **Histori** untuk menyaring data dalam WIB.
- Ekspor Excel memuat maksimal 2.000 hasil terbaru.
- CSV mencakup seluruh hasil filter.

## Memilih cara instalasi

**Checkout dan identitas rilis**

- Unduh kode dari repositori dengan Git.
- Simpan identitas commit bersama catatan rilis.

~~~sh
git clone --branch main https://github.com/haniefhuda03-cyber/intercropping-bugfix.git intercropping
cd intercropping
git rev-parse HEAD
~~~

- **Server atau staging** — ikuti [instalasi Docker](DEVOPS.md#instalasi-pertama-di-staging).
  - Web dan worker memakai satu image.
  - MySQL berada di jaringan privat.
  - Siapkan DNS, sertifikat, SMTP serta broker MQTT sebelum menyalakan layanan.
  - Konfigurasi host ada di `.deploy/`.
  - Tidak ada akun atau data demo bawaan.
- **Pengembangan tanpa Docker** — ikuti bagian berikut dengan `.env` lokal. Gunakan database, pengirim email dan broker yang terpisah dari produksi.

## Instalasi dari checkout bersih

### Prasyarat

| Komponen | Versi / kebutuhan |
| --- | --- |
| PHP | 8.3 atau 8.4 |
| Ekstensi PHP | PDO MySQL, PDO SQLite untuk worker MQTT, mbstring, XML, GD, ZIP, intl dan ekstensi yang disyaratkan Composer |
| Composer | 2 |
| Node.js | 22.12 atau lebih baru |
| Database | MySQL 8.4 |
| Layanan | SMTP dan broker MQTT |

Buat `.env` **hanya di folder baru yang belum memilikinya**.

| Sistem | Perintah |
| --- | --- |
| Windows (PowerShell) | `Copy-Item .env.example .env` |
| Linux | `cp -n .env.example .env` |

> [!WARNING]
> Jangan gunakan file .env, sesi, log atau vendor dari snapshot lama.

### 1. Konfigurasi lingkungan

- Buat database dan pengguna MySQL khusus.
- Isi `DB_*`, `MAIL_*` dan `MQTT_*` di `.env`.
- Gunakan `APP_ENV=local` dan `APP_URL=http://127.0.0.1:8000` untuk perintah di bawah. Buka URL yang sama saat login dan verifikasi.
- Gunakan `SESSION_SECURE_COOKIE=false` hanya pada HTTP lokal.
- Siapkan SMTP penampung sebelum membuat admin.
- Untuk pemulihan selama worker berhenti, atur sesi persisten dan antrean broker sesuai [dokumentasi MQTT](../DOCUMENTATION.md#mqtt).

### 2. Instalasi dependensi dan aplikasi

Jalankan perintah berikut dari akar checkout. Ganti `operator@example.test` dengan alamat yang dapat menerima email pengujian. Pembuatan kunci hanya untuk instalasi baru. Pada upgrade gunakan prosedur rotasi kunci terencana jika ada paparan.

~~~sh
composer install --prefer-dist --no-interaction
composer check-platform-reqs
php artisan key:generate
npm ci
npm run build
php artisan migrate
php artisan admin:create pengelola operator@example.test
~~~

### 3. Jalankan web dan worker

Saat pembuatan admin, ketik sandi unik dua kali melalui prompt tersembunyi. Setelah berhasil, jalankan satu perintah per terminal dari akar repo.

~~~sh
php artisan serve --host=127.0.0.1 --port=8000
php artisan mqtt:subscribe
~~~

### 4. Login dan verifikasi

Buka [web lokal](http://127.0.0.1:8000), masuk dengan nama pengguna `pengelola` dan buka tautan verifikasi di browser yang sama. Ikuti [panduan pengguna](../MANUAL_BOOK.md). Gunakan SMTP penampung lokal untuk pengembangan. Akun lama tanpa alamat email harus melengkapi profil.

**Notifikasi langsung**

- Dasbor dan status siram mendukung notifikasi langsung dari Laravel dengan pemeriksaan berkala sebagai cadangan.
- Sesuaikan [kapasitas proses PHP dan cache bersama](../DOCUMENTATION.md#pembaruan-dasbor-dan-status-siram) sebelum mengaktifkannya di server.

## Menampilkan sampel pertama

1. Gunakan broker pengembangan yang terpisah. Di menu **Admin**, daftarkan perangkat berkode `plot-a`. Seeder bawaan tidak membuat akun atau data contoh.
2. Jalankan worker di atas.
   - Dengan klien MQTT yang diberi izin publikasi khusus perangkat uji, kirim [contoh JSON v2](../DOCUMENTATION.md#mqtt) ke `intercropping/plot-a/telemetry` tanpa retained.
   - Sesuaikan prefix jika diubah, isi `measured_at` dengan waktu UTC sekarang, dan gunakan `message_id` unik untuk setiap sampel baru.
3. Buka **Ringkasan**, pilih perangkat dan tekan **Tampilkan**. Cocokkan nilai cahaya serta relay dengan pesan. Periksa waktu terima di Histori. Untuk mencoba sebagai pengguna biasa, berikan akses melalui admin.

| Jika terjadi | Periksa dahulu |
| --- | --- |
| Email verifikasi belum datang | SMTP, kotak masuk lokal, URL aplikasi dan tombol kirim ulang. Admin bisa sudah tersimpan meskipun email gagal. |
| Perangkat tidak muncul | Status verifikasi akun dan izin di panel admin. |
| Perangkat ada, data kosong | Worker, log koneksi broker, sertifikat CA, izin topik, kode perangkat dan keunikan ID pesan. |
| Aset atau manifest tidak ditemukan | Jalankan `npm ci` dan `npm run build` dari direktori yang memuat `vite.config.js`. |

## Pemeriksaan

**Lingkup pemeriksaan**

- Perintah berikut menggunakan alat dalam repo.
- Pengujian browser, simulasi firmware dan latihan pemulihan memerlukan lingkungan uji tersendiri.
- Skrip demo dan layanan pengujian lama sudah dipensiunkan.

**Database dan lingkungan uji**

- Jalankan dari checkout pengembangan dengan dependensi dev.
- Buat database khusus `intercropping_test` dan berikan akun pengujian akses hanya ke database tersebut.
- Buat `.env.testing` dari `.env.example`, lalu tetapkan `APP_ENV=testing`, `DB_DATABASE=intercropping_test`, koneksi MySQL uji dan kunci tersendiri.
- Gunakan `php artisan key:generate --env=testing` hanya setelah memastikan berkas uji tersedia dan belum mempunyai kunci.
- Jalankan tanpa cache konfigurasi produksi.
- PHPUnit mereset skema uji.
- Nama database harus berakhiran `_test`.
- Build aset sebelum pengujian.

~~~sh
php artisan config:clear
vendor/bin/phpunit
vendor/bin/pint --test app database routes tests
vendor/bin/phpstan analyse --memory-limit=512M
composer audit --locked
npm audit
php artisan route:list -v
~~~

## Rilis

**Artefak rilis**

- Paket sumber memuat [Dockerfile](../Dockerfile), [Compose](../compose.yaml), [contoh konfigurasi](../docker/compose.env.example) dan [prosedur operasi](DEVOPS.md).
- Build menghasilkan aset web dan dependensi PHP.
- Sertifikat, kunci aplikasi, sandi dan konfigurasi setiap perangkat disediakan secara privat.

**Checklist sebelum publikasi**

- Sebelum membuka akses publik, tim DevOps perlu membuktikan rotasi kredensial historis, kesiapan jaringan dan TLS, pengiriman email, pemantauan serta [pemulihan lintas host](DEVOPS.md#5-backup-terpisah-alarm-dan-rollback).
- Penjadwal backup Windows milik demo sudah dihentikan.
- Jadwal baru merupakan bagian dari penyiapan server.
