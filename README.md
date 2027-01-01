# Intercropping · Pemantauan kebun

Pantau tujuh parameter lingkungan, bandingkan tren antarwaktu, lalu unduh histori untuk satu petak. **ESP32 mengendalikan relay secara lokal.** Web menampilkan laporan terakhir beserta waktu ukurnya. Saat data terlambat, kondisi pompa di lapangan belum dapat dipastikan.

[Panduan pengguna](MANUAL_BOOK.md) · [Kontrak data dan MQTT](DOCUMENTATION.md) · [Docker untuk VPS](docs/DEVOPS.md) · [Instalasi lokal](#instalasi-dari-checkout-bersih) · [Pemeriksaan](#pemeriksaan)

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

## Instalasi dari checkout bersih

Gunakan PHP 8.3 atau 8.4 dengan PDO MySQL, PDO SQLite untuk worker MQTT, mbstring, XML, GD, ZIP, intl dan ekstensi yang disyaratkan Composer. Gunakan Composer 2, Node 22.12 atau lebih baru, MySQL 8.4, SMTP dan broker MQTT. Di Windows gunakan `Copy-Item .env.example .env` hanya di folder baru yang belum memiliki .env. Di Linux gunakan `cp -n .env.example .env`. Jangan gunakan file .env, sesi, log atau vendor dari snapshot lama.

1. Buat database dan pengguna MySQL khusus. Isi `DB_*`, `APP_URL`, `MAIL_*`, `MQTT_*` di lingkungan lokal. Untuk pemulihan selama worker berhenti, atur sesi persisten dan antrean broker sesuai [dokumentasi MQTT](DOCUMENTATION.md#mqtt).
2. Jalankan perintah berikut dari akar checkout. Pembuatan kunci hanya untuk instalasi baru. Pada upgrade gunakan prosedur rotasi kunci terencana jika ada paparan.

~~~sh
composer install --prefer-dist --no-interaction
composer check-platform-reqs
php artisan key:generate
npm ci
npm run build
php artisan migrate
php artisan admin:create pengelola operator@example.test
~~~

3. Gunakan email yang bisa diakses saat menjalankan perintah admin. Masukkan kata sandi dua kali melalui prompt tersembunyi. Jalankan di dua terminal terpisah untuk pengembangan.

~~~sh
php artisan serve --host=127.0.0.1 --port=8000
php artisan mqtt:subscribe
~~~

4. Masuk dengan nama pengguna dan buka tautan verifikasi di browser yang sama. Ikuti [panduan pengguna](MANUAL_BOOK.md). Gunakan SMTP penampung lokal untuk pengembangan. Akun lama tanpa alamat email harus melengkapi profil.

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

Perintah berikut menggunakan alat dalam repo. Pengujian browser lintas mesin, simulasi firmware dan latihan pemulihan memakai perangkat QA terpisah.

Buat database khusus `intercropping_test` dan berikan akun pengujian akses hanya ke database tersebut. Siapkan .env.testing dengan APP_ENV=testing, kunci baru dan koneksi khusus. Jalankan tanpa cache konfigurasi produksi. PHPUnit mereset skema uji. Nama database harus berakhiran `_test`. Build aset sebelum pengujian.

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

Untuk VPS, ikuti [panduan Docker dan operasional](docs/DEVOPS.md). Satu image menjalankan web, worker MQTT dan migrasi sebagai proses terpisah. MySQL hanya tersedia di jaringan privat Compose. Siapkan SMTP dan broker TLS terpisah. Paket ini tidak memerlukan folder demo dari laptop.

Gunakan checkout baru dari commit yang diverifikasi. Jangan gunakan riwayat lama sebagai paket distribusi. Document root harus mengarah ke public. Atur APP_ENV=production, APP_DEBUG=false, HTTPS, SESSION_SECURE_COOKIE=true, SMTP asli dan MQTT TLS. Rotasi seluruh rahasia yang pernah terekspos sebelum rilis. Pisahkan proses web dari satu worker MQTT yang diawasi pengelola proses. Cadangkan database dan lakukan uji restore sebelum migrasi. Rollback skema saja menghilangkan metadata baru.
