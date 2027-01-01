-- Cadangan Laravel 2027-01-01 20:11:14
SET NAMES utf8mb4;
SET FOREIGN_KEY_CHECKS = 0;

DROP TABLE IF EXISTS `akun`;
CREATE TABLE `akun` (
  `kode` varchar(16) NOT NULL,
  `nama` varchar(120) NOT NULL,
  `kelompok` enum('aset','kewajiban','ekuitas','pendapatan','beban') NOT NULL,
  `pos` varchar(40) NOT NULL,
  `saldo_normal` enum('debit','kredit') NOT NULL,
  `keterangan` varchar(200) NOT NULL DEFAULT '',
  `bawaan` tinyint(1) NOT NULL DEFAULT 0,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`kode`),
  KEY `akun_kelompok_index` (`kelompok`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `akun` (`kode`,`nama`,`kelompok`,`pos`,`saldo_normal`,`keterangan`,`bawaan`,`aktif`,`created_at`,`updated_at`) VALUES
('1101','Kas','aset','kas','debit','Uang tunai yang dipegang bendahara',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1102','Bank','aset','kas','debit','Rekening bank utama koperasi',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1103','Deposito','aset','penempatan','debit','Deposito berjangka atas nama koperasi',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1104','Kas Kecil','aset','kas','debit','Uang tunai untuk pengeluaran harian bernilai kecil',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1105','Bank Rekening Kedua','aset','kas','debit','Rekening bank selain rekening utama',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1201','Piutang Pinjaman Anggota','aset','pinjaman_anggota','debit','Sisa pokok pinjaman angsuran, rinciannya di kartu pinjaman',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1202','Penyisihan Piutang Pinjaman','aset','pinjaman_anggota','kredit','Pengurang piutang untuk pinjaman yang diperkirakan tidak tertagih',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1203','Piutang Talangan Anggota','aset','pinjaman_anggota','debit','Sisa pokok talangan, rinciannya di daftar talangan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1204','Piutang Jasa Pinjaman','aset','piutang_bunga','debit','Jasa pinjaman yang sudah menjadi hak tetapi belum diterima',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1205','Penyisihan Piutang Jasa','aset','piutang_bunga','kredit','Pengurang piutang jasa yang diperkirakan tidak tertagih',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1206','Pinjaman kepada Koperasi Lain','aset','pinjaman_koperasi','debit','Pokok pinjaman yang diberikan kepada koperasi lain',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1207','Penyisihan Pinjaman Koperasi Lain','aset','pinjaman_koperasi','kredit','Pengurang pinjaman koperasi lain yang diperkirakan tidak tertagih',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1209','Piutang Lain-lain','aset','aset_lancar_lain','debit','Tagihan di luar pinjaman dan talangan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1301','Beban Dibayar di Muka','aset','aset_lancar_lain','debit','Sewa, asuransi, atau langganan yang dibayar lebih dulu',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1302','Pajak Dibayar di Muka','aset','aset_lancar_lain','debit','Pajak yang sudah disetor dan masih bisa diperhitungkan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1303','Persediaan Perlengkapan Kantor','aset','aset_lancar_lain','debit','Alat tulis dan barang cetakan yang belum dipakai',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1304','Uang Muka Kegiatan','aset','aset_lancar_lain','debit','Uang muka RAT atau kegiatan yang belum dipertanggungjawabkan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1401','Penyertaan pada Koperasi Sekunder','aset','investasi','debit','Simpanan pokok, wajib, atau penyertaan di koperasi sekunder',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1402','Investasi Jangka Panjang Lain','aset','investasi','debit','Penempatan dana lebih dari satu tahun',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1501','Tanah','aset','aset_tetap','debit','Tanah milik koperasi, tidak disusutkan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1502','Bangunan','aset','aset_tetap','debit','Harga perolehan bangunan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1503','Akumulasi Penyusutan Bangunan','aset','aset_tetap','kredit','Pengurang harga perolehan bangunan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1504','Peralatan dan Komputer','aset','aset_tetap','debit','Komputer, printer, dan peralatan kantor',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1505','Akumulasi Penyusutan Peralatan','aset','aset_tetap','kredit','Pengurang harga perolehan peralatan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1506','Kendaraan','aset','aset_tetap','debit','Harga perolehan kendaraan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1507','Akumulasi Penyusutan Kendaraan','aset','aset_tetap','kredit','Pengurang harga perolehan kendaraan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1508','Mebel dan Inventaris','aset','aset_tetap','debit','Meja, lemari, dan inventaris lain',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1509','Akumulasi Penyusutan Mebel dan Inventaris','aset','aset_tetap','kredit','Pengurang harga perolehan mebel dan inventaris',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1601','Perangkat Lunak','aset','aset_takberwujud','debit','Aplikasi atau lisensi yang dipakai lebih dari satu tahun',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1602','Akumulasi Amortisasi Perangkat Lunak','aset','aset_takberwujud','kredit','Pengurang harga perolehan perangkat lunak',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('1901','Aset Lain-lain','aset','aset_lain','debit','Aset tidak lancar yang tidak masuk pos lain',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2101','Tabungan Hari Raya','kewajiban','simpanan_anggota','kredit','Titipan tabungan hari raya, rinciannya per anggota',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2102','Tabungan Pendidikan','kewajiban','simpanan_anggota','kredit','Titipan tabungan pendidikan, rinciannya per anggota',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2190','Simpanan Koperasi Lain dan Anggotanya','kewajiban','simpanan_koperasi','kredit','Simpanan yang dititipkan koperasi lain',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2201','Utang SHU Anggota','kewajiban','utang_shu','kredit','SHU anggota yang sudah disahkan tetapi belum dibayar',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2202','Utang Jasa Pengurus','kewajiban','utang_shu','kredit','Bagian SHU untuk pengurus yang belum dibayar',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2203','Utang Souvenir','kewajiban','utang_shu','kredit','Bagian SHU untuk souvenir anggota atau RAT',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2204','Dana Pendidikan Perkoperasian','kewajiban','utang_shu','kredit','Dana pendidikan bila ditetapkan dalam RAT',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2205','Dana Sosial','kewajiban','utang_shu','kredit','Dana sosial bila ditetapkan dalam RAT',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2206','Utang Jasa Simpanan','kewajiban','utang_bunga','kredit','Jasa simpanan yang belum dibayarkan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2207','Utang Bunga Pinjaman','kewajiban','utang_bunga','kredit','Bunga atas pinjaman koperasi yang belum dibayar',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2208','Utang Pajak','kewajiban','utang_pajak','kredit','Pajak yang sudah dipotong atau terutang dan belum disetor',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2209','Beban yang Masih Harus Dibayar','kewajiban','liabilitas_lain','kredit','Beban periode berjalan yang belum dibayar',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2210','Pendapatan Diterima di Muka','kewajiban','liabilitas_lain','kredit','Uang yang diterima sebelum menjadi pendapatan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2211','Titipan Potongan Gaji','kewajiban','liabilitas_lain','kredit','Potongan gaji yang belum dibagi ke anggota',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2212','Utang kepada Mantan Anggota','kewajiban','liabilitas_lain','kredit','Hak anggota keluar yang belum diambil',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2219','Utang Lain-lain','kewajiban','liabilitas_lain','kredit','Kewajiban jangka pendek yang tidak masuk pos lain',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2301','Utang Pinjaman Bank','kewajiban','utang_pinjaman','kredit','Pokok pinjaman koperasi dari bank',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2302','Utang Pinjaman Koperasi Lain','kewajiban','utang_pinjaman','kredit','Pokok pinjaman dari koperasi lain',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2303','Utang Pinjaman LPDB','kewajiban','utang_pinjaman','kredit','Pokok pinjaman dari Lembaga Pengelola Dana Bergulir',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('2401','Liabilitas Imbalan Kerja','kewajiban','imbalan_kerja','kredit','Pesangon dan imbalan pascakerja karyawan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('3101','Simpanan Pokok','ekuitas','simpanan_pokok','kredit','Simpanan pokok anggota Aktif, rinciannya per anggota',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('3102','Simpanan Wajib','ekuitas','simpanan_wajib','kredit','Simpanan wajib anggota Aktif, rinciannya per anggota',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('3103','Hibah dan Donasi','ekuitas','ekuitas_lain','kredit','Modal sumbangan yang tidak perlu dikembalikan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('3201','Dana Cadangan','ekuitas','cadangan_umum','kredit','Cadangan yang disisihkan dari SHU',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('3202','Cadangan Risiko','ekuitas','cadangan_risiko','kredit','Cadangan untuk menutup risiko pinjaman',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('3301','SHU Tahun Berjalan','ekuitas','shu','kredit','Sisa hasil usaha yang belum dibagi',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('3302','Selisih Pembulatan','ekuitas','shu','kredit','Selisih pembulatan pembagian SHU',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('3303','SHU Tahun Lalu Belum Dibagi','ekuitas','shu','kredit','SHU tahun sebelumnya yang belum diputuskan RAT',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('3401','Koreksi Ekuitas','ekuitas','ekuitas_lain','kredit','Koreksi kesalahan periode lalu dan dampak penerapan standar baru',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('4101','Pendapatan Jasa Pinjaman','pendapatan','jasa','kredit','Jasa angsuran dan pelunasan pinjaman anggota',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('4102','Pendapatan Bunga Bank','pendapatan','hasil_investasi','kredit','Bunga rekening bank',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('4103','Pendapatan Jasa Talangan','pendapatan','jasa','kredit','Jasa talangan anggota',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('4104','Pendapatan Administrasi Pinjaman','pendapatan','usaha_lain','kredit','Biaya administrasi atau provisi dari anggota',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('4105','Pendapatan Denda Keterlambatan','pendapatan','usaha_lain','kredit','Denda yang ditetapkan dalam aturan koperasi',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('4106','Pendapatan Bunga Deposito','pendapatan','hasil_investasi','kredit','Bunga penempatan deposito',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('4107','Bagian SHU dari Koperasi Sekunder','pendapatan','hasil_investasi','kredit','SHU atau dividen dari penyertaan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('4108','Pemulihan Penyisihan Piutang','pendapatan','pendapatan_lain','kredit','Penyisihan yang dibalik karena piutang tertagih',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('4109','Pendapatan Lain-lain','pendapatan','pendapatan_lain','kredit','Pendapatan yang tidak masuk pos lain',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('4110','Pendapatan Hibah','pendapatan','pendapatan_lain','kredit','Hibah untuk kegiatan yang sudah dilaksanakan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('4111','Keuntungan Pelepasan Aset','pendapatan','pendapatan_lain','kredit','Selisih lebih penjualan aset tetap',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5101','Beban RAT','beban','beban_perkoperasian','debit','Pelaksanaan Rapat Anggota Tahunan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5102','Beban Administrasi','beban','beban_administrasi','debit','Pengeluaran administrasi umum kantor',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5103','Beban Honor','beban','beban_kepegawaian','debit','Honor petugas koperasi',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5104','Beban Pajak dan Biaya Bank','beban','beban_lain','debit','Pajak bunga dan biaya administrasi bank',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5105','Beban Penyisihan Piutang','beban','beban_penyisihan','debit','Pembentukan penyisihan pinjaman tidak tertagih',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5106','Beban Jasa Simpanan','beban','beban_bunga','debit','Jasa yang diberikan atas tabungan anggota',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5107','Beban Bunga Pinjaman','beban','beban_bunga','debit','Bunga atas pinjaman yang diterima koperasi',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5108','Beban Gaji dan Tunjangan','beban','beban_kepegawaian','debit','Gaji dan tunjangan karyawan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5109','Beban THR dan Imbalan Kerja','beban','beban_kepegawaian','debit','THR, pesangon, dan imbalan pascakerja',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5110','Beban Alat Tulis dan Cetakan','beban','beban_administrasi','debit','ATK, fotokopi, dan formulir',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5111','Beban Listrik, Air, Telepon, dan Internet','beban','beban_administrasi','debit','Tagihan utilitas kantor',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5112','Beban Transportasi dan Perjalanan','beban','beban_administrasi','debit','Perjalanan dinas dan transportasi',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5113','Beban Rapat dan Konsumsi','beban','beban_administrasi','debit','Konsumsi rapat rutin kantor',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5114','Beban Pemeliharaan','beban','beban_administrasi','debit','Perawatan peralatan, kendaraan, dan bangunan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5115','Beban Sewa','beban','beban_administrasi','debit','Sewa tempat atau peralatan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5116','Beban Jasa Profesional','beban','beban_administrasi','debit','Audit, notaris, dan konsultan',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5117','Beban Asuransi','beban','beban_administrasi','debit','Premi asuransi aset atau pinjaman',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5118','Beban Penyusutan Aset Tetap','beban','beban_penyusutan','debit','Penyusutan bangunan, peralatan, kendaraan, dan mebel',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5119','Beban Amortisasi','beban','beban_penyusutan','debit','Amortisasi perangkat lunak',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5120','Beban Usaha Lainnya','beban','beban_usaha_lain','debit','Beban usaha yang tidak masuk pos lain',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5201','Beban Honor Pengurus dan Pengawas','beban','beban_perkoperasian','debit','Honor pengurus dan pengawas',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5202','Beban Rapat Pengurus dan Pengawas','beban','beban_perkoperasian','debit','Rapat pengurus dan pengawas',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5203','Beban Pendidikan dan Pelatihan Anggota','beban','beban_perkoperasian','debit','Pelatihan pengurus, pengawas, dan anggota',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5204','Beban Kegiatan Sosial Anggota','beban','beban_perkoperasian','debit','Santunan dan kegiatan anggota',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5301','Kerugian Pelepasan Aset','beban','beban_lain','debit','Selisih kurang penjualan aset tetap',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5302','Beban Lain-lain','beban','beban_lain','debit','Beban di luar usaha yang tidak masuk pos lain',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('5401','Beban Pajak Penghasilan','beban','beban_pajak','debit','Pajak penghasilan badan koperasi',1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13');

DROP TABLE IF EXISTS `anggaran`;
CREATE TABLE `anggaran` (
  `tahun` smallint(5) unsigned NOT NULL,
  `akun_kode` varchar(16) NOT NULL,
  `nominal` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`tahun`,`akun_kode`),
  KEY `anggaran_user_id_foreign` (`user_id`),
  KEY `anggaran_akun_kode_foreign` (`akun_kode`),
  CONSTRAINT `anggaran_akun_kode_foreign` FOREIGN KEY (`akun_kode`) REFERENCES `akun` (`kode`) ON DELETE CASCADE ON UPDATE CASCADE,
  CONSTRAINT `anggaran_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `anggota`;
CREATE TABLE `anggota` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nomor` varchar(32) NOT NULL,
  `nama` varchar(120) NOT NULL,
  `unit_kerja_id` bigint(20) unsigned DEFAULT NULL,
  `jenis` enum('Aktif','Penabung') NOT NULL,
  `status` enum('Calon','Aktif','Keluar') NOT NULL DEFAULT 'Calon',
  `telepon` varchar(30) NOT NULL DEFAULT '',
  `alamat` varchar(300) NOT NULL DEFAULT '',
  `tanggal_masuk` date NOT NULL,
  `tanggal_keluar` date DEFAULT NULL,
  `contoh` tinyint(1) NOT NULL DEFAULT 0,
  `dibuat_oleh` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `anggota_nomor_unique` (`nomor`),
  KEY `anggota_unit_kerja_id_foreign` (`unit_kerja_id`),
  KEY `anggota_dibuat_oleh_foreign` (`dibuat_oleh`),
  KEY `anggota_nama_index` (`nama`),
  KEY `anggota_status_index` (`status`),
  CONSTRAINT `anggota_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id`) ON DELETE SET NULL,
  CONSTRAINT `anggota_unit_kerja_id_foreign` FOREIGN KEY (`unit_kerja_id`) REFERENCES `unit_kerja` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `anggota_keluar`;
CREATE TABLE `anggota_keluar` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nomor` varchar(32) NOT NULL,
  `anggota_id` bigint(20) unsigned NOT NULL,
  `tanggal_keluar` date NOT NULL,
  `alasan` varchar(300) NOT NULL,
  `rincian` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`rincian`)),
  `akun_kode` varchar(16) NOT NULL,
  `shu` bigint(20) NOT NULL DEFAULT 0,
  `alasan_shu` varchar(300) DEFAULT NULL,
  `shu_menunggu` tinyint(1) NOT NULL DEFAULT 0,
  `rek_bank` varchar(60) DEFAULT NULL,
  `rek_nomor` varchar(40) DEFAULT NULL,
  `rek_nama` varchar(120) DEFAULT NULL,
  `hak` bigint(20) NOT NULL,
  `kewajiban` bigint(20) NOT NULL,
  `bersih` bigint(20) NOT NULL,
  `status` enum('Diajukan','Disetujui','Selesai','Ditolak','Dibatalkan') NOT NULL DEFAULT 'Diajukan',
  `catatan` varchar(300) DEFAULT NULL,
  `tanggal_bayar` date DEFAULT NULL,
  `referensi` varchar(80) DEFAULT NULL,
  `catatan_bayar` varchar(300) DEFAULT NULL,
  `riwayat` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`riwayat`)),
  `jurnal_id` bigint(20) unsigned DEFAULT NULL,
  `dibuat_oleh` bigint(20) unsigned NOT NULL,
  `dibayar_oleh` bigint(20) unsigned DEFAULT NULL,
  `diputuskan_oleh` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `anggota_keluar_nomor_unique` (`nomor`),
  KEY `anggota_keluar_anggota_id_foreign` (`anggota_id`),
  KEY `anggota_keluar_jurnal_id_foreign` (`jurnal_id`),
  KEY `anggota_keluar_dibuat_oleh_foreign` (`dibuat_oleh`),
  KEY `anggota_keluar_dibayar_oleh_foreign` (`dibayar_oleh`),
  KEY `anggota_keluar_diputuskan_oleh_foreign` (`diputuskan_oleh`),
  KEY `anggota_keluar_status_index` (`status`),
  KEY `anggota_keluar_akun_kode_foreign` (`akun_kode`),
  CONSTRAINT `anggota_keluar_akun_kode_foreign` FOREIGN KEY (`akun_kode`) REFERENCES `akun` (`kode`) ON UPDATE CASCADE,
  CONSTRAINT `anggota_keluar_anggota_id_foreign` FOREIGN KEY (`anggota_id`) REFERENCES `anggota` (`id`),
  CONSTRAINT `anggota_keluar_dibayar_oleh_foreign` FOREIGN KEY (`dibayar_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `anggota_keluar_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `anggota_keluar_diputuskan_oleh_foreign` FOREIGN KEY (`diputuskan_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `anggota_keluar_jurnal_id_foreign` FOREIGN KEY (`jurnal_id`) REFERENCES `jurnal` (`id`),
  CONSTRAINT `cek_keluar` CHECK (`bersih` = `hak` - `kewajiban` and `shu` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cache`;
CREATE TABLE `cache` (
  `key` varchar(255) NOT NULL,
  `value` mediumtext NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `cache_locks`;
CREATE TABLE `cache_locks` (
  `key` varchar(255) NOT NULL,
  `owner` varchar(255) NOT NULL,
  `expiration` bigint(20) NOT NULL,
  PRIMARY KEY (`key`),
  KEY `cache_locks_expiration_index` (`expiration`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `catatan_laporan`;
CREATE TABLE `catatan_laporan` (
  `periode` varchar(24) NOT NULL,
  `judul` varchar(200) NOT NULL,
  `isi` mediumtext NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`periode`),
  KEY `catatan_laporan_user_id_foreign` (`user_id`),
  CONSTRAINT `catatan_laporan_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `failed_jobs`;
CREATE TABLE `failed_jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `uuid` varchar(255) NOT NULL,
  `connection` varchar(255) NOT NULL,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `exception` longtext NOT NULL,
  `failed_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  UNIQUE KEY `failed_jobs_uuid_unique` (`uuid`),
  KEY `failed_jobs_connection_queue_failed_at_index` (`connection`,`queue`,`failed_at`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `jadwal_angsuran`;
CREATE TABLE `jadwal_angsuran` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `pinjaman_id` bigint(20) unsigned NOT NULL,
  `ke` smallint(5) unsigned NOT NULL,
  `jatuh_tempo` date NOT NULL,
  `pokok` bigint(20) NOT NULL,
  `jasa` bigint(20) NOT NULL,
  `sisa_sesudah` bigint(20) NOT NULL,
  `status` enum('belum','lunas','ditutup') NOT NULL DEFAULT 'belum',
  `pembayaran_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `jadwal_angsuran_pinjaman_id_ke_unique` (`pinjaman_id`,`ke`),
  KEY `jadwal_angsuran_status_jatuh_tempo_index` (`status`,`jatuh_tempo`),
  KEY `jadwal_angsuran_pembayaran_id_foreign` (`pembayaran_id`),
  CONSTRAINT `jadwal_angsuran_pembayaran_id_foreign` FOREIGN KEY (`pembayaran_id`) REFERENCES `pembayaran_pinjaman` (`id`),
  CONSTRAINT `jadwal_angsuran_pinjaman_id_foreign` FOREIGN KEY (`pinjaman_id`) REFERENCES `pinjaman` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cek_jadwal` CHECK (`pokok` >= 0 and `jasa` >= 0 and `sisa_sesudah` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `jenis_simpanan`;
CREATE TABLE `jenis_simpanan` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `kode` varchar(40) NOT NULL,
  `nama` varchar(100) NOT NULL,
  `akun_kode` varchar(16) NOT NULL,
  `kategori` enum('ekuitas','kewajiban') NOT NULL,
  `frekuensi` enum('sekali','bulanan') NOT NULL,
  `nominal` bigint(20) NOT NULL DEFAULT 0,
  `berlaku_mulai` date NOT NULL DEFAULT '2026-01-01',
  `hanya_aktif` tinyint(1) NOT NULL DEFAULT 0,
  `bawaan` tinyint(1) NOT NULL DEFAULT 0,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `jenis_simpanan_kode_unique` (`kode`),
  UNIQUE KEY `jenis_simpanan_akun_kode_unique` (`akun_kode`),
  CONSTRAINT `jenis_simpanan_akun_kode_foreign` FOREIGN KEY (`akun_kode`) REFERENCES `akun` (`kode`) ON UPDATE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `jenis_simpanan` (`id`,`kode`,`nama`,`akun_kode`,`kategori`,`frekuensi`,`nominal`,`berlaku_mulai`,`hanya_aktif`,`bawaan`,`aktif`,`created_at`,`updated_at`) VALUES
(1,'pokok','Simpanan Pokok','3101','ekuitas','bulanan',100000,'2026-01-01',1,1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
(2,'wajib','Simpanan Wajib','3102','ekuitas','sekali',10000,'2026-01-01',1,1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
(3,'hari_raya','Tabungan Hari Raya','2101','kewajiban','bulanan',50000,'2026-01-01',0,1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
(4,'pendidikan','Tabungan Pendidikan','2102','kewajiban','bulanan',50000,'2026-01-01',0,1,1,'2027-01-01 20:11:13','2027-01-01 20:11:13');

DROP TABLE IF EXISTS `jobs`;
CREATE TABLE `jobs` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `queue` varchar(255) NOT NULL,
  `payload` longtext NOT NULL,
  `attempts` smallint(5) unsigned NOT NULL,
  `reserved_at` int(10) unsigned DEFAULT NULL,
  `available_at` int(10) unsigned NOT NULL,
  `created_at` int(10) unsigned NOT NULL,
  PRIMARY KEY (`id`),
  KEY `jobs_queue_index` (`queue`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `job_batches`;
CREATE TABLE `job_batches` (
  `id` varchar(255) NOT NULL,
  `name` varchar(255) NOT NULL,
  `total_jobs` int(11) NOT NULL,
  `pending_jobs` int(11) NOT NULL,
  `failed_jobs` int(11) NOT NULL,
  `failed_job_ids` longtext NOT NULL,
  `options` mediumtext DEFAULT NULL,
  `cancelled_at` int(11) DEFAULT NULL,
  `created_at` int(11) NOT NULL,
  `finished_at` int(11) DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `jurnal`;
CREATE TABLE `jurnal` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nomor` varchar(32) NOT NULL,
  `tanggal` date NOT NULL,
  `sumber` varchar(40) NOT NULL,
  `keterangan` varchar(300) NOT NULL,
  `referensi` varchar(80) DEFAULT NULL,
  `total` bigint(20) NOT NULL,
  `membalik_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `jurnal_nomor_unique` (`nomor`),
  UNIQUE KEY `jurnal_membalik_id_unique` (`membalik_id`),
  KEY `jurnal_user_id_foreign` (`user_id`),
  KEY `jurnal_tanggal_index` (`tanggal`),
  KEY `jurnal_sumber_index` (`sumber`),
  CONSTRAINT `jurnal_membalik_id_foreign` FOREIGN KEY (`membalik_id`) REFERENCES `jurnal` (`id`),
  CONSTRAINT `jurnal_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `cek_jurnal_total` CHECK (`total` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `jurnal_baris`;
CREATE TABLE `jurnal_baris` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `jurnal_id` bigint(20) unsigned NOT NULL,
  `akun_kode` varchar(16) NOT NULL,
  `debit` bigint(20) NOT NULL DEFAULT 0,
  `kredit` bigint(20) NOT NULL DEFAULT 0,
  PRIMARY KEY (`id`),
  KEY `jurnal_baris_jurnal_id_foreign` (`jurnal_id`),
  KEY `jurnal_baris_akun_kode_foreign` (`akun_kode`),
  CONSTRAINT `jurnal_baris_akun_kode_foreign` FOREIGN KEY (`akun_kode`) REFERENCES `akun` (`kode`) ON UPDATE CASCADE,
  CONSTRAINT `jurnal_baris_jurnal_id_foreign` FOREIGN KEY (`jurnal_id`) REFERENCES `jurnal` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cek_baris_satu_sisi` CHECK (`debit` >= 0 and `kredit` >= 0 and `debit` = 0 <> (`kredit` = 0))
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `log_audit`;
CREATE TABLE `log_audit` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `pelaku` varchar(120) NOT NULL,
  `modul` varchar(40) NOT NULL,
  `aksi` varchar(20) NOT NULL DEFAULT 'tambah',
  `target` varchar(120) NOT NULL DEFAULT '',
  `ringkasan` varchar(500) NOT NULL,
  `alasan` varchar(300) DEFAULT NULL,
  `created_at` timestamp NOT NULL DEFAULT current_timestamp(),
  PRIMARY KEY (`id`),
  KEY `log_audit_user_id_foreign` (`user_id`),
  KEY `log_audit_modul_index` (`modul`),
  KEY `log_audit_aksi_index` (`aksi`),
  KEY `log_audit_created_at_index` (`created_at`),
  CONSTRAINT `log_audit_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `migrations`;
CREATE TABLE `migrations` (
  `id` int(10) unsigned NOT NULL AUTO_INCREMENT,
  `migration` varchar(255) NOT NULL,
  `batch` int(11) NOT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `migrations` (`id`,`migration`,`batch`) VALUES
(1,'0001_01_01_000000_create_users_table',1),
(2,'0001_01_01_000001_create_cache_table',1),
(3,'0001_01_01_000002_create_jobs_table',1),
(4,'2026_12_31_000001_buat_tabel_koperasi',1),
(5,'2027_01_01_000001_perkuat_relasi_data',1),
(6,'2027_01_01_000002_buat_tabel_anggaran',1),
(7,'2027_01_02_000001_shu_anggota_keluar_setelah_rat',1);

DROP TABLE IF EXISTS `nominal_anggota`;
CREATE TABLE `nominal_anggota` (
  `anggota_id` bigint(20) unsigned NOT NULL,
  `jenis_simpanan_id` bigint(20) unsigned NOT NULL,
  `nominal` bigint(20) NOT NULL,
  PRIMARY KEY (`anggota_id`,`jenis_simpanan_id`),
  KEY `nominal_anggota_jenis_simpanan_id_foreign` (`jenis_simpanan_id`),
  CONSTRAINT `nominal_anggota_anggota_id_foreign` FOREIGN KEY (`anggota_id`) REFERENCES `anggota` (`id`) ON DELETE CASCADE,
  CONSTRAINT `nominal_anggota_jenis_simpanan_id_foreign` FOREIGN KEY (`jenis_simpanan_id`) REFERENCES `jenis_simpanan` (`id`) ON DELETE CASCADE
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `nomor_dokumen`;
CREATE TABLE `nomor_dokumen` (
  `kunci` varchar(40) NOT NULL,
  `terakhir` int(10) unsigned NOT NULL DEFAULT 0,
  PRIMARY KEY (`kunci`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `nomor_dokumen` (`kunci`,`terakhir`) VALUES
('buku',0);

DROP TABLE IF EXISTS `password_reset_tokens`;
CREATE TABLE `password_reset_tokens` (
  `email` varchar(255) NOT NULL,
  `token` varchar(255) NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`email`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `pembayaran_pinjaman`;
CREATE TABLE `pembayaran_pinjaman` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `pinjaman_id` bigint(20) unsigned NOT NULL,
  `anggota_id` bigint(20) unsigned NOT NULL,
  `jenis` enum('angsuran','pelunasan','topup','keluar') NOT NULL,
  `ke` smallint(5) unsigned NOT NULL DEFAULT 0,
  `pokok` bigint(20) NOT NULL,
  `jasa` bigint(20) NOT NULL,
  `keterangan` varchar(300) NOT NULL DEFAULT '',
  `tanggal` date NOT NULL,
  `akun_kode` varchar(16) DEFAULT NULL,
  `jurnal_id` bigint(20) unsigned NOT NULL,
  `membalik_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pembayaran_pinjaman_membalik_id_unique` (`membalik_id`),
  KEY `pembayaran_pinjaman_pinjaman_id_foreign` (`pinjaman_id`),
  KEY `pembayaran_pinjaman_anggota_id_foreign` (`anggota_id`),
  KEY `pembayaran_pinjaman_jurnal_id_foreign` (`jurnal_id`),
  KEY `pembayaran_pinjaman_user_id_foreign` (`user_id`),
  KEY `pembayaran_pinjaman_tanggal_index` (`tanggal`),
  KEY `pembayaran_pinjaman_akun_kode_foreign` (`akun_kode`),
  CONSTRAINT `pembayaran_pinjaman_akun_kode_foreign` FOREIGN KEY (`akun_kode`) REFERENCES `akun` (`kode`) ON UPDATE CASCADE,
  CONSTRAINT `pembayaran_pinjaman_anggota_id_foreign` FOREIGN KEY (`anggota_id`) REFERENCES `anggota` (`id`),
  CONSTRAINT `pembayaran_pinjaman_jurnal_id_foreign` FOREIGN KEY (`jurnal_id`) REFERENCES `jurnal` (`id`),
  CONSTRAINT `pembayaran_pinjaman_membalik_id_foreign` FOREIGN KEY (`membalik_id`) REFERENCES `pembayaran_pinjaman` (`id`),
  CONSTRAINT `pembayaran_pinjaman_pinjaman_id_foreign` FOREIGN KEY (`pinjaman_id`) REFERENCES `pinjaman` (`id`),
  CONSTRAINT `pembayaran_pinjaman_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `pembayaran_talangan`;
CREATE TABLE `pembayaran_talangan` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `talangan_id` bigint(20) unsigned NOT NULL,
  `anggota_id` bigint(20) unsigned NOT NULL,
  `pokok` bigint(20) NOT NULL,
  `jasa` bigint(20) NOT NULL,
  `sisa_sesudah` bigint(20) NOT NULL DEFAULT 0,
  `keterangan` varchar(300) NOT NULL DEFAULT '',
  `tanggal` date NOT NULL,
  `akun_kode` varchar(16) DEFAULT NULL,
  `jurnal_id` bigint(20) unsigned NOT NULL,
  `membalik_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pembayaran_talangan_membalik_id_unique` (`membalik_id`),
  KEY `pembayaran_talangan_talangan_id_foreign` (`talangan_id`),
  KEY `pembayaran_talangan_anggota_id_foreign` (`anggota_id`),
  KEY `pembayaran_talangan_jurnal_id_foreign` (`jurnal_id`),
  KEY `pembayaran_talangan_user_id_foreign` (`user_id`),
  KEY `pembayaran_talangan_tanggal_index` (`tanggal`),
  KEY `pembayaran_talangan_akun_kode_foreign` (`akun_kode`),
  CONSTRAINT `pembayaran_talangan_akun_kode_foreign` FOREIGN KEY (`akun_kode`) REFERENCES `akun` (`kode`) ON UPDATE CASCADE,
  CONSTRAINT `pembayaran_talangan_anggota_id_foreign` FOREIGN KEY (`anggota_id`) REFERENCES `anggota` (`id`),
  CONSTRAINT `pembayaran_talangan_jurnal_id_foreign` FOREIGN KEY (`jurnal_id`) REFERENCES `jurnal` (`id`),
  CONSTRAINT `pembayaran_talangan_membalik_id_foreign` FOREIGN KEY (`membalik_id`) REFERENCES `pembayaran_talangan` (`id`),
  CONSTRAINT `pembayaran_talangan_talangan_id_foreign` FOREIGN KEY (`talangan_id`) REFERENCES `talangan` (`id`),
  CONSTRAINT `pembayaran_talangan_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `pencairan`;
CREATE TABLE `pencairan` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nomor` varchar(32) NOT NULL,
  `jenis_simpanan_id` bigint(20) unsigned NOT NULL,
  `akun_kode` varchar(16) NOT NULL,
  `tanggal` date NOT NULL,
  `total` bigint(20) NOT NULL,
  `keterangan` varchar(300) NOT NULL DEFAULT '',
  `status` enum('Diajukan','Selesai','Ditolak','Dibatalkan') NOT NULL DEFAULT 'Diajukan',
  `alasan_tolak` varchar(300) DEFAULT NULL,
  `jurnal_id` bigint(20) unsigned DEFAULT NULL,
  `dibuat_oleh` bigint(20) unsigned NOT NULL,
  `diputuskan_oleh` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pencairan_nomor_unique` (`nomor`),
  KEY `pencairan_jenis_simpanan_id_foreign` (`jenis_simpanan_id`),
  KEY `pencairan_jurnal_id_foreign` (`jurnal_id`),
  KEY `pencairan_dibuat_oleh_foreign` (`dibuat_oleh`),
  KEY `pencairan_diputuskan_oleh_foreign` (`diputuskan_oleh`),
  KEY `pencairan_status_index` (`status`),
  KEY `pencairan_akun_kode_foreign` (`akun_kode`),
  CONSTRAINT `pencairan_akun_kode_foreign` FOREIGN KEY (`akun_kode`) REFERENCES `akun` (`kode`) ON UPDATE CASCADE,
  CONSTRAINT `pencairan_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `pencairan_diputuskan_oleh_foreign` FOREIGN KEY (`diputuskan_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `pencairan_jenis_simpanan_id_foreign` FOREIGN KEY (`jenis_simpanan_id`) REFERENCES `jenis_simpanan` (`id`),
  CONSTRAINT `pencairan_jurnal_id_foreign` FOREIGN KEY (`jurnal_id`) REFERENCES `jurnal` (`id`),
  CONSTRAINT `cek_pencairan_total` CHECK (`total` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `pencairan_item`;
CREATE TABLE `pencairan_item` (
  `pencairan_id` bigint(20) unsigned NOT NULL,
  `anggota_id` bigint(20) unsigned NOT NULL,
  `nominal` bigint(20) NOT NULL,
  PRIMARY KEY (`pencairan_id`,`anggota_id`),
  KEY `pencairan_item_anggota_id_foreign` (`anggota_id`),
  CONSTRAINT `pencairan_item_anggota_id_foreign` FOREIGN KEY (`anggota_id`) REFERENCES `anggota` (`id`),
  CONSTRAINT `pencairan_item_pencairan_id_foreign` FOREIGN KEY (`pencairan_id`) REFERENCES `pencairan` (`id`) ON DELETE CASCADE,
  CONSTRAINT `cek_pencairan_item` CHECK (`nominal` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `pengaturan`;
CREATE TABLE `pengaturan` (
  `kunci` varchar(40) NOT NULL,
  `nilai` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`nilai`)),
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`kunci`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `pengurus`;
CREATE TABLE `pengurus` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `anggota_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `nama` varchar(120) NOT NULL,
  `jabatan` varchar(80) NOT NULL,
  `urutan` smallint(5) unsigned NOT NULL DEFAULT 0,
  `ttd` varchar(200) DEFAULT NULL,
  `mulai` date NOT NULL,
  `selesai` date NOT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `pengurus_anggota_id_foreign` (`anggota_id`),
  KEY `pengurus_user_id_foreign` (`user_id`),
  CONSTRAINT `pengurus_anggota_id_foreign` FOREIGN KEY (`anggota_id`) REFERENCES `anggota` (`id`) ON DELETE SET NULL,
  CONSTRAINT `pengurus_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`) ON DELETE SET NULL
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `peran`;
CREATE TABLE `peran` (
  `id` varchar(40) NOT NULL,
  `nama` varchar(80) NOT NULL,
  `deskripsi` varchar(200) NOT NULL DEFAULT '',
  `cakupan` enum('semua','sendiri') NOT NULL DEFAULT 'semua',
  `izin` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`izin`)),
  `bawaan` tinyint(1) NOT NULL DEFAULT 0,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `peran` (`id`,`nama`,`deskripsi`,`cakupan`,`izin`,`bawaan`,`created_at`,`updated_at`) VALUES
('anggota','Anggota','Hanya melihat data keanggotaan miliknya sendiri dan boleh mengajukan pinjaman.','sendiri','[\"dasbor.lihat\",\"keanggotaan_data.lihat\",\"keanggotaan_data.cetak\",\"pinjaman_pengajuan.lihat\",\"pinjaman_pengajuan.tambah\",\"pinjaman_pengajuan.cetak\"]',1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('bendahara','Bendahara','Mengelola keanggotaan, simpanan, pinjaman, kas dan bank, menghitung SHU, daftar akun, dan tutup buku.','semua','[\"dasbor.lihat\",\"dasbor.cetak\",\"keanggotaan_data.lihat\",\"keanggotaan_data.tambah\",\"keanggotaan_data.ubah\",\"keanggotaan_data.batalkan\",\"keanggotaan_data.cetak\",\"keanggotaan_pendaftaran.lihat\",\"keanggotaan_pendaftaran.tambah\",\"keanggotaan_pendaftaran.ubah\",\"keanggotaan_pendaftaran.batalkan\",\"keanggotaan_pendaftaran.cetak\",\"keanggotaan_keluar.lihat\",\"keanggotaan_keluar.tambah\",\"keanggotaan_keluar.ubah\",\"keanggotaan_keluar.batalkan\",\"keanggotaan_keluar.cetak\",\"simpanan.lihat\",\"simpanan.tambah\",\"simpanan.ubah\",\"simpanan.batalkan\",\"simpanan.cetak\",\"pinjaman_pengajuan.lihat\",\"pinjaman_pengajuan.tambah\",\"pinjaman_pengajuan.ubah\",\"pinjaman_pengajuan.batalkan\",\"pinjaman_pengajuan.cetak\",\"pinjaman.lihat\",\"pinjaman.tambah\",\"pinjaman.ubah\",\"pinjaman.batalkan\",\"pinjaman.cetak\",\"kas_bank.lihat\",\"kas_bank.tambah\",\"kas_bank.ubah\",\"kas_bank.batalkan\",\"kas_bank.cetak\",\"shu.lihat\",\"shu.tambah\",\"shu.ubah\",\"shu.batalkan\",\"shu.cetak\",\"laporan.lihat\",\"laporan.tambah\",\"laporan.ubah\",\"laporan.cetak\",\"pengaturan_akun.lihat\",\"pengaturan_akun.tambah\",\"pengaturan_akun.ubah\",\"pengaturan_akun.cetak\",\"pengaturan_tutup_buku.lihat\",\"pengaturan_tutup_buku.tambah\",\"pengaturan_tutup_buku.ubah\",\"pengaturan_tutup_buku.cetak\",\"pengaturan_log.lihat\",\"pengaturan_log.cetak\"]',1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('ketua','Ketua','Melihat seluruh data dan laporan, menyetujui pinjaman, pencairan, pengeluaran, anggota keluar, dan mengesahkan SHU.','semua','[\"dasbor.lihat\",\"dasbor.cetak\",\"keanggotaan_data.lihat\",\"keanggotaan_data.cetak\",\"keanggotaan_pendaftaran.lihat\",\"keanggotaan_pendaftaran.setujui\",\"keanggotaan_pendaftaran.cetak\",\"keanggotaan_keluar.lihat\",\"keanggotaan_keluar.setujui\",\"keanggotaan_keluar.cetak\",\"simpanan.lihat\",\"simpanan.setujui\",\"simpanan.cetak\",\"pinjaman_pengajuan.lihat\",\"pinjaman_pengajuan.setujui\",\"pinjaman_pengajuan.cetak\",\"pinjaman.lihat\",\"pinjaman.setujui\",\"pinjaman.cetak\",\"kas_bank.lihat\",\"kas_bank.setujui\",\"kas_bank.cetak\",\"shu.lihat\",\"shu.setujui\",\"shu.cetak\",\"laporan.lihat\",\"laporan.setujui\",\"laporan.cetak\",\"pengaturan_umum.lihat\",\"pengaturan_umum.cetak\",\"pengaturan_akun.lihat\",\"pengaturan_akun.cetak\",\"pengaturan_tutup_buku.lihat\",\"pengaturan_tutup_buku.cetak\",\"pengaturan_log.lihat\",\"pengaturan_log.cetak\"]',1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('pengawas','Pengawas','Membaca seluruh data, laporan, dan log aktivitas, serta memeriksa draf SHU.','semua','[\"dasbor.lihat\",\"dasbor.cetak\",\"keanggotaan_data.lihat\",\"keanggotaan_data.cetak\",\"keanggotaan_pendaftaran.lihat\",\"keanggotaan_pendaftaran.cetak\",\"keanggotaan_keluar.lihat\",\"keanggotaan_keluar.cetak\",\"simpanan.lihat\",\"simpanan.cetak\",\"pinjaman_pengajuan.lihat\",\"pinjaman_pengajuan.cetak\",\"pinjaman.lihat\",\"pinjaman.cetak\",\"kas_bank.lihat\",\"kas_bank.cetak\",\"shu.lihat\",\"shu.cetak\",\"laporan.lihat\",\"laporan.cetak\",\"pengaturan_umum.lihat\",\"pengaturan_umum.cetak\",\"pengaturan_akun.lihat\",\"pengaturan_akun.cetak\",\"pengaturan_tutup_buku.lihat\",\"pengaturan_tutup_buku.cetak\",\"pengaturan_log.lihat\",\"pengaturan_log.cetak\",\"pengaturan_pengguna.lihat\",\"pengaturan_peran.lihat\"]',1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('petugas','Petugas','Melakukan input transaksi harian dan mencetak laporan harian tanpa menyetujui atau mengubah peran.','semua','[\"dasbor.lihat\",\"keanggotaan_data.lihat\",\"keanggotaan_data.tambah\",\"keanggotaan_data.cetak\",\"keanggotaan_pendaftaran.lihat\",\"keanggotaan_pendaftaran.tambah\",\"keanggotaan_pendaftaran.cetak\",\"simpanan.lihat\",\"simpanan.tambah\",\"simpanan.cetak\",\"pinjaman_pengajuan.lihat\",\"pinjaman_pengajuan.tambah\",\"pinjaman_pengajuan.cetak\",\"pinjaman.lihat\",\"pinjaman.tambah\",\"pinjaman.cetak\",\"kas_bank.lihat\",\"kas_bank.tambah\",\"kas_bank.cetak\",\"laporan.lihat\",\"laporan.cetak\"]',1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
('super_admin','Super Admin','Hak akses penuh untuk mengelola seluruh menu, pengguna, peran, dan keamanan sistem.','semua','[\"dasbor.lihat\",\"dasbor.tambah\",\"dasbor.ubah\",\"dasbor.batalkan\",\"dasbor.setujui\",\"dasbor.cetak\",\"keanggotaan_data.lihat\",\"keanggotaan_data.tambah\",\"keanggotaan_data.ubah\",\"keanggotaan_data.batalkan\",\"keanggotaan_data.setujui\",\"keanggotaan_data.cetak\",\"keanggotaan_pendaftaran.lihat\",\"keanggotaan_pendaftaran.tambah\",\"keanggotaan_pendaftaran.ubah\",\"keanggotaan_pendaftaran.batalkan\",\"keanggotaan_pendaftaran.setujui\",\"keanggotaan_pendaftaran.cetak\",\"keanggotaan_keluar.lihat\",\"keanggotaan_keluar.tambah\",\"keanggotaan_keluar.ubah\",\"keanggotaan_keluar.batalkan\",\"keanggotaan_keluar.setujui\",\"keanggotaan_keluar.cetak\",\"simpanan.lihat\",\"simpanan.tambah\",\"simpanan.ubah\",\"simpanan.batalkan\",\"simpanan.setujui\",\"simpanan.cetak\",\"pinjaman_pengajuan.lihat\",\"pinjaman_pengajuan.tambah\",\"pinjaman_pengajuan.ubah\",\"pinjaman_pengajuan.batalkan\",\"pinjaman_pengajuan.setujui\",\"pinjaman_pengajuan.cetak\",\"pinjaman.lihat\",\"pinjaman.tambah\",\"pinjaman.ubah\",\"pinjaman.batalkan\",\"pinjaman.setujui\",\"pinjaman.cetak\",\"kas_bank.lihat\",\"kas_bank.tambah\",\"kas_bank.ubah\",\"kas_bank.batalkan\",\"kas_bank.setujui\",\"kas_bank.cetak\",\"shu.lihat\",\"shu.tambah\",\"shu.ubah\",\"shu.batalkan\",\"shu.setujui\",\"shu.cetak\",\"laporan.lihat\",\"laporan.tambah\",\"laporan.ubah\",\"laporan.batalkan\",\"laporan.setujui\",\"laporan.cetak\",\"pengaturan_umum.lihat\",\"pengaturan_umum.tambah\",\"pengaturan_umum.ubah\",\"pengaturan_umum.batalkan\",\"pengaturan_umum.setujui\",\"pengaturan_umum.cetak\",\"pengaturan_akun.lihat\",\"pengaturan_akun.tambah\",\"pengaturan_akun.ubah\",\"pengaturan_akun.batalkan\",\"pengaturan_akun.setujui\",\"pengaturan_akun.cetak\",\"pengaturan_tutup_buku.lihat\",\"pengaturan_tutup_buku.tambah\",\"pengaturan_tutup_buku.ubah\",\"pengaturan_tutup_buku.batalkan\",\"pengaturan_tutup_buku.setujui\",\"pengaturan_tutup_buku.cetak\",\"pengaturan_pengguna.lihat\",\"pengaturan_pengguna.tambah\",\"pengaturan_pengguna.ubah\",\"pengaturan_pengguna.batalkan\",\"pengaturan_pengguna.setujui\",\"pengaturan_pengguna.cetak\",\"pengaturan_peran.lihat\",\"pengaturan_peran.tambah\",\"pengaturan_peran.ubah\",\"pengaturan_peran.batalkan\",\"pengaturan_peran.setujui\",\"pengaturan_peran.cetak\",\"pengaturan_log.lihat\",\"pengaturan_log.tambah\",\"pengaturan_log.ubah\",\"pengaturan_log.batalkan\",\"pengaturan_log.setujui\",\"pengaturan_log.cetak\"]',1,'2027-01-01 20:11:13','2027-01-01 20:11:13');

DROP TABLE IF EXISTS `periode_tutup`;
CREATE TABLE `periode_tutup` (
  `periode` char(7) NOT NULL,
  `catatan` varchar(300) NOT NULL DEFAULT '',
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`periode`),
  KEY `periode_tutup_user_id_foreign` (`user_id`),
  CONSTRAINT `periode_tutup_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `pinjaman`;
CREATE TABLE `pinjaman` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nomor` varchar(32) NOT NULL,
  `anggota_id` bigint(20) unsigned NOT NULL,
  `pokok` bigint(20) NOT NULL,
  `tenor` smallint(5) unsigned NOT NULL,
  `jasa_persen` decimal(6,3) NOT NULL,
  `bulat` int(10) unsigned NOT NULL DEFAULT 100,
  `pokok_bulanan` bigint(20) NOT NULL,
  `jasa_bulanan` bigint(20) NOT NULL,
  `status` enum('Diajukan','Disetujui','Ditolak','Dibatalkan','Berjalan','Lunas') NOT NULL DEFAULT 'Diajukan',
  `cara_lunas` enum('angsuran','dipercepat','topup','keluar') DEFAULT NULL,
  `angsuran_dibayar` smallint(5) unsigned NOT NULL DEFAULT 0,
  `sisa_pokok` bigint(20) NOT NULL DEFAULT 0,
  `tanggal_ajukan` date NOT NULL,
  `tanggal_setuju` date DEFAULT NULL,
  `tanggal_cair` date DEFAULT NULL,
  `tanggal_lunas` date DEFAULT NULL,
  `akun_kode` varchar(16) NOT NULL,
  `keperluan` varchar(300) NOT NULL DEFAULT '',
  `alasan_tolak` varchar(300) DEFAULT NULL,
  `jurnal_cair_id` bigint(20) unsigned DEFAULT NULL,
  `dibuat_oleh` bigint(20) unsigned NOT NULL,
  `diputuskan_oleh` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `pinjaman_nomor_unique` (`nomor`),
  KEY `pinjaman_anggota_id_foreign` (`anggota_id`),
  KEY `pinjaman_jurnal_cair_id_foreign` (`jurnal_cair_id`),
  KEY `pinjaman_dibuat_oleh_foreign` (`dibuat_oleh`),
  KEY `pinjaman_diputuskan_oleh_foreign` (`diputuskan_oleh`),
  KEY `pinjaman_status_index` (`status`),
  KEY `pinjaman_akun_kode_foreign` (`akun_kode`),
  CONSTRAINT `pinjaman_akun_kode_foreign` FOREIGN KEY (`akun_kode`) REFERENCES `akun` (`kode`) ON UPDATE CASCADE,
  CONSTRAINT `pinjaman_anggota_id_foreign` FOREIGN KEY (`anggota_id`) REFERENCES `anggota` (`id`),
  CONSTRAINT `pinjaman_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `pinjaman_diputuskan_oleh_foreign` FOREIGN KEY (`diputuskan_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `pinjaman_jurnal_cair_id_foreign` FOREIGN KEY (`jurnal_cair_id`) REFERENCES `jurnal` (`id`),
  CONSTRAINT `cek_pinjaman` CHECK (`pokok` > 0 and `tenor` > 0 and `sisa_pokok` >= 0),
  CONSTRAINT `cek_pinjaman_sisa` CHECK (`sisa_pokok` <= `pokok` and `angsuran_dibayar` <= `tenor`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `rekonsiliasi`;
CREATE TABLE `rekonsiliasi` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `kas_buku` bigint(20) NOT NULL,
  `kas_fisik` bigint(20) NOT NULL,
  `bank_buku` bigint(20) NOT NULL,
  `bank_koran` bigint(20) NOT NULL,
  `catatan` varchar(300) NOT NULL DEFAULT '',
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `rekonsiliasi_user_id_foreign` (`user_id`),
  CONSTRAINT `rekonsiliasi_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `riwayat_jenis`;
CREATE TABLE `riwayat_jenis` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `anggota_id` bigint(20) unsigned NOT NULL,
  `jenis_lama` enum('Aktif','Penabung') NOT NULL,
  `jenis_baru` enum('Aktif','Penabung') NOT NULL,
  `tanggal` date NOT NULL,
  `alasan` varchar(300) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `riwayat_jenis_anggota_id_foreign` (`anggota_id`),
  KEY `riwayat_jenis_user_id_foreign` (`user_id`),
  CONSTRAINT `riwayat_jenis_anggota_id_foreign` FOREIGN KEY (`anggota_id`) REFERENCES `anggota` (`id`) ON DELETE CASCADE,
  CONSTRAINT `riwayat_jenis_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `saldo_awal`;
CREATE TABLE `saldo_awal` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tanggal` date NOT NULL,
  `ringkasan` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`ringkasan`)),
  `dibatalkan` tinyint(1) NOT NULL DEFAULT 0,
  `alasan_batal` varchar(300) DEFAULT NULL,
  `jurnal_id` bigint(20) unsigned NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  KEY `saldo_awal_jurnal_id_foreign` (`jurnal_id`),
  KEY `saldo_awal_user_id_foreign` (`user_id`),
  CONSTRAINT `saldo_awal_jurnal_id_foreign` FOREIGN KEY (`jurnal_id`) REFERENCES `jurnal` (`id`),
  CONSTRAINT `saldo_awal_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `sessions`;
CREATE TABLE `sessions` (
  `id` varchar(255) NOT NULL,
  `user_id` bigint(20) unsigned DEFAULT NULL,
  `ip_address` varchar(45) DEFAULT NULL,
  `user_agent` text DEFAULT NULL,
  `payload` longtext NOT NULL,
  `last_activity` int(11) NOT NULL,
  PRIMARY KEY (`id`),
  KEY `sessions_user_id_index` (`user_id`),
  KEY `sessions_last_activity_index` (`last_activity`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `shu_pengaturan`;
CREATE TABLE `shu_pengaturan` (
  `tahun` smallint(5) unsigned NOT NULL,
  `pengurus` decimal(7,4) NOT NULL,
  `souvenir` decimal(7,4) NOT NULL,
  `cadangan` decimal(7,4) NOT NULL,
  `anggota` decimal(7,4) NOT NULL,
  `modal` decimal(7,4) NOT NULL,
  `jasa` decimal(7,4) NOT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`tahun`),
  KEY `shu_pengaturan_user_id_foreign` (`user_id`),
  CONSTRAINT `shu_pengaturan_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `shu_rincian`;
CREATE TABLE `shu_rincian` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `tahun` smallint(5) unsigned NOT NULL,
  `anggota_id` bigint(20) unsigned NOT NULL,
  `modal` bigint(20) NOT NULL,
  `jasa` bigint(20) NOT NULL,
  `shu_modal` bigint(20) NOT NULL,
  `shu_jasa` bigint(20) NOT NULL,
  `nominal` bigint(20) NOT NULL,
  `metode` enum('tunai','transfer','tabungan') DEFAULT NULL,
  `tanggal_bayar` date DEFAULT NULL,
  `jurnal_id` bigint(20) unsigned DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `shu_rincian_tahun_anggota_id_unique` (`tahun`,`anggota_id`),
  KEY `shu_rincian_anggota_id_foreign` (`anggota_id`),
  KEY `shu_rincian_jurnal_id_foreign` (`jurnal_id`),
  CONSTRAINT `shu_rincian_anggota_id_foreign` FOREIGN KEY (`anggota_id`) REFERENCES `anggota` (`id`),
  CONSTRAINT `shu_rincian_jurnal_id_foreign` FOREIGN KEY (`jurnal_id`) REFERENCES `jurnal` (`id`),
  CONSTRAINT `shu_rincian_tahun_foreign` FOREIGN KEY (`tahun`) REFERENCES `shu_tahunan` (`tahun`) ON DELETE CASCADE,
  CONSTRAINT `cek_shu_rincian` CHECK (`nominal` >= 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `shu_tahunan`;
CREATE TABLE `shu_tahunan` (
  `tahun` smallint(5) unsigned NOT NULL,
  `status` enum('Draf','Diperiksa','Disahkan','Dibayar') NOT NULL DEFAULT 'Draf',
  `hasil` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin NOT NULL CHECK (json_valid(`hasil`)),
  `catatan_pengawas` varchar(500) DEFAULT NULL,
  `catatan_rat` varchar(500) DEFAULT NULL,
  `tanggal_sah` date DEFAULT NULL,
  `jurnal_id` bigint(20) unsigned DEFAULT NULL,
  `dibuat_oleh` bigint(20) unsigned NOT NULL,
  `diperiksa_oleh` bigint(20) unsigned DEFAULT NULL,
  `disahkan_oleh` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`tahun`),
  KEY `shu_tahunan_jurnal_id_foreign` (`jurnal_id`),
  KEY `shu_tahunan_dibuat_oleh_foreign` (`dibuat_oleh`),
  KEY `shu_tahunan_diperiksa_oleh_foreign` (`diperiksa_oleh`),
  KEY `shu_tahunan_disahkan_oleh_foreign` (`disahkan_oleh`),
  CONSTRAINT `shu_tahunan_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `shu_tahunan_diperiksa_oleh_foreign` FOREIGN KEY (`diperiksa_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `shu_tahunan_disahkan_oleh_foreign` FOREIGN KEY (`disahkan_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `shu_tahunan_jurnal_id_foreign` FOREIGN KEY (`jurnal_id`) REFERENCES `jurnal` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `talangan`;
CREATE TABLE `talangan` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nomor` varchar(32) NOT NULL,
  `anggota_id` bigint(20) unsigned NOT NULL,
  `nominal` bigint(20) NOT NULL,
  `jasa_persen` decimal(6,3) NOT NULL,
  `hari` smallint(5) unsigned NOT NULL,
  `status` enum('Diajukan','Disetujui','Ditolak','Dibatalkan','Berjalan','Lunas') NOT NULL DEFAULT 'Diajukan',
  `keperluan` varchar(200) NOT NULL,
  `metode` enum('sekaligus_potong_gaji','bertahap','tunai_transfer') NOT NULL DEFAULT 'sekaligus_potong_gaji',
  `rencana_potongan` bigint(20) DEFAULT NULL,
  `catatan` varchar(300) NOT NULL DEFAULT '',
  `pokok_dibayar` bigint(20) NOT NULL DEFAULT 0,
  `jasa_dibayar` bigint(20) NOT NULL DEFAULT 0,
  `tanggal_ajukan` date NOT NULL,
  `tanggal_periksa` date DEFAULT NULL,
  `tanggal_setuju` date DEFAULT NULL,
  `tanggal_cair` date DEFAULT NULL,
  `jatuh_tempo` date DEFAULT NULL,
  `tanggal_lunas` date DEFAULT NULL,
  `akun_kode` varchar(16) NOT NULL,
  `alasan_tolak` varchar(300) DEFAULT NULL,
  `jurnal_cair_id` bigint(20) unsigned DEFAULT NULL,
  `dibuat_oleh` bigint(20) unsigned NOT NULL,
  `diputuskan_oleh` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `talangan_nomor_unique` (`nomor`),
  KEY `talangan_anggota_id_foreign` (`anggota_id`),
  KEY `talangan_jurnal_cair_id_foreign` (`jurnal_cair_id`),
  KEY `talangan_dibuat_oleh_foreign` (`dibuat_oleh`),
  KEY `talangan_diputuskan_oleh_foreign` (`diputuskan_oleh`),
  KEY `talangan_status_index` (`status`),
  KEY `talangan_akun_kode_foreign` (`akun_kode`),
  CONSTRAINT `talangan_akun_kode_foreign` FOREIGN KEY (`akun_kode`) REFERENCES `akun` (`kode`) ON UPDATE CASCADE,
  CONSTRAINT `talangan_anggota_id_foreign` FOREIGN KEY (`anggota_id`) REFERENCES `anggota` (`id`),
  CONSTRAINT `talangan_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `talangan_diputuskan_oleh_foreign` FOREIGN KEY (`diputuskan_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `talangan_jurnal_cair_id_foreign` FOREIGN KEY (`jurnal_cair_id`) REFERENCES `jurnal` (`id`),
  CONSTRAINT `cek_talangan` CHECK (`nominal` > 0 and `pokok_dibayar` between 0 and `nominal`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `topup`;
CREATE TABLE `topup` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nomor` varchar(32) NOT NULL,
  `pinjaman_lama_id` bigint(20) unsigned NOT NULL,
  `pinjaman_baru_id` bigint(20) unsigned DEFAULT NULL,
  `anggota_id` bigint(20) unsigned NOT NULL,
  `pokok` bigint(20) NOT NULL,
  `tenor` smallint(5) unsigned NOT NULL,
  `pelunasan` bigint(20) NOT NULL DEFAULT 0,
  `diterima` bigint(20) NOT NULL DEFAULT 0,
  `akun_kode` varchar(16) NOT NULL,
  `keperluan` varchar(300) NOT NULL DEFAULT '',
  `status` enum('Draf','Diajukan','Diperiksa','Selesai','Ditolak','Dibatalkan') NOT NULL DEFAULT 'Diajukan',
  `rincian` longtext CHARACTER SET utf8mb4 COLLATE utf8mb4_bin DEFAULT NULL CHECK (json_valid(`rincian`)),
  `tanggal_ajukan` date NOT NULL,
  `tanggal_periksa` date DEFAULT NULL,
  `tanggal_setuju` date DEFAULT NULL,
  `tanggal_cair` date DEFAULT NULL,
  `alasan_tolak` varchar(300) DEFAULT NULL,
  `dibuat_oleh` bigint(20) unsigned NOT NULL,
  `diputuskan_oleh` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `topup_nomor_unique` (`nomor`),
  KEY `topup_pinjaman_lama_id_foreign` (`pinjaman_lama_id`),
  KEY `topup_pinjaman_baru_id_foreign` (`pinjaman_baru_id`),
  KEY `topup_anggota_id_foreign` (`anggota_id`),
  KEY `topup_dibuat_oleh_foreign` (`dibuat_oleh`),
  KEY `topup_diputuskan_oleh_foreign` (`diputuskan_oleh`),
  KEY `topup_status_index` (`status`),
  KEY `topup_akun_kode_foreign` (`akun_kode`),
  CONSTRAINT `topup_akun_kode_foreign` FOREIGN KEY (`akun_kode`) REFERENCES `akun` (`kode`) ON UPDATE CASCADE,
  CONSTRAINT `topup_anggota_id_foreign` FOREIGN KEY (`anggota_id`) REFERENCES `anggota` (`id`),
  CONSTRAINT `topup_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `topup_diputuskan_oleh_foreign` FOREIGN KEY (`diputuskan_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `topup_pinjaman_baru_id_foreign` FOREIGN KEY (`pinjaman_baru_id`) REFERENCES `pinjaman` (`id`),
  CONSTRAINT `topup_pinjaman_lama_id_foreign` FOREIGN KEY (`pinjaman_lama_id`) REFERENCES `pinjaman` (`id`),
  CONSTRAINT `cek_topup` CHECK (`pokok` > 0 and `tenor` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `transaksi_kas`;
CREATE TABLE `transaksi_kas` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nomor` varchar(32) NOT NULL,
  `tipe` enum('penerimaan','pengeluaran','setor_bank','tarik_bank','bunga_bank','pajak_bank') NOT NULL,
  `tanggal` date NOT NULL,
  `akun_debit` varchar(16) NOT NULL,
  `akun_kredit` varchar(16) NOT NULL,
  `nominal` bigint(20) NOT NULL,
  `keterangan` varchar(300) NOT NULL,
  `bukti` varchar(200) DEFAULT NULL,
  `status` enum('Diajukan','Selesai','Ditolak','Dibatalkan') NOT NULL DEFAULT 'Diajukan',
  `alasan` varchar(300) DEFAULT NULL,
  `jurnal_id` bigint(20) unsigned DEFAULT NULL,
  `dibuat_oleh` bigint(20) unsigned NOT NULL,
  `diputuskan_oleh` bigint(20) unsigned DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transaksi_kas_nomor_unique` (`nomor`),
  KEY `transaksi_kas_jurnal_id_foreign` (`jurnal_id`),
  KEY `transaksi_kas_dibuat_oleh_foreign` (`dibuat_oleh`),
  KEY `transaksi_kas_diputuskan_oleh_foreign` (`diputuskan_oleh`),
  KEY `transaksi_kas_akun_debit_foreign` (`akun_debit`),
  KEY `transaksi_kas_akun_kredit_foreign` (`akun_kredit`),
  KEY `transaksi_kas_tanggal_index` (`tanggal`),
  KEY `transaksi_kas_status_index` (`status`),
  CONSTRAINT `transaksi_kas_akun_debit_foreign` FOREIGN KEY (`akun_debit`) REFERENCES `akun` (`kode`) ON UPDATE CASCADE,
  CONSTRAINT `transaksi_kas_akun_kredit_foreign` FOREIGN KEY (`akun_kredit`) REFERENCES `akun` (`kode`) ON UPDATE CASCADE,
  CONSTRAINT `transaksi_kas_dibuat_oleh_foreign` FOREIGN KEY (`dibuat_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `transaksi_kas_diputuskan_oleh_foreign` FOREIGN KEY (`diputuskan_oleh`) REFERENCES `users` (`id`),
  CONSTRAINT `transaksi_kas_jurnal_id_foreign` FOREIGN KEY (`jurnal_id`) REFERENCES `jurnal` (`id`),
  CONSTRAINT `cek_kas` CHECK (`nominal` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `transaksi_simpanan`;
CREATE TABLE `transaksi_simpanan` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `anggota_id` bigint(20) unsigned NOT NULL,
  `jenis_simpanan_id` bigint(20) unsigned NOT NULL,
  `jurnal_id` bigint(20) unsigned NOT NULL,
  `arah` enum('masuk','keluar') NOT NULL,
  `nominal` bigint(20) NOT NULL,
  `tanggal` date NOT NULL,
  `sumber` varchar(40) NOT NULL,
  `akun_lawan` varchar(16) NOT NULL,
  `keterangan` varchar(300) NOT NULL DEFAULT '',
  `kunci_setoran` varchar(60) DEFAULT NULL,
  `membalik_id` bigint(20) unsigned DEFAULT NULL,
  `user_id` bigint(20) unsigned NOT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `transaksi_simpanan_kunci_setoran_unique` (`kunci_setoran`),
  UNIQUE KEY `transaksi_simpanan_membalik_id_unique` (`membalik_id`),
  KEY `transaksi_simpanan_anggota_id_foreign` (`anggota_id`),
  KEY `transaksi_simpanan_jenis_simpanan_id_foreign` (`jenis_simpanan_id`),
  KEY `transaksi_simpanan_jurnal_id_foreign` (`jurnal_id`),
  KEY `transaksi_simpanan_user_id_foreign` (`user_id`),
  KEY `transaksi_simpanan_tanggal_index` (`tanggal`),
  KEY `transaksi_simpanan_akun_lawan_foreign` (`akun_lawan`),
  CONSTRAINT `transaksi_simpanan_akun_lawan_foreign` FOREIGN KEY (`akun_lawan`) REFERENCES `akun` (`kode`) ON UPDATE CASCADE,
  CONSTRAINT `transaksi_simpanan_anggota_id_foreign` FOREIGN KEY (`anggota_id`) REFERENCES `anggota` (`id`),
  CONSTRAINT `transaksi_simpanan_jenis_simpanan_id_foreign` FOREIGN KEY (`jenis_simpanan_id`) REFERENCES `jenis_simpanan` (`id`),
  CONSTRAINT `transaksi_simpanan_jurnal_id_foreign` FOREIGN KEY (`jurnal_id`) REFERENCES `jurnal` (`id`),
  CONSTRAINT `transaksi_simpanan_membalik_id_foreign` FOREIGN KEY (`membalik_id`) REFERENCES `transaksi_simpanan` (`id`),
  CONSTRAINT `transaksi_simpanan_user_id_foreign` FOREIGN KEY (`user_id`) REFERENCES `users` (`id`),
  CONSTRAINT `cek_simpanan_nominal` CHECK (`nominal` > 0)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

DROP TABLE IF EXISTS `unit_kerja`;
CREATE TABLE `unit_kerja` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `nama` varchar(120) NOT NULL,
  `urutan` smallint(5) unsigned NOT NULL DEFAULT 0,
  `keterangan` varchar(200) NOT NULL DEFAULT '',
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `unit_kerja_nama_unique` (`nama`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

INSERT INTO `unit_kerja` (`id`,`nama`,`urutan`,`keterangan`,`aktif`,`created_at`,`updated_at`) VALUES
(1,'Markas PMI Kabupaten Banyumas',1,'',1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
(2,'UDD PMI Kabupaten Banyumas',2,'',1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
(3,'Klinik Pratama PMI Banyumas',3,'',1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
(4,'Unit Ambulans dan Posko',4,'',1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
(5,'Pengurus PMI Kabupaten Banyumas',5,'',1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
(6,'Relawan dan Tenaga Harian',6,'',1,'2027-01-01 20:11:13','2027-01-01 20:11:13'),
(7,'Lainnya',7,'',1,'2027-01-01 20:11:13','2027-01-01 20:11:13');

DROP TABLE IF EXISTS `users`;
CREATE TABLE `users` (
  `id` bigint(20) unsigned NOT NULL AUTO_INCREMENT,
  `name` varchar(255) NOT NULL,
  `username` varchar(32) DEFAULT NULL,
  `email` varchar(255) DEFAULT NULL,
  `email_verified_at` timestamp NULL DEFAULT NULL,
  `password` varchar(255) NOT NULL,
  `peran_id` varchar(40) DEFAULT NULL,
  `anggota_id` bigint(20) unsigned DEFAULT NULL,
  `aktif` tinyint(1) NOT NULL DEFAULT 1,
  `menunggu` tinyint(1) NOT NULL DEFAULT 0,
  `remember_token` varchar(100) DEFAULT NULL,
  `created_at` timestamp NULL DEFAULT NULL,
  `updated_at` timestamp NULL DEFAULT NULL,
  PRIMARY KEY (`id`),
  UNIQUE KEY `users_email_unique` (`email`),
  UNIQUE KEY `users_username_unique` (`username`),
  UNIQUE KEY `users_anggota_id_unique` (`anggota_id`),
  KEY `users_peran_id_foreign` (`peran_id`),
  CONSTRAINT `users_anggota_id_foreign` FOREIGN KEY (`anggota_id`) REFERENCES `anggota` (`id`) ON DELETE SET NULL,
  CONSTRAINT `users_peran_id_foreign` FOREIGN KEY (`peran_id`) REFERENCES `peran` (`id`)
) ENGINE=InnoDB DEFAULT CHARSET=utf8mb4 COLLATE=utf8mb4_unicode_ci;

SET FOREIGN_KEY_CHECKS = 1;
-- Selesai
