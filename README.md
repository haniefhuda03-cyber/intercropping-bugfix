# Intercropping · Pemantauan kebun

Pantau tujuh parameter lingkungan, bandingkan tren antarwaktu, lalu unduh histori untuk satu petak. **ESP32 mengendalikan relay secara lokal.** Web menampilkan laporan terakhir beserta waktu ukurnya. Saat data terlambat, kondisi pompa di lapangan belum dapat dipastikan.

**Laravel 13 · PHP 8.3 · MySQL 8.4 · MQTT TLS · ESP32 · Docker Compose**

| Tujuan | Mulai di sini |
| --- | --- |
| Memantau kebun dan mengunduh data | [Panduan pengguna](MANUAL_BOOK.md) |
| Menambahkan perangkat atau memberi izin | [Panduan admin](MANUAL_BOOK.md#mengelola-akses-sebagai-admin) |
| Mengintegrasikan ESP32 dan aplikasi | [Kontrak data dan MQTT](DOCUMENTATION.md) |
| Mengembangkan web di laptop | [Instalasi lokal](#instalasi-dari-checkout-bersih) dan [pemeriksaan](#pemeriksaan) |
| Memasang web di VPS | [Panduan DevOps](docs/DEVOPS.md) dan [syarat sebelum produksi](docs/DEVOPS.md#6-keputusan-go-live) |

<table>
<tr><td width="78%" valign="top"><img src="docs/kebun-light.webp" alt="Ringkasan desktop dengan dua petak simulasi, tujuh kartu sensor, status relay dan grafik suhu" /></td>
<td width="22%" valign="top"><img src="docs/kebun-dark.webp" alt="Ringkasan ponsel bertema gelap dengan kartu dua kolom dan grafik di bawahnya" /></td></tr>
</table>

*Contoh data simulasi dalam tema terang dan gelap.*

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

Ketika sensor berfungsi normal, cahaya **di atas 1.050 lux** menyalakan relay dan **di bawah 950 lux** mematikannya. Di antara kedua batas, termasuk tepat pada batas, status sebelumnya dipertahankan. Lihat [penanganan kegagalan sensor](MANUAL_BOOK.md#bagaimana-penyiraman-bekerja) sebelum menafsirkan data.

Pendaftaran terbuka. Setelah verifikasi email, pengguna meminta izin untuk tiap perangkat kepada admin. Gunakan **Ringkasan** untuk melihat data terkini, **Penyiraman** untuk status relay, dan **Histori** untuk menyaring data dalam WIB. Ekspor Excel memuat maksimal 2.000 hasil terbaru. CSV mencakup seluruh hasil filter.

## Memilih cara instalasi

Unduh kode dari repositori dengan Git. Simpan identitas commit bersama catatan rilis.

~~~sh
git clone --branch main https://github.com/haniefhuda03-cyber/intercropping-bugfix.git intercropping
cd intercropping
git rev-parse HEAD
~~~

- **Server atau staging** — ikuti [instalasi Docker](docs/DEVOPS.md#instalasi-pertama-di-staging). Web dan worker memakai satu image. MySQL berada di jaringan privat. Siapkan DNS, sertifikat, SMTP serta broker MQTT sebelum menyalakan layanan. Konfigurasi host ada di `.deploy/`. Tidak ada akun atau data demo bawaan.
- **Pengembangan tanpa Docker** — ikuti bagian berikut dengan `.env` lokal. Gunakan database, pengirim email dan broker yang terpisah dari produksi.

## Instalasi dari checkout bersih

Gunakan PHP 8.3 atau 8.4 dengan PDO MySQL, PDO SQLite untuk worker MQTT, mbstring, XML, GD, ZIP, intl dan ekstensi yang disyaratkan Composer. Gunakan Composer 2, Node 22.12 atau lebih baru, MySQL 8.4, SMTP dan broker MQTT. Di Windows gunakan `Copy-Item .env.example .env` hanya di folder baru yang belum memiliki .env. Di Linux gunakan `cp -n .env.example .env`. Jangan gunakan file .env, sesi, log atau vendor dari snapshot lama.

1. Buat database dan pengguna MySQL khusus. Isi `DB_*`, `MAIL_*` dan `MQTT_*` di `.env`. Gunakan `APP_ENV=local` dan `APP_URL=http://127.0.0.1:8000` untuk perintah di bawah. Buka URL yang sama saat login dan verifikasi. Gunakan `SESSION_SECURE_COOKIE=false` hanya pada HTTP lokal. Siapkan SMTP penampung sebelum membuat admin. Untuk pemulihan selama worker berhenti, atur sesi persisten dan antrean broker sesuai [dokumentasi MQTT](DOCUMENTATION.md#mqtt).
2. Jalankan perintah berikut dari akar checkout. Ganti `operator@example.test` dengan alamat yang dapat menerima email pengujian. Pembuatan kunci hanya untuk instalasi baru. Pada upgrade gunakan prosedur rotasi kunci terencana jika ada paparan.

~~~sh
composer install --prefer-dist --no-interaction
composer check-platform-reqs
php artisan key:generate
npm ci
npm run build
php artisan migrate
php artisan admin:create pengelola operator@example.test
~~~

3. Saat pembuatan admin, ketik sandi unik dua kali melalui prompt tersembunyi. Setelah berhasil, jalankan satu perintah per terminal dari akar repo.

~~~sh
php artisan serve --host=127.0.0.1 --port=8000
php artisan mqtt:subscribe
~~~

4. Buka [web lokal](http://127.0.0.1:8000), masuk dengan nama pengguna `pengelola` dan buka tautan verifikasi di browser yang sama. Ikuti [panduan pengguna](MANUAL_BOOK.md). Gunakan SMTP penampung lokal untuk pengembangan. Akun lama tanpa alamat email harus melengkapi profil.

Dasbor dan status siram mendukung notifikasi langsung dari Laravel dengan pemeriksaan berkala sebagai cadangan. Sesuaikan [kapasitas proses PHP dan cache bersama](DOCUMENTATION.md#pembaruan-dasbor-dan-status-siram) sebelum mengaktifkannya di server.

## Menampilkan sampel pertama

1. Gunakan broker pengembangan yang terpisah. Di menu **Admin**, daftarkan perangkat berkode `plot-a`. Seeder bawaan tidak membuat akun atau data contoh.
2. Jalankan worker di atas. Dengan klien MQTT yang diberi izin publikasi khusus perangkat uji, kirim [contoh JSON v2](DOCUMENTATION.md#mqtt) ke `intercropping/plot-a/telemetry` tanpa retained. Sesuaikan prefix jika diubah, isi `measured_at` dengan waktu UTC sekarang, dan gunakan `message_id` unik untuk setiap sampel baru.
3. Buka **Ringkasan**, pilih perangkat dan tekan **Tampilkan**. Cocokkan nilai cahaya serta relay dengan pesan. Periksa waktu terima di Histori. Untuk mencoba sebagai pengguna biasa, berikan akses melalui admin.

| Jika terjadi | Periksa dahulu |
| --- | --- |
| Email verifikasi belum datang | SMTP, kotak masuk lokal, URL aplikasi dan tombol kirim ulang. Admin bisa sudah tersimpan meskipun email gagal. |
| Perangkat tidak muncul | Status verifikasi akun dan izin di panel admin. |
| Perangkat ada, data kosong | Worker, log koneksi broker, sertifikat CA, izin topik, kode perangkat dan keunikan ID pesan. |
| Aset atau manifest tidak ditemukan | Jalankan `npm ci` dan `npm run build` dari direktori yang memuat `vite.config.js`. |

## Pemeriksaan

Perintah berikut menggunakan alat dalam repo. Pengujian browser, simulasi firmware dan latihan pemulihan memerlukan lingkungan uji tersendiri. Skrip demo dan layanan pengujian lama sudah dipensiunkan.

Jalankan dari checkout pengembangan dengan dependensi dev. Buat database khusus `intercropping_test` dan berikan akun pengujian akses hanya ke database tersebut. Buat `.env.testing` dari `.env.example`, lalu tetapkan `APP_ENV=testing`, `DB_DATABASE=intercropping_test`, koneksi MySQL uji dan kunci tersendiri. Gunakan `php artisan key:generate --env=testing` hanya setelah memastikan berkas uji tersedia dan belum mempunyai kunci. Jalankan tanpa cache konfigurasi produksi. PHPUnit mereset skema uji. Nama database harus berakhiran `_test`. Build aset sebelum pengujian.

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

Paket sumber memuat [Dockerfile](Dockerfile), [Compose](compose.yaml), [contoh konfigurasi](docker/compose.env.example) dan [prosedur operasi](docs/DEVOPS.md). Build menghasilkan aset web dan dependensi PHP. Sertifikat, kunci aplikasi, sandi dan konfigurasi setiap perangkat disediakan secara privat.

Sebelum membuka akses publik, tim DevOps perlu membuktikan rotasi kredensial historis, kesiapan jaringan dan TLS, pengiriman email, pemantauan serta [pemulihan lintas host](docs/DEVOPS.md#5-backup-terpisah-alarm-dan-rollback). Penjadwal backup Windows milik demo sudah dihentikan. Jadwal baru merupakan bagian dari penyiapan server.
