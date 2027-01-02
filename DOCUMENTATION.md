# Desain dan kontrak data

<p align="left"><img src="docs/readme-assets/icon-book.png" width="24" alt="" /> <strong>Referensi teknis untuk pengembang: kontrak data, sesi, API, MQTT, dan firmware.</strong></p>

[README](README.md) · [Instalasi](docs/SETUP.md) · [Manual operator](MANUAL_BOOK.md) · [DevOps](docs/DEVOPS.md)

**Daftar isi**

[Alur satu bacaan](#alur-satu-bacaan) · [Akses](#akses) · [Navigasi dan pembaruan](#navigasi-dan-pembaruan) · [Pembacaan](#pembacaan) · [Pembaruan dasbor dan status siram](#pembaruan-dasbor-dan-status-siram) · [MQTT](#mqtt) · [Firmware](#firmware)

---

## Alur satu bacaan

<p align="center"><img src="docs/readme-assets/architecture.png" width="100%" alt="Sensor ke ESP32, MQTT, worker Laravel, MySQL, dan dasbor. Relay dikendalikan ESP32." /></p>

1. ESP32 membaca sensor, memperbarui pin relay secara lokal dan menerbitkan JSON melalui MQTT. [Firmware](intercropping.ino) menentukan ambang penyiraman.
2. [Worker](app/Console/Commands/MqttSubscribe.php) menerima pesan. Untuk v2, [antrean SQLite](app/Services/TelemetryInbox.php) menyimpan pesan sebelum pemrosesan ke MySQL.
3. [Telemetry](app/Services/Telemetry.php) memeriksa sumber, format, nilai dan perangkat terdaftar. Setelah transaksi tersimpan, penanda perangkat di cache diperbarui.
4. [Pengendali histori](app/Http/Controllers/HistoriController.php) mengambil data dari MySQL setelah [validasi permintaan dan hak perangkat](app/Http/Requests/SensorRequest.php).
   - Browser menyegarkan grafik lewat HTTP pada origin aplikasi.
   - Kredensial broker tetap di worker dan perangkat.

### Menyamakan identitas

| Konteks | Contoh | Makna |
| --- | --- | --- |
| Panel Admin dan firmware | `plot-a` | Kode unik di `devices.code` dan `DEVICE_ID` |
| Topik MQTT | `garden/plot-a/telemetry` | Prefix instalasi, kode dan akhiran tetap |
| Payload v2 | `"device_id": "plot-a"` | Kode yang harus sama dengan segmen topik |
| API web | `?device_id=2` | ID numerik dari `devices.id`, dicari lewat daftar perangkat yang boleh dilihat |
| Deduplikasi | `message_id=boot42-1` | Identitas sampel pada satu perangkat. Pertahankan saat mengirim ulang sampel yang sama. |

**Prefix per lingkungan**

- **Contoh prefix berbeda menurut jalur instalasi.** [Konfigurasi lokal](.env.example) memakai `MQTT_PREFIX=intercropping`.
- [Contoh Compose](docker/compose.env.example) memakai `BROKER_PREFIX=garden` yang diteruskan ke worker sebagai `MQTT_PREFIX`.
- Gunakan satu prefix yang sama pada firmware, worker dan ACL di setiap lingkungan.

## Akses

### Identitas dan izin perangkat

| Peran / kondisi | Hak dan mekanisme |
| --- | --- |
| Akun | Akun memiliki ID numerik. Pengguna masuk dengan nama pengguna dan browser menerima cookie sesi Laravel. |
| Registrasi | Registrasi publik tidak memberikan hak akses kebun. |
| Pengguna | Pengguna harus memverifikasi email dan memperoleh izin untuk setiap perangkat. |
| Admin | Admin terverifikasi dapat mengakses semua perangkat. Admin awal dibuat melalui Artisan. |
| Audit | Panel `/admin` mencatat pembuatan perangkat dan perubahan akses secara transaksional dalam `access_events`. |
| Pencabutan | Berlaku pada permintaan berikutnya. Data yang sudah diunduh tidak dapat ditarik kembali. |

**Rute dan panel administrasi**

- [Rute web](routes/web.php), [autentikasi](routes/auth.php) dan [API](routes/api.php) memakai sesi Laravel.
- Registrasi dan verifikasi email terpisah dari pemberian izin.
- Hanya akun non-admin yang sudah terverifikasi dapat menerima izin baru di panel.
- [Pengelola akses](app/Http/Controllers/DeviceAdminController.php) menampilkan 20 perangkat per halaman serta 20 aktivitas terakhir dalam UTC.

**Siklus sesi dan CSRF**

- Sesudah login, ID sesi diperbarui.
- Logout membatalkan sesi dan memperbarui token CSRF.
- Form Blade mengirim token melalui `_token`.
- Browser tidak memerlukan cookie `XSRF-TOKEN`.
- Lihat [konfigurasi browser dan sesi produksi](docs/DEVOPS.md#browser-sesi-dan-pencarian) sebelum memisahkan frontend atau mengubah domain.

## Navigasi dan pembaruan

**Navigasi same-origin**

- Laravel merender respons HTML lengkap, termasuk validasi, redirect dan izin.
- Untuk navigasi internal, browser mengambil HTML same-origin tanpa cache dan mengganti isi utama sambil mempertahankan preferensi tampilan.
- Navigasi yang lebih baru membatalkan GET sebelumnya.
- Formulir POST hanya dikirim sekali selama menunggu hasil.
- Unduhan, tautan eksternal, tab baru dan jangkar di halaman yang sama menggunakan perilaku khusus masing-masing.

**Pembersihan dan sinkronisasi antartab**

- Saat tampilan dilepas, browser membatalkan pengambilan data, menghentikan timer dan observer, serta membuang grafik.
- Tombol Kembali dan Maju meminta ulang halaman dari Laravel.
- Perubahan sesi melalui formulir memberi tahu tab lain yang mendukung BroadcastChannel agar memuat ulang.
- Browser memuat dokumen baru jika struktur atau versi aset berubah.
- Pembaruan nilai sensor di halaman aktif tetap memakai API.

## Pembacaan

**Persyaratan permintaan**

- Peramban menggunakan cookie sesi same-origin.
- Selain aliran notifikasi, API mengembalikan JSON, 401 untuk tamu, 403 untuk akun belum terverifikasi atau perangkat tanpa izin, 422 untuk parameter salah.
- Untuk semua jalur pembacaan dan ekspor, sertakan `device_id` numerik positif.
- Pencarian perangkat memakai `q` dan tidak memerlukan ID.
- Rute ekspor menggunakan sesi web.
- Untuk menerima kesalahan dalam JSON, sertakan `Accept: application/json`.

| Jalur GET | Isi |
| --- | --- |
| `/api/devices?q=plot` | Maksimal 15 perangkat yang diizinkan, dicari berdasarkan nama atau kode. `q` opsional, maksimal 100 karakter. |
| `/api/sensors` | Halaman histori berisi data, current_page, last_page dan total |
| `/api/sensors/latest` | Maksimal sepuluh bacaan terbaru, status koneksi dan stale |
| `/api/sensors/events` | Satu notifikasi SSE untuk memuat ulang data atau respons kosong |
| `/api/mqtt/status` | Status worker dan kesegaran data perangkat |
| `/relay-status` | Respons bacaan terbaru termasuk boolean relay |
| `/export-histori/100` | XLSX, jumlah 1–2.000, default 100 |
| `/export-histori/all` | CSV seluruh hasil filter melalui satu pembacaan MySQL tanpa buffer PDO |

Contoh pemeriksaan pada sesi yang sudah terverifikasi, untuk perangkat dengan ID internal 2.

~~~http
GET /api/sensors/latest?device_id=2 HTTP/1.1
Host: garden.example.test
Accept: application/json
~~~

Contoh respons bila worker tersambung dan perangkat belum memiliki sampel.

~~~json
{
  "data": [],
  "status": "connected",
  "received_at": null,
  "age_seconds": null,
  "stale": true,
  "measurement_status": "unknown"
}
~~~

### Kesalahan dan batas permintaan

| HTTP | Arti / tindakan |
| --- | --- |
| 401 | Belum login |
| 403 | Akun belum terverifikasi, perangkat tanpa izin atau tidak ditemukan, atau konteks monitor telah berubah |
| 419 | Sesi atau token formulir biasanya perlu diperbarui |
| 422 | Parameter salah |
| 429 | Hentikan pengulangan otomatis dan tunggu sesuai `Retry-After` |

[Batas API](app/Providers/RouteServiceProvider.php): **180 permintaan/menit**. Jalur unduhan: **5 permintaan/menit**.

**Kontrak status**

Endpoint status MQTT, latest dan relay-status menggunakan aturan yang sama untuk lima field di tingkat atas respons.

| Field | Makna |
|---|---|
| status | connected bila heartbeat worker masih berlaku, disconnected bila tidak. Berlaku untuk seluruh worker. |
| received_at | Waktu terima server dalam UTC ISO 8601 hingga mikrodetik, atau null bila hasil kosong. |
| age_seconds | Detik penuh sejak penerimaan, minimal nol jika jam mundur, atau null bila hasil kosong. |
| stale | true bila hasil kosong atau waktu terima sudah lewat 20 detik. Tepat 20 detik masih segar. |
| measurement_status | Waktu ukur menurut jam server. `unknown` bila tidak ada, `delayed` bila lebih dari 20 detik lalu, `future` bila lebih dari 20 detik di depan, dan `fresh` untuk rentang lainnya. |

**Cara membaca umur data**

- Umur mengikuti bacaan terbaru untuk perangkat dan filter aktif.
- Gunakan tanpa filter tanggal untuk kondisi terkini.
- Stale dihitung sebelum pembulatan sehingga age_seconds 20 dapat disertai stale true.
- Pengukuran lama yang baru tiba bisa tampak segar menurut waktu terima.
- Periksa measured_at pada data latest untuk waktu ukur bila tersedia.
- Heartbeat tidak menjamin semua perangkat tersambung, database sehat atau relay fisik sesuai laporan.

**Pagination, filter, dan ekspor**

- Gunakan `page` 1–10.000.000 dan `per_page` 1–100, default 30.
- Filter date berbentuk YYYY-MM-DD.
- Tambahkan pasangan start_time dan end_time berbentuk HH:mm pada hari yang sama.
- Menit akhir termasuk.
- Contoh `/api/sensors?device_id=2&date=2026-01-02&start_time=00:00&end_time=00:30&per_page=10`.
- Penyimpanan UTC, tampilan WIB.
- Filter dan pengurutan menggunakan waktu terima, kemudian ID.
- XLSX dan CSV menerapkan filter yang sama untuk seluruh hasil hingga batas format.
- Tidak ada endpoint tulis sensor dari browser.

**Konsistensi halaman histori**

- Halaman histori setelah halaman pertama memilih ID terurut dari indeks perangkat, waktu dan ID sebelum mengambil kolom bacaan.
- Total tetap dihitung untuk navigasi bernomor.
- Setiap permintaan halaman membaca data saat itu, sehingga sisipan baru dapat menggeser batas halaman berikutnya.

**Streaming CSV**

- CSV membaca hasil satu SELECT konsisten pada InnoDB.
- Sisipan yang terjadi setelah pembacaan dimulai tidak ikut dalam unduhan tersebut.
- Jangan menjalankan query tambahan pada koneksi yang sama selama cursor aktif.
- Opsi buffer PDO dipulihkan sesudah streaming.
- Klien lambat dapat memperpanjang pemakaian koneksi.
- Unduh ulang jika koneksi terputus.
- Hak diperiksa saat permintaan dimulai.
- Pencabutan hak tidak menarik kembali data yang sudah diterima.

## Pembaruan dasbor dan status siram

**Header konteks**

- Halaman monitor membawa penanda sesi di atribut `data-context`.
- Sertakan sebagai `X-Monitor-Context` pada `latest` untuk memperoleh versi ketika streaming aktif.
- Header konteks wajib pada `events`.
- Permintaan tanpa konteks di sana mendapat `403`.

**Siklus notifikasi SSE**

- Setelah data tersimpan, worker mengganti penanda perangkat di cache.
- Dasbor dan status siram menerima `X-Monitor-Version` dari `latest`, lalu mengirim versi dan `X-Monitor-Context` ke `events`.
- Saat versi atau status heartbeat berubah, server mengirim satu pesan `data: refresh` dan menutup koneksi.
- Peramban membaca ulang `latest` dengan pemeriksaan sesi dan izin perangkat.
- Pesan ini tidak berisi nilai sensor dan tidak mengendalikan relay.
- Histori tetap mengikuti filter pengguna.

**Kapasitas proses dan fallback**

- Setiap aliran menahan satu proses PHP hingga sekitar 4,5 detik.
- Gunakan cache bersama yang mendukung lock antarproses untuk web dan worker MQTT.
- Sesuaikan `MONITOR_LIVE_SLOTS` (default 3) di bawah kapasitas proses PHP agar permintaan biasa tetap terlayani.
- Nilai 0 mematikan aliran.
- Server bawaan PHP menyisakan minimal dua pekerja dan otomatis memakai polling pada satu proses.
- Saat slot penuh (204), notifikasi terputus, atau proxy tidak mendukung aliran, tab aktif tetap memeriksa data tiap lima detik selama API normal.
- Uji kapasitas dan buffering proxy di staging sebelum rilis.

## MQTT

**Koneksi broker dan ACL**

- Jalankan satu `php artisan mqtt:subscribe` per prefix.
- Gunakan hostname yang sesuai sertifikat dan port TLS broker, biasanya 8883.
- Isi MQTT_HOST, MQTT_PORT, MQTT_USERNAME, MQTT_PASSWORD, MQTT_PREFIX, MQTT_TLS=true dan bila perlu MQTT_CA_FILE.
- Gunakan prefix unik tiap instalasi.
- Batasi ACL broker untuk akun server agar hanya dapat membaca `intercropping/+/telemetry`.
- Akun ESP32 hanya boleh memublikasikan ke topik perangkat sendiri, misalnya `intercropping/plot-a/telemetry`.
- Ubah prefix sesuai instalasi.
- Jangan beri perangkat izin baca topik lain.
- Tolak akses anonim di produksi.

**Sesi persisten**

- Untuk instalasi baru, .env.example mengaktifkan **MQTT_PERSISTENT_SESSION=true**.
- Pada instalasi lama, aktifkan secara eksplisit setelah menyiapkan broker.
- Jalankan satu worker dengan ID stabil per prefix.
- Mulai worker dan pastikan langganan aktif sebelum perangkat mengirim data.
- Setelah mengubah konfigurasi, bangun ulang cache Laravel bila dipakai dan restart worker.

**Antrean broker dan kapasitas**

- Firmware menerbitkan telemetri v2 pada QoS 0.
- Untuk menampungnya selama worker berhenti, gunakan broker Mosquitto khusus dengan `queue_qos0_messages true` serta batas antrean yang cukup.
- Contoh untuk dua perangkat dengan interval lima detik dan gangguan 15 menit adalah `max_queued_messages 500` (360 pesan ditambah cadangan).
- Sesuaikan juga batas byte dan memori.
- Pantau pesan terbuang.
- Untuk pemulihan setelah broker dimulai ulang, gunakan `persistence true` dengan volume tahan restart, interval simpan dan masa berlaku sesi yang sesuai.
- Uji restart sebelum rilis.

**Batas pemulihan**

- Pemulihan ini berlaku untuk pesan v2 yang sampai di broker selama langganan tersimpan.
- Perangkat offline, batas antrean, kegagalan sebelum penulisan ke disk dan topik lama masih dapat menyebabkan kehilangan.
- Hapus sesi lama di broker ketika prefix, izin atau cakupan topik berubah.
- Untuk kembali ke sesi bersih, setel MQTT_PERSISTENT_SESSION=false dan sambungkan ulang dengan ID yang sama.
- Tindakan ini membuang pesan yang masih menunggu pada sesi tersebut.

**Payload v2**

- Daftarkan kode plot-a di panel admin terlebih dulu.
- Pesan v2 maksimal 2.048 byte, tidak retained.
- Pada broker Mosquitto khusus telemetri, gunakan `retain_available false` agar publikasi retained ditolak sebelum distribusi.
- Pengaturan ini berlaku untuk seluruh broker.
- Perlindungan di worker hanya dapat mengenali pesan yang diterima dengan penanda retained.
- Contoh data sintetis berikut menunjukkan bentuk payload.
- Ganti waktu UTC dan ID pesan sebelum mengirim sampel baru.
- Tanggal contoh yang sudah lampau menghasilkan status `delayed`.

~~~json
{
  "schema_version": 2,
  "device_id": "plot-a",
  "message_id": "boot42-1",
  "measured_at": "2026-12-29T08:00:00Z",
  "temperature": 25.5,
  "humidity": 74,
  "soil_moisture": 62,
  "ph": 6.4,
  "light_intensity": 1010,
  "gas_level": 440,
  "tvoc": 3,
  "relay": false
}
~~~

- Kode mengikuti pola huruf kecil ASCII, angka atau tanda hubung dengan panjang 1–48 dan dimulai huruf atau angka. Awalan legacy- dicadangkan. message_id stabil untuk percobaan kirim ulang, unik per perangkat, maksimal 80 karakter alfanumerik, tanda hubung atau garis bawah.
- measured_at dalam UTC hingga detik, boleh null jika tidak diketahui. received_at diisi server. Data identik dengan ID berbeda tetap disimpan. ID sama dari perangkat yang sama hanya menghasilkan satu rekaman.
- Firmware lama menggunakan tujuh angka yang sama dan relay ON/OFF.
  - Isi MQTT_LEGACY_TOPIC dan MQTT_LEGACY_DEVICE hanya untuk satu topik lama tepercaya dan kode yang terdaftar.
  - Pisahkan dari topik v2.
  - Tanpa ID pesan, jaminan deduplikasi tidak tersedia.
  - Data lama tanpa perangkat masuk ke legacy-archive tanpa pemberian akses otomatis.
- Heartbeat diperbarui sekitar dua detik, kedaluwarsa delapan detik.
  - Data lebih tua dari 20 detik atau kosong ditandai stale.
  - Worker mencoba tersambung kembali dengan jeda 1–30 detik.
  - Gunakan cache bersama jika web dan worker berlainan host, misalnya CACHE_DRIVER=redis dengan jaringan privat dan kredensial terpisah.
  - Beri prefix cache unik.
  - Hak perangkat dan bacaan terbaru dibaca langsung dari MySQL.
- Worker memerlukan PDO SQLite dan satu direktori storage/app privat yang persisten per lingkungan.
  - Jalankan satu worker per prefix.
  - Pertahankan volume saat restart dan pergantian rilis.
  - Berkas mqtt-{prefix}.sqlite dan jurnalnya harus berada di luar public.
  - Batasi akses ke akun layanan.
  - Jangan gunakan volume yang sama lintas broker.
- Pesan v2 yang sudah masuk antrean lokal diproses sesuai urutan hingga 20 sekaligus.
  - Setelah gangguan MySQL, worker mencoba lagi setelah 3 detik.
  - Waktu terima asli dipertahankan.
  - Validasi tetap berlaku saat pemrosesan.
  - Pesan ditolak dibuang dan dicatat tanpa isi.
  - Ulangan setelah commit MySQL menggunakan kunci unik perangkat dan ID pesan.
- Pantau ukuran antrean, ruang disk, log kegagalan penyimpanan dan umur data.
  - Batas SQLite 16.384 halaman (sekitar 64 MiB bila ukuran halaman 4 KiB).
  - Jika penuh, hentikan penerimaan sesuai prosedur, pulihkan kapasitas dan rekonsiliasi ID.
  - Jangan hapus antrean untuk mengatasi gangguan.
  - Pengiriman dari ESP32 tetap best effort.
  - Pesan sebelum masuk antrean, kegagalan media dan pesan lama tanpa ID tidak memiliki jaminan pemulihan.

### Batas nilai telemetri

Kirim ketujuh nilai sebagai angka JSON. Angka yang dikirim sebagai string ditolak. Gunakan boolean JSON untuk `relay` v2. Batas berikut berasal dari validasi aplikasi dan tidak menunjukkan rentang kalibrasi perangkat.

| Field | Minimum | Maksimum | Satuan atau skala |
| --- | ---: | ---: | --- |
| `temperature` | -50 | 125 | °C |
| `humidity` | 0 | 100 | % |
| `soil_moisture` | 0 | 100 | % |
| `ph` | 0 | 14 | pH |
| `light_intensity` | 0 | 200.000 | lux |
| `gas_level` | 0 | 65.535 | eCO₂ dalam ppm |
| `tvoc` | 0 | 65.535 | ppb |

## Firmware

| Komponen | Pin ESP32 dalam sketch | Fungsi |
| --- | --- | --- |
| BH1750 | SDA 4, SCL 16 | Cahaya untuk histeresis relay |
| AHT dan CCS811 | SDA 21, SCL 22 | Suhu, kelembapan udara, eCO₂ dan TVOC |
| Kelembapan tanah | ADC 34 | Pemetaan 4.095 → 0 % dan 1.200 → 100 %, dibatasi ke 0–100 % |
| pH | ADC 35 | Skala linier `nilai mentah × 14 / 4095` |
| Relay | GPIO 26 | HIGH diasumsikan ON dan LOW diasumsikan OFF |

**Penanganan sensor**

- [Aturan penyiraman](MANUAL_BOOK.md#bagaimana-penyiraman-bekerja) membedakan dua jenis kegagalan.
- BH1750 atau CCS811 yang gagal meminta LOW.
- Kegagalan AHT atau ADC melewatkan publikasi setelah keputusan relay.
- Konversi ADC harus dikalibrasi pada rangkaian nyata.

**Identitas, konfigurasi, dan waktu**

- Kode perangkat dan prefix diperiksa saat kompilasi.
- Gunakan kode 1–48 karakter huruf kecil ASCII, angka atau tanda hubung, diawali huruf atau angka, tanpa awalan legacy-.
- Prefix 1–32 karakter juga boleh memakai garis bawah.
- Samakan prefix, kode terdaftar, ACL topik, broker TLS port 8883, dan CA dengan konfigurasi web.
- Waktu ukur UTC dicatat sebelum pembacaan.
- Sensor tetap dikendalikan lokal selama sinkronisasi waktu, dengan publikasi menunggu jam valid.

**Watchdog perangkat**

- Saat panggilan pembacaan dan pengiriman tidak selesai dalam 15 detik atau timer gagal, tugas timer meminta LOW dan mengunci pengambilan sampel sampai ESP32 dimulai ulang.
- Periksa driver dan koneksi sebelum restart.
- Ini batas siklus perangkat lunak.
- Waktu pompa menyala selama siklus sehat tidak dibatasi.
- Pengaman bergantung pada penjadwal dan polaritas pin.
- Kegagalan sensor yang dikembalikan secara normal tetap mengikuti kebijakan per sensor.

### Batas keselamatan

- **Batas kendali saat ini.** Firmware meminta LOW saat BH1750 mengembalikan cahaya negatif, di atas 200.000 lx atau tidak hingga, atau saat CCS811 tidak siap atau gagal.
- Setelah pembacaan kembali valid, logika histeresis aktif lagi.
- Kegagalan sensor menghentikan penerbitan sampel itu.
- Website dapat tetap menampilkan status sebelumnya sampai data baru datang.
- Tetapkan keadaan aman, durasi maksimum dan interlock bersama pemilik perangkat sebelum uji fisik.
- Simulasi perangkat lunak tidak membuktikan kondisi listrik atau aliran air.

**Build firmware dan verifikasi**

- Gunakan direktori sketch bernama intercropping dan tempatkan intercropping.ino di dalamnya.
- Salin [secrets.example.h](secrets.example.h) menjadi `secrets.h` hanya di mesin pengembangan.
- Isi Wi-Fi, hostname, akun MQTT perangkat, prefix, kode dan PEM CA.
- Sensor BH1750, Adafruit AHTX0, CCS811 dan PubSubClient memerlukan pustaka Arduino yang sesuai.
- Sinkronisasi NTP dibutuhkan untuk TLS.
- Board kompilasi QA adalah esp32:esp32:esp32.
- Pastikan pin dan kalibrasi cocok dengan papan nyata sebelum flashing.
- Relay aktif HIGH pada pin 26, menyala di atas 1050 lx dan mati di bawah 950 lx.
- Tidak ada perintah menulis relay dari web.
