# Panduan operator dan admin Intercropping

<p align="left"><img src="docs/readme-assets/icon-book.png" width="24" alt="" /> <strong>Langkah penggunaan dasbor, histori, ekspor, izin perangkat, dan troubleshooting.</strong></p>

[README](README.md) · [Instalasi](docs/SETUP.md) · [Dokumentasi sistem](DOCUMENTATION.md) · [DevOps](docs/DEVOPS.md)

**Daftar isi**

[Mulai dari akun baru](#mulai-dari-akun-baru) · [Membaca ringkasan](#membaca-ringkasan) · [Menilai kesegaran laporan](#menilai-kesegaran-laporan) · [Histori dan unduhan](#histori-dan-unduhan) · [Mengelola akses sebagai admin](#mengelola-akses-sebagai-admin) · [Jika terjadi masalah](#jika-terjadi-masalah) · [Navigasi dan tampilan](#navigasi-dan-tampilan) · [Bagaimana penyiraman bekerja?](#bagaimana-penyiraman-bekerja)

---

> [!IMPORTANT]
> Gunakan Intercropping untuk melihat kondisi petak, memeriksa laporan relay dan mengunduh histori. **Keputusan penyiraman ada di ESP32.** Web tidak memiliki tombol untuk menyalakan atau mematikan pompa.

## Mulai dari akun baru

1. Buka alamat web dari pengelola kebun. Pilih **Daftar**, isi nama, nama pengguna, email aktif dan kata sandi.
2. Buka tautan verifikasi di browser yang sama saat masih masuk. Bila email belum tiba, periksa folder spam, alamat tujuan dan pilihan kirim ulang. Jangan terus mendaftar ulang.
3. Jika muncul **Belum ada akses perangkat**, berikan nama pengguna dan nama petak kepada admin. Rahasiakan kata sandi dan tautan verifikasi.
4. Setelah admin memberikan akses, muat ulang **Ringkasan**. Cocokkan nama dan kode perangkat dengan petak yang akan dipantau.

**Masuk kembali dan mengelola akun**

- Saat kembali, masuk dengan **nama pengguna**.
- Gunakan **Lupa kata sandi** untuk meminta tautan pemulihan lewat email.
- Di **Profil**, masukkan kata sandi saat ini untuk mengganti email, pilih **Simpan profil** dan verifikasi alamat yang baru.
- Untuk mengganti sandi gunakan bagian **Keamanan**.
- Akun lama tanpa alamat email perlu melengkapinya dahulu.
- Gunakan **Keluar** setelah selesai, terutama pada komputer bersama.

## Membaca ringkasan

<p align="center"><img src="docs/kebun-light.webp" width="100%" alt="Contoh tampilan Ringkasan Intercropping" /></p>
<p align="center"><sub>Contoh tampilan dengan data simulasi, bukan kondisi kebun aktual.</sub></p>

**Memilih perangkat**

- Pilih perangkat lalu tekan **Tampilkan**.
- Untuk dua sampai lima nama pendek, pilihan tampil berdampingan.
- Di atas 15 perangkat, ketik sebagian nama atau kode dan pilih satu hasil.
- Pada kondisi lainnya gunakan daftar pilihan.
- Pastikan nama di halaman sesuai sebelum membaca grafik atau mengunduh hasil.

- **Fokus** menampilkan satu parameter dari paling banyak sepuluh bacaan terbaru.
- **Bandingkan** membuka enam grafik awal. Tambahkan TVOC bila diperlukan. Sisakan setidaknya dua parameter. Jika tersisa dua, tambahkan parameter pengganti sebelum melepas yang lama.
- Grafik menggunakan sampel yang sama dan skala terpisah. Bandingkan waktu perubahan dan satuannya. Nilai nol tetap merupakan data.

| Yang terlihat | Cara menafsirkannya |
| --- | --- |
| Suhu dan kelembapan udara | Kondisi udara pada sensor AHT, dalam °C dan persen. |
| Kelembapan tanah dan pH | Hasil konversi sensor analog. Akurasinya bergantung pada kalibrasi di petak tersebut. |
| Cahaya | Intensitas dalam lux yang dipakai untuk keputusan relay. |
| eCO₂ dan TVOC | Estimasi sensor gas dalam ppm dan ppb. Besar nilainya tidak menentukan ambang siram. |

## Menilai kesegaran laporan

**Waktu ukur vs waktu terima**

- **Waktu ukur** berasal dari perangkat. **Waktu terima** menunjukkan kapan worker menerima pesan.
- Contohnya, sampel yang diukur pukul 07.00 dan baru diterima pukul 07.05 akan muncul di Histori pada 07.05 WIB.
- Bacaan itu sudah terlambat meski koneksi saat ini baik.

| Pesan atau kondisi | Tindakan |
| --- | --- |
| Data terlambat | Belum ada sampel atau waktu terima terakhir sudah lewat 20 detik. Periksa petak yang dipilih dan jaringan. |
| Pengukuran terlambat | Waktu ukur lebih dari 20 detik di belakang jam server. Periksa antrean dan koneksi perangkat. |
| Periksa jam perangkat | Waktu ukur lebih dari 20 detik di depan server. Minta teknisi memeriksa sinkronisasi waktu. |
| Waktu ukur tidak tersedia | Gunakan waktu terima untuk melacak kedatangan pesan. Umur pengukuran belum diketahui. |
| Belum terkonfirmasi | Laporan relay belum cukup untuk menyimpulkan keadaan sekarang. Periksa pompa dan aliran air di lapangan. |
| Koneksi worker aktif tetapi satu petak tidak memperbarui data | Periksa perangkat, izin topik dan sensor petak tersebut. Koneksi worker berlaku untuk semua petak. |

## Histori dan unduhan

1. Di **Histori**, pastikan perangkat sudah benar. Kosongkan waktu untuk melihat sepanjang tanggal yang dipilih. Untuk rentang tertentu, isi **Tanggal (WIB)**, **Dari** dan **Sampai**.
2. Pilih 10, 30, 50 atau 100 baris per halaman, lalu **Terapkan**. Menit terakhir ikut dihitung. Untuk 23.50–00.10 WIB, jalankan dua pencarian pada tanggal berbeda. Gunakan **Reset** untuk menghapus filter.
3. Periksa jumlah hasil. Gunakan **Sebelumnya** dan **Berikutnya** untuk berpindah halaman. Data baru dapat menggeser posisi baris.
4. Pilih format sesuai kebutuhan. Unduhan mengikuti filter seluruh hasil. Jumlah baris per halaman hanya mengatur tampilan.

| Format | Cakupan |
| --- | --- |
| Excel (XLSX) | Maksimal 2.000 bacaan terbaru. Cocok untuk meninjau rentang pendek. |
| CSV lengkap | Seluruh hasil. Di atas 10.000 baris, periksa progres dan kegagalan melalui daftar unduhan browser. |

**Contoh jumlah hasil**

- Jika ada 2.350 hasil dan tampilan berisi 30 baris, Excel berisi 2.000 baris data dan CSV berisi 2.350 selama hasil tidak berubah.
- Simpan berkas di lokasi terbatas.
- Jika batas unduhan tercapai, tunggu satu menit sebelum mencoba lagi.

## Mengelola akses sebagai admin

**Persyaratan admin**

- Admin pertama dibuat oleh pengelola instalasi melalui [perintah Artisan](docs/DEVOPS.md#instalasi-pertama-di-staging).
- Admin yang sudah terverifikasi dapat melihat seluruh perangkat.

1. Buka **Admin → Perangkat baru**. Isi **Kode MQTT** yang persis sama dengan kode di firmware, misalnya `plot-a`, dan **Nama perangkat**, misalnya Petak Timur. Tekan **Tambahkan**. Pendaftaran ini belum menghubungkan sensor ke jaringan.
2. Di **Akses pengguna**, masukkan nama pengguna lengkap dan pilih **Cari akun**. Pencarian ini khusus akun non-admin. Pastikan pemilik akun telah memverifikasi email.
3. Cocokkan kode perangkat, lalu pilih **Berikan akses** atau **Cabut akses** di baris yang sesuai. Periksa **20 aktivitas terakhir (UTC)**. Tambahkan tujuh jam untuk membandingkan dengan histori WIB dan perhatikan pergantian tanggal.
4. Minta pengguna memuat ulang halaman. Pencabutan berlaku pada permintaan berikutnya. Salinan yang terlanjur diunduh tetap berada pada penerima.

## Jika terjadi masalah

| Gejala | Langkah berikutnya |
| --- | --- |
| Tabel kosong | Periksa petak, tekan **Reset** dan lihat waktu terima terakhir. |
| Permintaan gagal | Periksa jaringan dan tekan **Coba lagi**. Jika formulir sudah terkirim, muat ulang dan cek hasil sebelum mengulang. |
| Sesi berakhir atau akses ditolak | Masuk kembali. Jika perangkat tetap tidak terlihat, minta admin memeriksa izin. |
| Semua petak berhenti memperbarui data | Catat waktu WIB, kode petak dan pesan yang tampil untuk tim operasional. Jangan mengirim cookie, kata sandi atau tautan pemulihan. |

## Navigasi dan tampilan

<p align="center"><img src="docs/kebun-dark.webp" width="32%" alt="Contoh dasbor responsif dalam mode gelap" /></p>
<p align="center"><sub>Contoh tampilan seluler dengan data simulasi.</sub></p>

**Pintasan dan aksesibilitas**

- Tekan Ctrl+K atau ⌘K setelah masuk untuk mencari halaman atau parameter grafik.
- Tombol Escape menutup dialog.
- Gunakan menu Aksesibilitas untuk mengubah ukuran teks, kontras, gerakan, kursor dan bilah gulir.
- Pilihan tema terang, otomatis dan gelap tersedia di bar atas atau dalam menu pada layar kecil.

**Navigasi browser**

- Tombol **Kembali** dan **Maju** meminta ulang data sesuai izin saat itu.
- Terapkan ulang filter Histori bila diperlukan.

## Bagaimana penyiraman bekerja?

**Prinsip kendali**

- ESP32 mengambil keputusan lokal kira-kira setiap lima detik.
- Website menampilkan laporan terakhir.
- Sensor tanah dan pH membantu pemantauan, tetapi nilainya tidak menentukan kapan penyiraman terjadi.

| Pembacaan | Perintah firmware |
| --- | --- |
| Cahaya lebih dari 1.050 lux dan sensor gas siap serta berhasil dibaca | HIGH (diasumsikan ON) |
| Cahaya 950 sampai 1.050 lux dan pembacaan valid | Pertahankan keadaan sebelumnya |
| Cahaya kurang dari 950 lux | LOW (diasumsikan OFF) |
| Cahaya tidak valid atau pembacaan gas gagal | LOW dan lewati pengiriman sampel ini |

**Kegagalan sensor**

- Jika AHT gagal atau suhu, kelembapan udara maupun pembacaan analog tidak valid, firmware melewatkan pengiriman sampel.
- Keputusan relay berdasarkan cahaya sudah diproses pada tahap itu.

**Batas waktu perangkat**

- Bila satu siklus pembacaan dan pengiriman macet selama 15 detik, perangkat meminta LOW dan berhenti mengirim sampai diperiksa dan dimulai ulang.
- Ringkasan menandai laporan lama setelah 20 detik.
- Jangan menyimpulkan pompa mati dari tidak adanya data.
- Cahaya di luar 0–200.000 lux tidak valid.

**Contoh urutan cahaya**

- Misalnya, 1.100 lux memicu HIGH.
- Ketika turun ke 1.000 lux, keadaan tetap HIGH.
- Setelah turun ke 900 lux, perintah berubah menjadi LOW.
- Jika sambungan MQTT putus, ESP32 masih dapat mengubah pin tanpa mengirim laporan.

> [!WARNING]
> **Batas penggunaan.** Tidak ada batas lama penyiraman di firmware ini.
> Cahaya tinggi terus-menerus bisa mempertahankan HIGH meski tanah sudah basah.
> Status pin belum membuktikan aliran air.
> Verifikasi polaritas, batas waktu, pemutus independen dan kalibrasi dengan teknisi sebelum penggunaan fisik.
