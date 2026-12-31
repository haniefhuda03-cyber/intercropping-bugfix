# Panduan operator kebun

1. Daftar memakai nama, nama pengguna, email dan kata sandi. Periksa kotak masuk dan buka tautan verifikasi. Untuk akun lama, masuk dahulu lalu isi email beserta konfirmasi kata sandi di Profil.
2. Bila daftar perangkat kosong, sampaikan nama pengguna kepada admin. Admin mencari nama tersebut di menu Admin, memeriksa identitas, lalu memilih Berikan akses di baris perangkat yang benar.
3. Di Ringkasan pilih perangkat dan tekan Tampilkan. Periksa waktu terima dalam WIB, kondisi koneksi dan nilai sensor. **Fokus** menampilkan satu parameter. **Bandingkan** menampilkan enam grafik awal. Centang TVOC untuk menambahkannya atau sisakan minimal dua parameter. Untuk mengganti salah satu dari dua pilihan terakhir, tambahkan penggantinya dahulu. Semua grafik memakai bacaan yang sama dengan skala masing-masing. Angka nol adalah data sah.
4. Di Penyiraman, ON dan OFF adalah laporan terakhir ESP32. Saat broker terputus atau data terlambat, jangan menganggap status lama sebagai keadaan fisik saat ini. Periksa perangkat dan jaringan di lapangan.
5. Di Histori pilih tanggal, jam awal dan akhir, serta jumlah baris. Tekan Terapkan. Gunakan Excel untuk paling banyak 2.000 hasil terbaru dan CSV untuk seluruh hasil filter. Simpan file di lokasi dengan akses terbatas.
6. Bila permintaan gagal, periksa koneksi lalu pilih Coba lagi. Jika sesi berakhir, masuk kembali. Gunakan Lupa kata sandi untuk pemulihan via email. Penggantian email memerlukan verifikasi ulang.
7. Untuk mencabut akses, admin mencari akun dan memilih Cabut akses pada perangkatnya. Periksa catatan aktivitas. Selesaikan sesi dengan Keluar, terutama pada perangkat bersama.

## Navigasi dan tampilan

Tekan Ctrl+K atau ⌘K setelah masuk untuk mencari halaman atau parameter grafik. Tombol Escape menutup dialog. Gunakan menu Aksesibilitas untuk mengubah ukuran teks, kontras, gerakan, kursor dan bilah gulir. Pilihan tema terang, otomatis dan gelap tersedia di bar atas atau dalam menu pada layar kecil.

Tombol Kembali dan Maju memuat ulang data sesuai izin saat itu. Terapkan ulang filter Histori bila perlu. Jika koneksi terputus setelah mengirim formulir, muat ulang dan periksa hasilnya sebelum mencoba kembali.

## Bagaimana penyiraman bekerja?

Perhatikan waktu ukur dan waktu terima. “Pengukuran terlambat” berarti sampel sudah berumur lebih dari 20 detik meskipun baru diterima. “Periksa jam perangkat” menandakan waktu ukur mendahului server lebih dari 20 detik. “Belum terkonfirmasi” berarti status relay di layar hanya laporan lama atau belum bisa dinilai kesegarannya.

Jika AHT gagal dibaca atau nilai suhu, kelembapan udara atau ADC di luar rentang, firmware melewatkan pengiriman sampel itu. Keputusan relay berdasarkan cahaya sudah diproses. Jika sampel berhenti, periksa perangkat dan koneksi. Web tidak dapat memastikan penyebabnya dari ketiadaan pesan.

ESP32 mengambil keputusan lokal kira-kira setiap lima detik. Website menampilkan laporan terakhir. Sensor tanah dan pH membantu pemantauan, tetapi nilainya tidak menentukan kapan penyiraman terjadi.

| Pembacaan | Perintah firmware |
| --- | --- |
| Cahaya lebih dari 1.050 lux dan sensor gas siap serta berhasil dibaca | HIGH (diasumsikan ON) |
| Cahaya 950 sampai 1.050 lux dan pembacaan valid | Pertahankan keadaan sebelumnya |
| Cahaya kurang dari 950 lux | LOW (diasumsikan OFF) |
| Cahaya tidak valid atau pembacaan gas gagal | LOW dan lewati pengiriman sampel ini |

Bila satu siklus pembacaan dan pengiriman macet selama 15 detik, perangkat meminta LOW dan berhenti mengirim sampai diperiksa dan dimulai ulang. Dashboard menandai laporan lama setelah 20 detik. Jangan menyimpulkan pompa mati dari tidak adanya data. Cahaya di luar 0–200.000 lux tidak valid.

Misalnya, 1.100 lux memicu HIGH. Ketika turun ke 1.000 lux, keadaan tetap HIGH. Setelah turun ke 900 lux, perintah berubah menjadi LOW. Jika sambungan MQTT putus, ESP32 masih dapat mengubah pin tanpa mengirim laporan.

**Batas penggunaan.** Tidak ada batas lama penyiraman di firmware ini. Cahaya tinggi terus-menerus bisa mempertahankan HIGH meski tanah sudah basah. Status pin belum membuktikan aliran air. Verifikasi polaritas, batas waktu, pemutus independen dan kalibrasi dengan teknisi sebelum penggunaan fisik.
