# Intercropping

Aplikasi pemantauan lingkungan kebun menggunakan Laravel 13, Blade, Vite, Chart.js, MySQL dan satu pelanggan MQTT di server. Aplikasi ini hanya memantau penyiraman. ESP32 mengendalikan relay secara lokal.

## Instalasi dari checkout bersih

Gunakan PHP 8.3 dengan PDO MySQL, PDO SQLite untuk worker MQTT, mbstring, XML, GD, ZIP, intl dan ekstensi yang disyaratkan Composer. Gunakan Composer 2, Node 22.12 atau lebih baru, MySQL 8.4, SMTP dan broker MQTT. Di Windows gunakan `Copy-Item .env.example .env` hanya di folder baru yang belum memiliki .env. Di Linux gunakan `cp -n .env.example .env`. Jangan gunakan file .env, sesi, log atau vendor dari snapshot lama.

1. Buat database dan pengguna MySQL khusus. Isi `DB_*`, `APP_URL`, `MAIL_*`, `MQTT_*` di lingkungan lokal. Konfigurasi broker dijelaskan di [dokumentasi teknis](DOCUMENTATION.md).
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

## Pemeriksaan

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

Gunakan checkout baru dari commit yang diverifikasi. Jangan gunakan riwayat lama sebagai paket distribusi. Document root harus mengarah ke public. Atur APP_ENV=production, APP_DEBUG=false, HTTPS, SESSION_SECURE_COOKIE=true, SMTP asli dan MQTT TLS. Rotasi seluruh rahasia yang pernah terekspos sebelum rilis. Pisahkan proses web dari satu worker MQTT yang diawasi pengelola proses. Cadangkan database dan lakukan uji restore sebelum migrasi. Rollback skema saja menghilangkan metadata baru.
