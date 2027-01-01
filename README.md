# Koperasi PMI Kabupaten Banyumas

Aplikasi simpan pinjam dan pembukuan koperasi: keanggotaan, simpanan, pinjaman, top up, talangan, kas dan bank, SHU, anggota keluar, dan laporan keuangan. Seluruh data tersimpan di database SQL milik koperasi. Tidak ada koneksi ke Firebase atau layanan cloud lain.

| Bagian | Pilihan |
| --- | --- |
| Backend | Laravel 13, PHP 8.4 |
| Tampilan | Blade, Alpine.js, Tailwind CSS 4, Chart.js |
| Database | MariaDB 11.8 LTS. Diuji juga pada MySQL 8.4 |
| Deployment | Docker Compose: `aplikasi`, `penjadwal`, dan `database` |
| Konfigurasi | Semua variabel penting lewat `.env` |

## Menjalankan di server

```bash
git clone https://github.com/kollaboradev/koperasipmi.git
cd koperasipmi
cp .env.example .env
echo "base64:$(openssl rand -base64 32)"   # salin hasilnya ke APP_KEY
nano .env                                  # isi APP_KEY, APP_URL, ADMIN_PASSWORD, DB_PASSWORD, DB_ROOT_PASSWORD
docker compose up -d --build
```

Aplikasi terbuka di `http://alamat-server:8080`. Masuk dengan `ADMIN_USERNAME` dan `ADMIN_PASSWORD`. Tabel dan data dasar dibuat otomatis. Panduan lengkap ada di [README_DOCKER_SQL.md](README_DOCKER_SQL.md), dan cara memindahkan data lama ada di [scripts/README_MIGRASI_SQL.md](scripts/README_MIGRASI_SQL.md).

## Menu

| Menu | Submenu |
| --- | --- |
| Dasbor | Ringkasan, atau portal anggota untuk akun anggota |
| Keanggotaan | Data anggota, Pendaftaran, Anggota keluar |
| Simpanan | Setoran, Pencairan tabungan, Tunggakan |
| Pinjaman | Simulasi, Pengajuan, Persetujuan, Angsuran, Top up, Talangan |
| Kas dan bank | Penerimaan, Pengeluaran, Setor/tarik bank, Cocokkan saldo, Jurnal umum |
| SHU | Pengaturan, Perhitungan, Pengesahan, Pembayaran |
| Laporan | Satu halaman berisi 34 laporan: Laporan utama, Rekapan simpanan, Pinjaman dan talangan, Anggota dan SHU, Buku dan jurnal, Daftar rincian, serta ringkasan dan grafik |
| Pengaturan | Aturan koperasi, Unit kerja, Kop dan logo, Pengurus koperasi, Blok tanda tangan, Daftar akun, Pengguna, Peran dan izin, Tutup buku, Log aktivitas, Impor saldo awal, Cadangan data |

Setiap laporan bisa dilihat di layar, dicetak, diunduh sebagai PDF (A4 atau F4), dan diekspor ke Excel. Realisasi anggaran memakai rencana RAT yang diisi dari tombol Isi anggaran. Batas sehat pada Analisa keuangan ada di `config/laporan.php` dan perlu dicocokkan dengan Dinas Koperasi.

## Aturan akuntansi

Pos laporan mengikuti [Peraturan Menteri Koperasi dan UKM Nomor 2 Tahun 2024](https://peraturan.bpk.go.id/Download/368923/2%20th%202024.pdf) tentang Kebijakan Akuntansi Koperasi dan SAK Entitas Privat, yang menggantikan SAK ETAP sejak 1 Januari 2025. Peraturan itu mengatur pos laporan, bukan nomor akun, jadi nomor akun di `config/coa.php` adalah susunan koperasi sendiri. Akun bisa ditambah dari menu Pengaturan.

## Prinsip transaksi

- Angka uang selalu dihitung ulang di server dari database. Nilai dari browser tidak dipercaya.
- Satu tindakan adalah satu transaksi database. Bila gagal di tengah, tidak ada data yang berubah.
- Setiap transaksi keuangan membuat jurnal seimbang. Tanggal pada bulan yang sudah tutup buku ditolak.
- Anggota yang keluar menerima simpanannya dikurangi sisa pinjaman dan talangan. SHU tahun itu dihitung bersama anggota lain, lalu ditransfer setelah RAT lewat SHU > Pembayaran.
- Pembuat pengajuan tidak bisa menyetujui pengajuannya sendiri, kecuali Super Admin.
- Setiap hari pukul 05.00 penjadwal mencocokkan buku besar dengan kartu anggota. Jalankan sendiri dengan `php artisan koperasi:periksa`.

## Susunan kode

```
app/Services/      Aturan dan transaksi: simpanan, pinjaman, top up, talangan, kas, SHU, keluar, laporan
app/Http/          Halaman, izin, dan pemeriksaan isian
config/coa.php     Daftar akun dan pos laporan
config/izin.php    Peran dan izin bawaan
config/menu.php    Susunan menu dan submenu
database/          Migrasi, data dasar, dan koperasi_pmi_banyumas.sql yang siap diimpor
resources/         Tampilan
tests/             Pengujian perhitungan, alur, halaman, dan impor
```

## Pengembangan

Butuh PHP 8.4, Composer, Node.js 22, dan database kosong.

```bash
composer install && npm ci && npm run build
cp .env.example .env && php artisan key:generate   # isi juga DB_HOST, DB_USERNAME, DB_PASSWORD
php artisan migrate --seed && php artisan koperasi:admin
php artisan serve
```

Data contoh bisa dibuat dari Dasbor (Super Admin, saat data anggota masih kosong), atau dengan `CONTOH_PASSWORD=... php artisan db:seed --class=ContohSeeder` yang juga membuat satu akun untuk setiap peran. Jangan jalankan perintah itu di server produksi.

`vendor/bin/phpunit` mengosongkan database `koperasi_uji`. Untuk MySQL pakai `vendor/bin/phpunit -c phpunit.mysql.xml`.
