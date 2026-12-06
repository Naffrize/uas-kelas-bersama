# Kelas Bersama

Aplikasi web untuk mengelola tugas kuliah bersama dalam skala satu angkatan. Admin menyiapkan
mata kuliah tiap kelas; sipen (mahasiswa pengurus kelas) menambah tugas dan menyetujui anggota
kelasnya; mahasiswa mencatat progres masing-masing dan mengunggah hasil kerja; dosen memantau
pengumpulan di mata kuliah yang diampunya.

Proyek akhir mata kuliah Pemrograman Web, Teknik Informatika UMKT.

![Beranda Kelas Bersama](kelas-bersama/docs/tangkapan-layar/00-beranda-desktop.png)

## Fitur

Umum

- Beranda (landing page) yang menjelaskan website dan alasannya dibuat; tombol Masuk membuka halaman login.
- Satu halaman masuk untuk semua peran, lalu diarahkan ke dashboard sesuai peran.

Mahasiswa

- Daftar akun, masuk, dan opsi "ingat saya" selama 30 hari.
- Memilih angkatan dan kelas, lalu hanya melihat mata kuliah kelasnya.
- Mengajukan diri ke mata kuliah. Tugasnya baru muncul setelah pengajuan disetujui sipen kelas atau admin.
- Daftar tugas dengan pencarian, filter, dan centang selesai langsung dari daftar.
- Progres pribadi per tugas (belum mulai, sedang dikerjakan, selesai) yang tidak terlihat teman lain.
- Unggah hasil kerja (PDF, DOC/DOCX, gambar) dengan pratinjau sebelum dikirim.
- Profil, foto profil, dan ganti password.

Sipen (mahasiswa pengurus kelas, ditunjuk admin)

- Tetap memakai semua fitur mahasiswa untuk tugasnya sendiri.
- Menambah, mengedit, dan menghapus tugas mata kuliah di angkatan + kelasnya saja.
- Menyetujui, menolak, atau mengeluarkan anggota mata kuliah kelasnya (pengajuannya sendiri diputuskan admin).
- Hanya melihat ringkasan pengumpulan, bukan progres atau file teman (progres tetap pribadi).

Dosen

- Melihat mata kuliah yang ditugaskan admin, daftar tugasnya, dan file pengumpulan mahasiswa.
- Membuka PDF/gambar langsung di browser atau mengunduhnya. Dosen hanya memantau.

Admin

- Mengelola mata kuliah per angkatan + kelas: kode, kapasitas, warna kartu, dan dosen pengampu.
- Membuat akun dosen serta menunjuk atau mencabut sipen kelas.
- Menyetujui, menolak, atau mengeluarkan anggota mata kuliah.
- Mengelola tugas beserta lampiran referensi.
- Melihat pengumpulan setiap tugas dan mengunduh hasil kerja mahasiswa.

## Teknologi

- PHP 8 tanpa framework, PDO
- MySQL / MariaDB (XAMPP)
- Tailwind CSS v4 lewat CDN, tanpa proses build
- JavaScript tanpa library

## Menjalankan di komputer sendiri

Yang dibutuhkan hanya [XAMPP](https://www.apachefriends.org) dengan PHP 8.

1. Clone repo ini ke folder `htdocs`.

   ```bash
   cd C:\xampp\htdocs
   git clone https://github.com/Naffrize/uas-kelas-bersama.git
   ```

2. Nyalakan Apache dan MySQL dari XAMPP Control Panel.
3. Buka http://localhost/phpmyadmin, lalu lewat tab Import masukkan file dari
   `kelas-bersama/database/` dengan urutan berikut:
   - `schema.sql` (membuat database `uas_kelas_bersama` dengan struktur terbaru)
   - `seed.sql` (mata kuliah contoh untuk Angkatan 25 kelas D dan B)
   - `demo.sql` (akun dan data demo: admin, dosen, sipen, mahasiswa)

   `seed.sql` dan `demo.sql` aman digabung dengan database yang sudah berisi data: keduanya
   tidak menghapus apa pun dan hanya menambah yang belum ada, jadi boleh diimpor ulang.

   Kalau database `uas_kelas_bersama` sudah ada dari versi sebelumnya, lihat
   [Memperbarui dari versi lama](#memperbarui-dari-versi-lama).
4. Salin pengaturan database.

   ```bash
   cd uas-kelas-bersama\kelas-bersama
   copy config\koneksi.example.php config\koneksi.php
   ```

   Sesuaikan port atau password di file itu kalau XAMPP-mu tidak memakai pengaturan bawaan.
5. Buka http://localhost/uas-kelas-bersama/kelas-bersama/public/

Kalau halaman tidak tampil dengan benar, buka `public/cek-koneksi.php`. Halaman itu menunjukkan
bagian mana yang belum siap.

### Memperbarui dari versi lama

Versi terbaru menambah warna mata kuliah, angkatan & kelas, peran dosen, dan peran sipen. Kalau
database `uas_kelas_bersama` sudah ada dari versi sebelumnya, tidak perlu mengulang dari awal:

1. Tarik kode terbaru dengan `git pull`.
2. Buka phpMyAdmin, tab Import, lalu impor `kelas-bersama/database/migrasi-terbaru.sql`.

File itu aman diimpor dari versi mana pun dan boleh diimpor berulang kali. Data dan akun yang sudah
ada tidak terhapus. Mata kuliah lama yang belum punya angkatan & kelas bisa diatur lewat tombol Edit
di halaman Mata kuliah. Kalau ada yang terlewat, `cek-koneksi.php` menandai baris
"Struktur terbaru".

## Akun demo

Tersedia setelah `demo.sql` diimpor.

| Peran | Email | Password |
|---|---|---|
| Admin | admin@demo.kelasbersama.test | admin12345 |
| Dosen | dosen@demo.kelasbersama.test | dosen12345 |
| Sipen (Angkatan 25 kelas D) | aditya@demo.kelasbersama.test | mahasiswa123 |
| Mahasiswa | nadia@demo.kelasbersama.test | mahasiswa123 |

Akun mahasiswa lain: salsabila, raka, dan dimas (kelas D) serta intan (kelas B), dengan domain dan
password yang sama. Intan belum tergabung di mata kuliah mana pun, jadi bisa dipakai untuk melihat
tampilan kosong.

Jangan impor `demo.sql` di server yang bisa diakses publik.

## Tangkapan layar

| | |
|---|---|
| ![Halaman masuk](kelas-bersama/docs/tangkapan-layar/01-login-desktop.png) | ![Dashboard mahasiswa](kelas-bersama/docs/tangkapan-layar/02-dashboard-mahasiswa-desktop.png) |
| ![Kelola tugas kelas (sipen)](kelas-bersama/docs/tangkapan-layar/14-kelola-tugas-sipen-desktop.png) | ![Dashboard dosen](kelas-bersama/docs/tangkapan-layar/15-dashboard-dosen-desktop.png) |
| ![Dashboard admin](kelas-bersama/docs/tangkapan-layar/06-dashboard-admin-desktop.png) | ![Anggota & persetujuan](kelas-bersama/docs/tangkapan-layar/09-anggota-admin-desktop.png) |
| ![Mata kuliah](kelas-bersama/docs/tangkapan-layar/08-mata-kuliah-admin-desktop.png) | ![Detail tugas dan pengumpulan](kelas-bersama/docs/tangkapan-layar/07-detail-tugas-admin-desktop.png) |
| ![Pilih mata kuliah](kelas-bersama/docs/tangkapan-layar/05-pilih-mata-kuliah-desktop.png) | ![Daftar tugas](kelas-bersama/docs/tangkapan-layar/03-daftar-tugas-mahasiswa-desktop.png) |

| | | |
|---|---|---|
| ![Dashboard di HP](kelas-bersama/docs/tangkapan-layar/10-dashboard-mahasiswa-mobile.png) | ![Daftar tugas di HP](kelas-bersama/docs/tangkapan-layar/11-daftar-tugas-mahasiswa-mobile.png) | ![Detail tugas di HP](kelas-bersama/docs/tangkapan-layar/12-detail-tugas-mahasiswa-mobile.png) |

## Struktur proyek

```text
kelas-bersama/
├── app/        kode PHP bersama, tidak bisa dibuka dari browser
│   └── tampilan/   HTML setiap halaman
├── config/     pengaturan koneksi database
├── database/   skema, data contoh, data demo
├── docs/       PRD, flowchart, roadmap, hasil uji, panduan pengembang
├── public/     halaman yang dibuka browser (admin/, dosen/, mahasiswa/, sipen/)
├── storage/    file unggahan (privat)
└── tools/      skrip baris perintah, misalnya membuat akun admin
```

Pola kode, aturan keamanan, dan cara menambah halaman dijelaskan di
[Panduan Pengembang](kelas-bersama/docs/PANDUAN-PENGEMBANG.md).

## Dokumentasi

- [PRD](kelas-bersama/docs/PRD.md): kebutuhan dan aturan bisnis
- [Flowchart & ERD](kelas-bersama/docs/FLOWCHART.md)
- [Roadmap](kelas-bersama/docs/ROADMAP.md): urutan pengerjaan
- [Hasil uji](kelas-bersama/docs/HASIL-UJI.md)
- [Panduan pengembang](kelas-bersama/docs/PANDUAN-PENGEMBANG.md)

## Tim

| Bagian | Anggota |
|---|---|
| Autentikasi dan profil | |
| Mata kuliah dan persetujuan anggota | |
| Tugas (admin) | |
| To-do dan unggah hasil (mahasiswa) | |
| Tampilan dan pengujian | |

## Catatan

Pengerjaan proyek ini dibantu alat AI (Claude Code). Rincian penggunaannya dicantumkan di laporan akhir.
