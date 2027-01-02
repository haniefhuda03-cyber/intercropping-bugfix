# Intercropping di VPS dengan Docker Compose

<p align="left"><img src="readme-assets/icon-book.png" width="24" alt="" /> <strong>Runbook Docker Compose: staging, keamanan, backup, pemulihan, dan kesiapan produksi.</strong></p>

[README](../README.md) · [Instalasi](SETUP.md) · [Kontrak telemetri](../DOCUMENTATION.md) · [Manual admin](../MANUAL_BOOK.md#mengelola-akses-sebagai-admin)

**Daftar isi**

[Batas paket](#batas-paket) · [Instalasi pertama di staging](#instalasi-pertama-di-staging) · [1. Persiapan dan penanggung jawab](#1-persiapan-dan-penanggung-jawab) · [2. Arsitektur dan kontrol akses](#2-arsitektur-dan-kontrol-akses) · [3. Rotasi kredensial](#3-rotasi-kredensial) · [4. Sinkronisasi ESP32 dan broker](#4-sinkronisasi-esp32-dan-broker) · [5. Backup terpisah, alarm dan rollback](#5-backup-terpisah-alarm-dan-rollback) · [6. Keputusan go-live](#6-keputusan-go-live)

---

### Ringkasan paket

- Paket ini untuk satu host Linux.
- Satu image Laravel 13 berisi PHP 8.3, Apache dan aset Vite.
- Compose menjalankan web HTTPS, satu worker MQTT dan MySQL 8.4.
- Migrasi menggunakan image yang sama melalui proses sekali jalan.
- **Tim DevOps menyediakan domain, sertifikat, SMTP, broker MQTT, backup dan pemantauan.**
- Tidak ada akun admin bawaan.

> [!IMPORTANT]
> Konfigurasi ini belum dipasang di VPS. Lengkapi checklist go-live sebelum publikasi.

## Batas paket

| Layanan | Cara menjalankan | Ketergantungan dan data |
| --- | --- | --- |
| `db` | MySQL 8.4, jaringan privat | Volume `mysql` dan [inisialisasi akun](../docker/db-init.sh) saat volume kosong |
| `migrate` | Proses sekali jalan dengan akun migrasi | MySQL sehat, kunci aplikasi dan sandi migrasi |
| `web` | Apache HTTPS pada port internal 8443 | Volume `sessions` dan `cache`, sertifikat web dan SMTP eksternal |
| `worker` | Satu subscriber MQTT per prefix | Volume `inbox` untuk SQLite, `cache` bersama web, akun pembaca dan CA broker |

**Berkas dan batas penggunaan**

- Berkas acuan adalah [Compose](../compose.yaml), [Dockerfile](../Dockerfile), [skrip startup](../docker/start.sh) dan [pemeriksaan kesehatan](../docker/check.php).
- Container tidak memerlukan kode sumber yang dipasang dari laptop.
- File `.env` pengembangan, folder QA, database demo dan penjadwal Windows tidak digunakan oleh paket VPS.
- Tim perlu menyiapkan penjadwal backup dan penerima alarm sendiri.

## Instalasi pertama di staging

**Prasyarat staging**

- Gunakan Git, OpenSSL, Docker Engine Linux dan plugin Docker Compose v2 yang mendukung `--wait`.
- Pengujian paket menggunakan Linux amd64 di Docker Desktop.
- Jalankan dari akar checkout bersih pada commit yang telah disetujui.
- Pastikan tidak ada variabel shell yang menimpa file konfigurasi.
- Ganti nama proyek untuk tiap lingkungan dan pertahankan nama itu saat upgrade.

~~~sh
git rev-parse HEAD
docker compose version
sh docker/init.sh
~~~

**Konfigurasi privat**

- Skrip [init.sh](../docker/init.sh) membuat `.deploy/deploy.env`, `app_key`, `root_password`, `migration_password` dan `db_password` di direktori privat yang sama.
- Skrip menolak menimpa `.deploy`.
- Simpan salinan kunci aplikasi dan tiga sandi MySQL yang dihasilkan ke brankas.
- Jangan jalankan ulang saat upgrade.
- Jangan sertakan direktori ini di Git, arsip distribusi atau konteks build.

1. Edit `.deploy/deploy.env` dari [contoh](../docker/compose.env.example).
   - Tentukan `APP_IMAGE` dengan tag unik per rilis, `WEB_HOST` berupa DNS tanpa skema atau port, serta `WEB_PORT` sesuai port HTTPS yang dilihat browser.
   - Default bind `127.0.0.1:8443` hanya untuk host lokal.
   - Untuk layanan langsung melalui 443, atur alamat antarmuka yang disetujui di `WEB_BIND` dan `WEB_PORT=443` setelah firewall siap.
   - Jika memakai proxy, teruskan HTTPS dan Host asli, verifikasi sertifikat upstream dan uji URL bertanda tangan sebelum membuka trafik.
   - `WEB_PORT` menentukan port host sekaligus URL publik.
   - Untuk proxy dan aplikasi pada host yang sama, hindari benturan alamat dan port.
   - Jika port publik berbeda dari port upstream, sesuaikan pemetaan Compose dan uji kembali URL yang dihasilkan.
2. Isi `SMTP_HOST`, `SMTP_USER`, `SMTP_FROM` untuk SMTP TLS port 465. Isi `BROKER_HOST`, `BROKER_USER` dan `BROKER_PREFIX` sesuai ACL pada broker TLS port 8883. Prefix hanya huruf kecil ASCII, angka, garis bawah atau tanda hubung, maksimal 32 karakter.
3. Sediakan file berikut dari brankas dalam `.deploy/`. Gunakan satu baris tanpa BOM atau CR untuk setiap sandi. Gunakan salinan khusus deployment dan jangan ubah izin file asli milik sistem sertifikat.

| File | Isi |
| --- | --- |
| `fullchain.pem` dan `key.pem` | Sertifikat web beserta rantai perantara dan kunci privat yang cocok untuk `WEB_HOST` |
| `smtp_password` | Sandi SMTP khusus aplikasi |
| `mqtt_password` dan `mqtt_ca.pem` | Sandi akun pembaca serta CA broker dalam format PEM |

**Izin file rahasia**

- [Compose secrets](https://docs.docker.com/compose/how-tos/use-secrets/) memakai bind mount untuk sumber file.
- Direktori induk 0700 wajib tetap privat di host.
- File di dalamnya perlu terbaca oleh UID proses container yang berbeda.
- Gunakan host khusus dan batasi akses Docker.
- Contoh perintah berikut berlaku hanya untuk direktori privat hasil inisialisasi di atas.

~~~bash
chmod 0700 .deploy
chmod 0600 .deploy/deploy.env
chmod 0444 .deploy/{fullchain.pem,key.pem,smtp_password,mqtt_password,mqtt_ca.pem}
~~~

**Menjalankan layanan**

- Jalankan blok berikut dalam Bash.
- Fungsi `dc` berlaku dalam sesi shell ini.
- [Compose menunggu healthcheck database](https://docs.docker.com/compose/how-tos/startup-order/).
- Akun migrasi memiliki hak skema, sedangkan akun web dan worker hanya bisa membaca dan menulis baris.
- Inisialisasi akun hanya berlangsung pada volume MySQL baru.

~~~bash
set -e
PROJECT=intercropping-staging
dc() { docker compose --env-file .deploy/deploy.env -p "$PROJECT" "$@"; }
dc --profile ops config --quiet
dc build web
dc up -d --wait db
dc run --rm --pull never migrate
dc up -d --no-build --wait web worker
dc ps
dc exec web php artisan migrate:status
~~~

**Membuat admin pertama**

- Hentikan proses pada kesalahan pertama.
- Di terminal baru, tetapkan kembali `PROJECT` dan fungsi `dc` dengan nama proyek yang sama.
- Buat admin pertama hanya untuk instalasi kosong.
- Ganti alamat contoh dengan kotak surat yang bisa diakses, lalu ketik sandi unik secara interaktif.

~~~bash
dc exec web php artisan admin:create pengelola operator@example.test
~~~

**Verifikasi akun**

- Verifikasi email dalam sesi login yang sama.
- Jika pengiriman gagal, akun bisa sudah tersimpan.
- Perbaiki SMTP dan gunakan kirim ulang.
- Registrasi terbuka dan izin perangkat hanya diberikan admin.

### Penerimaan instalasi

1. Periksa `dc ps`. Pastikan `db`, `web` dan `worker` sehat. Periksa `dc exec web php artisan migrate:status`. Semua migrasi aplikasi harus sudah dijalankan.
2. Gunakan browser dengan sertifikat tepercaya. Coba akses `/dashboard` sebagai tamu, lalu periksa `/api/sensors` tanpa sesi. Hasil yang diharapkan adalah pengalihan ke halaman masuk dan HTTP 401 pada API.
3. Verifikasi email admin melalui domain staging. Buat dua perangkat dan dua pengguna biasa terverifikasi. Berikan masing-masing satu perangkat berbeda. Pastikan daftar, histori, status dan ekspor hanya dapat diakses oleh pemilik izin. Uji ulang sesudah pencabutan.
4. Cocokkan contoh [payload v2](../DOCUMENTATION.md#mqtt) dengan prefix aktual.
   - Bila `BROKER_PREFIX=garden` dan kode `plot-a`, gunakan `garden/plot-a/telemetry`.
   - Kirim dengan waktu UTC saat ini dan ID unik.
   - Periksa nilai serta waktu di Ringkasan dan Histori.
   - Kirim ulang ID yang sama dan pastikan jumlah baris tidak bertambah.
5. Di staging, hentikan worker selama 15 menit sementara broker tetap menerima telemetri.
   - Setelah worker kembali, bandingkan semua ID yang diterima broker dengan isi MySQL.
   - Catat pesan hilang, duplikat, lama pemulihan dan batas antrean.
   - Jangan menjalankan dua subscriber dengan ID yang sama.

### Diagnosis cepat

| Gejala | Pemeriksaan pertama |
| --- | --- |
| `db` tidak sehat saat instalasi baru | Periksa log inisialisasi, izin file rahasia, format baris dan keadaan volume. Lindungi data sebelum tindakan perbaikan. |
| `Run the migration service first` | Periksa nama proyek, image dan database. Setelah memastikan backup tersedia untuk instalasi lama, jalankan proses `migrate` satu kali. |
| `HTTPS login unavailable` atau HTTP 400 | Periksa DNS, `WEB_HOST`, port, Host dari proxy, tanggal berlaku sertifikat dan rantainya. |
| `Broker disconnected` | Periksa host, CA, port 8883, kredensial pembaca dan ACL. Heartbeat berlaku delapan detik. |
| `Telemetry backlog` | Pemeriksaan worker gagal pada 20 pesan tertunda atau lebih. Periksa MySQL, kapasitas disk dan antrean sebelum restart. Jangan hapus volume `inbox`. |
| Worker sehat, satu petak kosong | Cocokkan prefix, kode perangkat, topik, ID dalam payload, jam perangkat dan log penolakan. |
| Email tidak sampai | Periksa SMTP, pengirim, port dan log. Gunakan kirim ulang dari akun yang sudah tersimpan. |

### Verifikasi dan pembaruan

- Ulangi pemeriksaan fungsi dan pastikan data tetap tersedia setelah penggantian container.
- Jika gagal, periksa `dc logs --tail 40 web worker db` secara privat.
  - Periksa rantai TLS, DNS, akses secret, konektivitas dan migrasi.
  - Healthcheck web menguji login HTTPS internal, manifest dan DB.
  - Worker memeriksa heartbeat, antrean SQLite dan DB.
  - Status tidak sehat perlu alarm eksternal.
  - Jangan mengandalkan restart otomatis untuk status ini.
- Untuk staging dan produksi yang identik, bangun sekali di CI tepercaya dengan tag unik, pindai image, unggah ke registry privat dan catat digest.
  - Tetapkan `APP_IMAGE` ke `registry/path@sha256:…` pada host tujuan dan jalankan `dc pull web` sebagai pengganti `dc build web`.
  - Pastikan arsitektur sesuai.
  - Lockfile dan digest image dasar mengurangi variasi, tetapi paket sistem yang diunduh saat build dapat berubah.
- Saat upgrade, catat digest lama, hentikan trafik tulis lalu `dc stop web worker`.
  - Ikuti prosedur backup dan uji restore di bawah sebelum migrasi.
  - Pertahankan `.deploy` dan volume `mysql`, `inbox`, `sessions` serta `cache`.
  - Jangan gunakan `down -v`.
  - Jalankan migrasi sekali, hidupkan web dan worker dengan `--no-build --wait`, verifikasi sebelum mengalihkan trafik.
  - Hindari menjalankan dua worker dengan prefix sama.
- Ganti sertifikat sebelum kedaluwarsa dan buat ulang web dengan `dc up -d --no-build --force-recreate --wait web`.
  - Lakukan hal serupa untuk worker bila kredensial broker berubah.
  - Perubahan sandi DB perlu diselaraskan di MySQL dan brankas.
  - Mengganti file saja tidak mengubah akun pada volume lama.

## 1. Persiapan dan penanggung jawab

| Pemilik | Siapkan sebelum staging | Kriteria kelulusan |
| --- | --- | --- |
| Pemilik layanan | Domain web dan broker, penanggung jawab insiden, anggaran, keputusan RPO dan RTO | Nama layanan dan orang yang mendapat alarm disetujui. |
| Pemilik kredensial | Brankas terpisah untuk staging dan produksi, akses per orang, inventaris historis SEC-01 | Setiap kunci lama dicabut atau ada bukti tidak pernah aktif. Sesi, token, fork serta log penyedia diperiksa. |
| DevOps | VPS, DNS, sertifikat, firewall cloud dan host, pencatatan akses, penyimpanan backup independen | Hanya layanan yang disetujui bisa diakses dari jaringan yang benar. Kanal pemulihan admin tersedia. |
| Aplikasi dan IoT | Paket rilis, perangkat uji per identitas, SMTP transaksional dan broker TLS | Verifikasi email, login, hak perangkat dan telemetri lolos di staging. |
| DBA dan petugas siaga | Host pemulihan kosong, target kehilangan data dan waktu pulih, penerima alarm | Uji pemulihan dan rollback selesai dengan durasi, selisih data serta bukti penerimaan alarm. |

**Target RPO dan RTO**

- Usulan awal untuk dibahas adalah RPO database 24 jam dan RTO 2 jam.
- RPO adalah banyaknya waktu data yang boleh hilang.
- RTO adalah batas waktu layanan boleh tidak tersedia.
- Jika perlu RPO lebih pendek, gunakan binlog MySQL yang disalin ke lokasi independen dan latih pemulihan ke titik waktu tertentu.
- Target MQTT yang sudah disetujui berbeda, yaitu 15 menit worker berhenti tanpa kehilangan pesan yang telah diterima broker dalam skenario uji.

## 2. Arsitektur dan kontrol akses

**Topologi staging**

- Gunakan staging terpisah dengan data sintetis.
- Apache hanya melayani direktori `public/` di port internal 8443.
- Batas awal 12 proses web dengan tiga slot monitor dapat disesuaikan setelah uji beban.
- Cache bersama dan sesi memakai volume lokal.
- Uji kembali strategi lock dan penyimpanan bersama sebelum menambah replika atau host.

| Layanan | Akses yang diharapkan |
| --- | --- |
| Web | Publik 443/TCP. Port 80 hanya jika diperlukan untuk redirect HTTPS atau validasi sertifikat. Batasi Host ke domain final, teruskan skema HTTPS dengan benar. Document root hanya `public/`. |
| SSH | Hanya dari VPN atau IP manajemen. Gunakan akun individu dan key. Uji sesi kedua serta konsol pemulihan sebelum menutup login password dan root. |
| MQTT | 8883/TCP dari jalur yang diperlukan perangkat. Validasi CA dan nama host. Tidak ada listener anonim, 1883 publik atau akses tulis silang. |
| MySQL, Redis jika dipakai, Mailpit, metrik | Privat tanpa publikasi port host. Mailpit hanya untuk pengujian. Jangan membuka Docker API ke internet. |

**Firewall dan proteksi host**

- Terapkan kebijakan masuk default-deny pada firewall cloud dan host untuk IPv4 dan IPv6.
- Audit aturan forwarding sesuai backend Docker dan periksa listener aktual.
- Sesuaikan dengan [panduan Docker tentang UFW](https://docs.docker.com/engine/network/packet-filtering-firewalls/).
- Gunakan patch terjadwal, log terotasi, pembatasan CPU dan RAM serta pengguna proses tanpa hak root.
- Uji batas permintaan di proxy tanpa mengganggu streaming, ekspor atau verifikasi email.
- Jika memakai WAF, tinjau false positive di staging.
- Jangan mencatat URL lengkap tautan reset, cookie, kata sandi atau isi file konfigurasi.

### Browser, sesi dan pencarian

- Frontend dan API berbagi origin.
  - CORS tidak memberikan izin ke situs lain.
  - Pertahankan verifikasi CSRF pada formulir dan pemeriksaan pengguna, email serta izin perangkat di server.
  - Uji permintaan lintas origin termasuk preflight dan pastikan respons tidak mengizinkan kredensial lintas situs.
- Di Compose, cookie sesi `__Host-intercropping` memakai Secure, HttpOnly, Path=/, SameSite=Lax dan tidak menetapkan Domain.
  - Laravel mengenkripsi isi sesi produksi di volume lokal.
  - Saat beralih dari sesi lama, rencanakan login ulang dan singkirkan sesi lama sesuai kebijakan retensi.
  - Form mengirim token CSRF langsung tanpa cookie XSRF yang dapat dibaca JavaScript.
- `localStorage` hanya untuk preferensi tampilan dan aksesibilitas.
  - `sessionStorage` hanya untuk penanda animasi pembuka.
  - Jangan menyimpan token, data sensor, kredensial atau informasi profil di keduanya.
  - Periksa kembali sesudah login dan logout sesuai [panduan penyimpanan browser OWASP](https://cheatsheetseries.owasp.org/cheatsheets/HTML5_Security_Cheat_Sheet.html).
- Laravel menetapkan CSP, pembatasan kamera, mikrofon dan lokasi, larangan framing, `no-referrer` dan `no-store`.
  - CSP masih mengizinkan gaya inline untuk UI.
  - Apache mengirim HSTS satu hari.
  - Uji header dari sisi publik sesudah memasang proxy.
  - Lindungi staging dengan kontrol akses jaringan.
- Beranda memiliki deskripsi dan URL kanonis.
  - Respons Laravel lain menggunakan `X-Robots-Tag: noindex, nofollow`.
  - [Google perlu dapat membaca header tersebut](https://developers.google.com/search/docs/crawling-indexing/block-indexing).
  - Akses data tetap ditentukan oleh otorisasi.
  - Setelah DNS dan HTTPS aktif, periksa URL publik final, redirect dan indeks di Search Console.

## 3. Rotasi kredensial

**Rotasi dan pencabutan**

- Buat rahasia baru di brankas.
- Untuk instalasi baru, buat APP_KEY sekali, simpan dan cadangkan secara terpisah.
- Jangan regenerasi setiap deploy.
- Untuk instalasi lama, inventarisasi ciphertext dahulu dan siapkan migrasi.
- Kunci terpapar tidak boleh dibiarkan sebagai kunci cadangan aktif.
- Putus sesi, reset remember token, token API dan tautan reset sesuai dampak.
- Buktikan pencabutan di sistem asal.
- Lihat [OWASP Secrets Management](https://cheatsheetseries.owasp.org/cheatsheets/Secrets_Management_Cheat_Sheet.html).

## 4. Sinkronisasi ESP32 dan broker

| Konfigurasi firmware | Padanan layanan |
| --- | --- |
| WIFI_SSID dan WIFI_PASSWORD | Diberikan oleh pengelola jaringan IoT. Perubahan harus diterapkan pada jaringan dan perangkat terkait. |
| MQTT_HOST dan MQTT_ROOT_CA | Host DNS harus cocok dengan sertifikat broker. Gunakan CA PEM untuk verifikasi, tanpa private key. Worker memakai MQTT_CA_FILE. Pastikan sinkronisasi waktu ESP32 berjalan sebelum koneksi. |
| DEVICE_ID dan MQTT_PREFIX | DEVICE_ID harus sama dengan kode yang didaftarkan admin. Prefix harus sama dengan worker. Satu perangkat mengirim ke `<prefix>/<device_id>/telemetry`. |
| MQTT_USERNAME dan MQTT_PASSWORD | Identitas unik untuk tiap perangkat dengan hak tulis hanya ke topiknya sendiri. Akun worker berbeda dan hanya membaca `<prefix>/+/telemetry`. |

**Identitas dan rotasi perangkat**

- Buat `secrets.h` privat per perangkat dari `secrets.example.h` di lokasi build terlindungi.
- Jangan menyertakan header atau firmware yang sudah memuat rahasia ke Git.
- Saat rotasi, siapkan identitas pengganti, uji koneksi yang benar, cabut identitas lama, putus sesi lama dan periksa ACL kembali.
- Jika ada risiko penyalahgunaan, cabut akses terpapar segera.
- Jangan mengubah polaritas, alur sensor atau ambang BH1750.
- ON di atas 1.050 lux, OFF di bawah 950 lux, kedua batas mempertahankan status sebelumnya sesuai logika sensor valid.

**Kapasitas antrean broker**

- Gunakan sesi persisten, `queue_qos0_messages true`, `persistence true`, volume persisten, dan `retain_available false` pada broker khusus yang kompatibel.
- Hitung batas antrean minimal dari jumlah perangkat × 900 detik ÷ interval kirim lalu tambah cadangan dan kapasitas byte.
- Contoh dua perangkat setiap lima detik menghasilkan 360 pesan.
- Uji batas 500 pesan sebelum menyetujuinya.
- Latihan lokal 180 pesan mencakup satu perangkat.
- Kehilangan jaringan sebelum broker menerima pesan dan kegagalan mendadak host tetap perlu pengujian tersendiri.

## 5. Backup terpisah, alarm dan rollback

**Lokasi dan akses backup**

- **Penyimpanan terpisah** berarti arsip tetap dapat dipulihkan ketika VPS asal hilang.
- Gunakan object storage privat yang mendukung S3 di akun atau lokasi kegagalan berbeda.
- Alternatifnya server backup khusus.
- Simpan kunci pemulihan di brankas terpisah dengan akses darurat yang sudah diuji.
- Pilih satu penyedia setelah biaya dan lokasi data disetujui.

- Usulan jadwal awal pukul 02.00 WIB setiap hari beserta backup tambahan sebelum migrasi.
  - Simpan 14 harian, empat mingguan, tiga bulanan sesuai persetujuan pemilik.
  - Pisahkan izin menulis dari menghapus.
  - Aktifkan versi atau masa simpan terkunci dan uji kompatibilitas dengan alat backup.
- Backup logis konsisten untuk seluruh tabel InnoDB saat tidak ada DDL.
  - Sertakan trigger, routines dan events.
  - Gunakan job backup khusus yang memiliki klien MySQL dan akses jaringan privat ke host `db`, serta jalur keluar ke penyimpanan terpisah.
  - Siapkan akun backup dengan hak minimum dan isi host di file opsi.
  - Compose ini tidak menjadwalkan backup otomatis.
  - Contoh pola [restic dengan pemeriksaan exit code](https://restic.readthedocs.io/en/stable/040_backup.html) di bawah memakai berkas opsi MySQL privat yang hanya dapat dibaca pengguna backup.
  - Siapkan repositori terenkripsi dan autentikasi restic terlebih dahulu.
  - Tes perintah pada staging dan validasi hasil ekspor sebelum menerapkan jadwal.

~~~sh
restic backup --stdin-filename intercropping.sql --stdin-from-command -- \
  mysqldump --defaults-extra-file=/run/secrets/backup.cnf --single-transaction \
  --quick --no-tablespaces --set-gtid-purged=OFF --routines --events --triggers intercropping
~~~

- Cadangkan konfigurasi, izin, sertifikat dan kunci sesuai prosedur brankas.
  - Snapshot antrean SQLite worker dan data broker secara konsisten setelah proses berhenti atau dengan mekanisme snapshot yang didukung.
  - Ekspor SQL tidak mencakup antrean tersebut.
  - Jangan menghapus backup terakhir yang berhasil ketika pekerjaan baru gagal.
- Setiap tujuh hari dan sebelum rilis besar, pulihkan ke host kosong di jaringan terisolasi.
  - Matikan SMTP keluar, publikasi MQTT dan job otomatis pada salinan.
  - Cocokkan checksum, jumlah baris, microseconds waktu sensor, ID pesan unik, audit dan perangkat milik dua pengguna.
  - Periksa ketertinggalan data serta waktu pemulihan termasuk pengalihan aplikasi.

**Jalur notifikasi**

- **Kanal alarm** adalah jalur notifikasi yang dipantau manusia.
- Saran awal menggunakan email tim siaga sebagai utama dan grup insiden privat sebagai cadangan.
- Gunakan pemeriksa eksternal agar VPS yang mati tetap memicu alarm.
- Cantumkan layanan, lingkungan, waktu WIB, dampak dan tautan prosedur, tanpa token atau payload.

| Usulan pemicu awal | Tindakan |
| --- | --- |
| HTTPS gagal dua kali setiap 60 detik, 5xx lebih dari 1% selama lima menit dengan minimal 100 permintaan, p95 baca di atas 500 ms selama lima menit | Periksa proxy, kapasitas PHP dan MySQL. Hentikan perluasan rilis. |
| Heartbeat worker hilang lebih dari 30 detik atau bacaan perangkat aktif terlambat lebih dari 60 detik | Periksa satu worker, TLS, ACL, broker, waktu sensor, dan perbedaan waktu ukur dengan waktu terima. Jangan menganggap pompa mati hanya karena jaringan putus. |
| Antrean bertambah tiga interval, pesan dibuang, SQLite gagal atau database gagal | Periksa ruang disk, hak tulis dan konektivitas. Lindungi antrean sebelum restart. |
| Backup gagal, umur backup lebih dari 26 jam, restore terakhir lebih dari delapan hari | Picu insiden backup. Verifikasi kapasitas, kunci dan salinan terakhir sebelum migrasi. |
| Disk melebihi 80% atau sertifikat tersisa 30 hari | Rencanakan kapasitas dan pembaruan. Eskalasi pada disk 90% atau sertifikat tujuh hari. |

**Latihan alarm**

- Uji alarm dengan gangguan terkontrol di staging.
- Rekam waktu deteksi, penerimaan, pengakuan dan pemulihan.
- Usulkan eskalasi setelah 10 menit tanpa pengakuan.
- Tidak ada notifikasi eksternal yang dikirim saat menulis panduan ini.

### Rollback insiden

**Tindakan awal insiden**

- Pemulihan dimulai dengan menghentikan trafik tulis dan worker, kemudian menyimpan kondisi terbaru dan antrean.
- Jika skema masih kompatibel, kembalikan artefak sebelumnya dan cache yang sesuai.
- Jika skema tidak kompatibel, pulihkan ke database baru.
- Verifikasi metadata dan hak akses sebelum mengalihkan koneksi.
- Rekonsiliasi transaksi baru, cabut token lama yang dapat muncul kembali, dan pastikan sandi sebelum rotasi tidak kembali berlaku.
- Hindari rollback skema buta.
- Jangan menghapus database asal sampai validasi selesai.

**Pemulihan image kompatibel**

- Jika skema masih kompatibel, kembalikan `APP_IMAGE` ke digest yang sebelumnya lulus verifikasi.
- Gunakan checkout dan konfigurasi yang sesuai dengan rilis tersebut.
- Setelah web dan worker versi baru berhenti dan backup terbaru aman, jalankan blok ini untuk image yang tersimpan di registry privat.

~~~bash
dc --profile ops config --quiet
dc pull web
dc up -d --no-deps --no-build --force-recreate --wait web worker
dc ps
~~~

**Validasi sebelum membuka trafik**

- Buka trafik kembali setelah memeriksa login, hak perangkat, data lama, masuknya pesan baru dan kondisi antrean.
- Bila skema tidak kompatibel, gunakan jalur pemulihan database baru di atas sebelum menjalankan aplikasi.
- Jangan mengandalkan `migrate:rollback` untuk mengembalikan data yang sudah berubah.

## 6. Keputusan go-live

**Bukti persetujuan rilis**

- Lampirkan bukti tersamarkan beserta waktu, pelaksana, SHA, hasil, pemilik perbaikan dan keputusan.
- Semua butir berikut wajib terkonfirmasi sebelum produksi.

- [ ] SEC-01 selesai di penyedia terkait. Tidak ada rahasia atau akun demo aktif pada layanan publik.
- [ ] Firewall cloud dan host, SSH, Docker, HTTPS, domain dan SMTP sudah diverifikasi di staging.
- [ ] Pengguna A tidak dapat mengakses data dan ekspor B. Registrasi, verifikasi email, reset sandi, profil dan otorisasi admin lulus.
- [ ] MQTT TLS menolak anonim dan topik silang. Worker pulih tanpa duplikasi pada target 15 menit sesuai kapasitas aktual.
- [ ] Regresi kandidat, audit dependensi, uji beban dan kapasitas target lulus di staging.
- [ ] Alarm diterima petugas, backup terpisah dipulihkan lintas host, RPO dan RTO disetujui, latihan rollback berhasil.
- [ ] Pemilik layanan menyetujui jendela perubahan dan pemantauan setelah rilis. Catat siapa yang berwenang membatalkan perubahan.
