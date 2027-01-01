<?php

use App\Http\Controllers\AkunController;
use App\Http\Controllers\AnggotaController;
use App\Http\Controllers\BerandaController;
use App\Http\Controllers\DataController;
use App\Http\Controllers\JurnalController;
use App\Http\Controllers\KasController;
use App\Http\Controllers\KeluarController;
use App\Http\Controllers\KoreksiController;
use App\Http\Controllers\LaporanController;
use App\Http\Controllers\MasukController;
use App\Http\Controllers\PengaturanController;
use App\Http\Controllers\PenggunaController;
use App\Http\Controllers\PinjamanController;
use App\Http\Controllers\ShuController;
use App\Http\Controllers\SimpananController;
use App\Http\Controllers\TalanganController;
use Illuminate\Support\Facades\Route;

/** Satu alamat untuk satu tindakan: GET membuka jendela isian, POST menjalankannya. Keduanya memakai izin yang sama. Tanda "|" berarti salah satu izin cukup. */
$jendela = function (string $alamat, string $controller, string $aksi, string $izin, string $lain = ''): void {
    $jaga = array_filter(["izin:$izin", $lain]);
    Route::get($alamat, [$controller, 'form'.ucfirst($aksi)])->middleware($jaga);
    Route::post($alamat, [$controller, $aksi])->middleware($jaga);
};

Route::middleware('guest')->group(function () {
    Route::get('masuk', [MasukController::class, 'form'])->name('login');
    Route::get('daftar', [MasukController::class, 'form']);
    Route::post('masuk', [MasukController::class, 'masuk'])->middleware('throttle:masuk');
    Route::post('daftar', [MasukController::class, 'daftar'])->middleware('throttle:6,1');
});

Route::middleware('auth')->group(function () use ($jendela) {
    Route::get('menunggu', [MasukController::class, 'menunggu']);
    Route::post('keluar-akun', [MasukController::class, 'keluar']);
    Route::get('sandi', [MasukController::class, 'formSandi']);
    Route::post('sandi', [MasukController::class, 'sandi'])->middleware('throttle:6,1');
    Route::get('/', [BerandaController::class, 'index']);

    // Halaman yang juga dibuka akun anggota; isinya dibatasi pada data miliknya sendiri.
    Route::get('keanggotaan/data', [AnggotaController::class, 'index'])->middleware('izin:keanggotaan_data.lihat');
    Route::get('pinjaman/simulasi', [PinjamanController::class, 'simulasi'])->middleware('izin:pinjaman_pengajuan.lihat');
    Route::get('pinjaman/pengajuan', [PinjamanController::class, 'pengajuan'])->middleware('izin:pinjaman_pengajuan.lihat');
    Route::post('pinjaman/pengajuan', [PinjamanController::class, 'ajukan'])->middleware('izin:pinjaman_pengajuan.tambah');
    Route::get('hitung/angsuran', [PinjamanController::class, 'hitungAngsuran'])->middleware('izin:pinjaman_pengajuan.lihat');
    Route::get('pinjaman/{pinjaman}/jadwal', [PinjamanController::class, 'jadwal'])->whereNumber('pinjaman')->middleware('izin:pinjaman_pengajuan.lihat|pinjaman.lihat');
    foreach (['' => 'pratinjau', '/lembar' => 'lembar', '/pdf' => 'pdf'] as $akhiran => $aksi) {
        Route::get("cetak/{jenis}$akhiran", [LaporanController::class, $aksi]);
    }
    Route::get('laporan/{jenis}/xlsx', [LaporanController::class, 'xlsx']);

    Route::middleware('pengelola')->group(function () use ($jendela) {
        // Keanggotaan
        $jendela('keanggotaan/data/tambah', AnggotaController::class, 'tambah', 'keanggotaan_data.tambah');
        Route::middleware('izin:keanggotaan_data.tambah')->group(function () {
            Route::get('keanggotaan/data/impor', [AnggotaController::class, 'impor']);
            Route::post('keanggotaan/data/impor', [AnggotaController::class, 'periksaImpor']);
            Route::get('keanggotaan/data/impor/templat', [AnggotaController::class, 'templatImpor']);
            Route::post('keanggotaan/data/impor/simpan', [AnggotaController::class, 'simpanImpor']);
        });
        Route::get('keanggotaan/data/{anggota}', [AnggotaController::class, 'kartu'])->whereNumber('anggota')->middleware('izin:keanggotaan_data.lihat');
        $jendela('keanggotaan/data/{anggota}/ubah', AnggotaController::class, 'ubah', 'keanggotaan_data.ubah');
        Route::get('keanggotaan/pendaftaran', [AnggotaController::class, 'pendaftaran'])->middleware('izin:keanggotaan_pendaftaran.lihat');
        $jendela('keanggotaan/pendaftaran/tambah', AnggotaController::class, 'daftar', 'keanggotaan_pendaftaran.tambah');
        $jendela('keanggotaan/pendaftaran/{anggota}/putuskan', AnggotaController::class, 'setujui', 'keanggotaan_pendaftaran.setujui');
        Route::get('keanggotaan/keluar', [KeluarController::class, 'index'])->middleware('izin:keanggotaan_keluar.lihat');
        Route::post('keanggotaan/keluar/ajukan', [KeluarController::class, 'ajukan'])->middleware('izin:keanggotaan_keluar.tambah');
        Route::post('keanggotaan/keluar/penabung', [KeluarController::class, 'penabung'])->middleware(['izin:keanggotaan_keluar.tambah', 'pratinjau']);
        Route::get('hitung/keluar', [KeluarController::class, 'hitung'])->middleware('izin:keanggotaan_keluar.lihat');
        Route::get('hitung/penabung', [KeluarController::class, 'hitungPenabung'])->middleware('izin:keanggotaan_keluar.lihat');
        $jendela('keanggotaan/keluar/{keluar}/putuskan', KeluarController::class, 'putuskan', 'keanggotaan_keluar.setujui');
        $jendela('keanggotaan/keluar/{keluar}/selesaikan', KeluarController::class, 'selesaikan', 'keanggotaan_keluar.ubah|keanggotaan_keluar.setujui', 'pratinjau');
        Route::get('keanggotaan/keluar/{keluar}/rekening', [KeluarController::class, 'formRekening'])->middleware('izin:keanggotaan_keluar.ubah');
        Route::post('keanggotaan/keluar/{keluar}/rekening', [KeluarController::class, 'rekeningSimpan'])->middleware('izin:keanggotaan_keluar.ubah');
        $jendela('keanggotaan/keluar/{keluar}/batal', KeluarController::class, 'batal', 'keanggotaan_keluar.batalkan|keanggotaan_keluar.setujui');
        Route::get('keanggotaan/keluar/{keluar}/rincian', [KeluarController::class, 'rincian'])->middleware('izin:keanggotaan_keluar.lihat');

        // Simpanan
        Route::get('simpanan/setoran', [SimpananController::class, 'setoran'])->middleware('izin:simpanan.lihat');
        Route::post('simpanan/setoran', [SimpananController::class, 'setor'])->middleware(['izin:simpanan.tambah', 'pratinjau']);
        $jendela('simpanan/setoran/{setoran}/batal', SimpananController::class, 'batal', 'simpanan.batalkan');
        Route::post('simpanan/nominal/{jenis}/{anggota}', [SimpananController::class, 'simpanDefault'])->middleware('izin:simpanan.tambah|simpanan.ubah');
        Route::get('simpanan/pencairan', [SimpananController::class, 'pencairan'])->middleware('izin:simpanan.lihat');
        Route::post('simpanan/pencairan', [SimpananController::class, 'ajukan'])->middleware('izin:simpanan.tambah');
        $jendela('simpanan/pencairan/{pencairan}/putuskan', SimpananController::class, 'putuskan', 'simpanan.setujui');
        Route::get('simpanan/tunggakan', [SimpananController::class, 'tunggakan'])->middleware('izin:simpanan.lihat');

        // Pinjaman, angsuran, top up
        Route::get('pinjaman/persetujuan', [PinjamanController::class, 'persetujuan'])->middleware('izin:pinjaman.lihat');
        $jendela('pinjaman/{pinjaman}/putuskan', PinjamanController::class, 'putuskan', 'pinjaman.setujui|pinjaman_pengajuan.setujui');
        $jendela('pinjaman/{pinjaman}/cairkan', PinjamanController::class, 'cairkan', 'pinjaman.tambah|pinjaman.ubah|pinjaman.setujui', 'pratinjau');
        $jendela('pinjaman/{pinjaman}/batal', PinjamanController::class, 'tarik', 'pinjaman.batalkan|pinjaman_pengajuan.batalkan');
        Route::get('pinjaman/angsuran', [PinjamanController::class, 'angsuran'])->middleware('izin:pinjaman.lihat');
        Route::post('pinjaman/angsuran/massal', [PinjamanController::class, 'massal'])->middleware(['izin:pinjaman.tambah|pinjaman.ubah', 'pratinjau']);
        $jendela('pinjaman/{pinjaman}/bayar', PinjamanController::class, 'bayar', 'pinjaman.tambah|pinjaman.ubah', 'pratinjau');
        $jendela('pinjaman/angsuran/{bayar}/batal', PinjamanController::class, 'batalBayar', 'pinjaman.batalkan');
        Route::post('pinjaman/pelunasan', [PinjamanController::class, 'lunasi'])->middleware(['izin:pinjaman.tambah|pinjaman.ubah', 'pratinjau']);
        Route::get('hitung/pelunasan', [PinjamanController::class, 'hitungPelunasan'])->middleware('izin:pinjaman.lihat');
        Route::get('pinjaman/topup', [PinjamanController::class, 'topup'])->middleware('izin:pinjaman.lihat');
        Route::post('pinjaman/topup/ajukan/{topup?}', [PinjamanController::class, 'ajukanTopup'])->middleware('izin:pinjaman.tambah|pinjaman_pengajuan.tambah');
        Route::get('hitung/topup', [PinjamanController::class, 'hitungTopup'])->middleware('izin:pinjaman.lihat');
        $jendela('pinjaman/topup/{topup}/kirim', PinjamanController::class, 'kirimTopup', 'pinjaman.tambah|pinjaman_pengajuan.tambah');
        $jendela('pinjaman/topup/{topup}/periksa', PinjamanController::class, 'periksaTopup', 'pinjaman.setujui|pinjaman_pengajuan.setujui');
        $jendela('pinjaman/topup/{topup}/putuskan', PinjamanController::class, 'putuskanTopup', 'pinjaman.setujui|pinjaman_pengajuan.setujui', 'pratinjau');
        $jendela('pinjaman/topup/{topup}/batal', PinjamanController::class, 'tarikTopup', 'pinjaman.batalkan|pinjaman_pengajuan.batalkan|pinjaman.tambah');

        // Talangan
        Route::get('pinjaman/talangan', [TalanganController::class, 'index'])->middleware('izin:pinjaman.lihat');
        Route::post('pinjaman/talangan', [TalanganController::class, 'ajukan'])->middleware('izin:pinjaman.tambah|pinjaman_pengajuan.tambah');
        $jendela('pinjaman/talangan/{talangan}/verifikasi', TalanganController::class, 'verifikasi', 'pinjaman.setujui|pinjaman_pengajuan.setujui');
        $jendela('pinjaman/talangan/{talangan}/putuskan', TalanganController::class, 'putuskan', 'pinjaman.setujui|pinjaman_pengajuan.setujui');
        $jendela('pinjaman/talangan/{talangan}/cairkan', TalanganController::class, 'cairkan', 'pinjaman.tambah|pinjaman.ubah|pinjaman.setujui', 'pratinjau');
        $jendela('pinjaman/talangan/{talangan}/bayar', TalanganController::class, 'bayar', 'pinjaman.tambah|pinjaman.ubah', 'pratinjau');
        $jendela('pinjaman/talangan/{talangan}/batal', TalanganController::class, 'tarik', 'pinjaman.batalkan|pinjaman_pengajuan.batalkan');
        $jendela('pinjaman/talangan/bayar/{bayar}/batal', TalanganController::class, 'batalBayar', 'pinjaman.batalkan');
        Route::get('hitung/talangan/{talangan}', [TalanganController::class, 'hitung'])->middleware('izin:pinjaman.lihat');

        // Kas dan bank, jurnal
        Route::get('kas/cocokkan', [KasController::class, 'cocokkan'])->middleware('izin:kas_bank.lihat');
        Route::post('kas/cocokkan', [KasController::class, 'simpanCocok'])->middleware('izin:kas_bank.tambah');
        Route::get('hitung/cocokkan', [KasController::class, 'hitungCocok'])->middleware('izin:kas_bank.lihat');
        Route::get('kas/jurnal-umum', [JurnalController::class, 'index'])->middleware('izin:kas_bank.lihat');
        $jendela('kas/jurnal-umum/tambah', JurnalController::class, 'tambah', 'kas_bank.tambah');
        $jendela('kas/jurnal-umum/{jurnal}/ubah', JurnalController::class, 'ubah', 'kas_bank.ubah');
        $jendela('kas/jurnal-umum/{jurnal}/balik', JurnalController::class, 'balik', 'kas_bank.batalkan');
        Route::get('jurnal/{jurnal}', [JurnalController::class, 'lihat'])->middleware('izin:kas_bank.lihat|laporan.lihat|simpanan.lihat|pinjaman.lihat');
        Route::get('kas/{kas}/bukti', [KasController::class, 'bukti'])->whereNumber('kas')->middleware('izin:kas_bank.lihat');
        $jendela('kas/{kas}/putuskan', KasController::class, 'putuskan', 'kas_bank.setujui', 'pratinjau');
        $jendela('kas/{kas}/batal', KasController::class, 'batal', 'kas_bank.batalkan');
        Route::get('kas/{halaman}', [KasController::class, 'index'])->middleware('izin:kas_bank.lihat');
        Route::post('kas/{halaman}', [KasController::class, 'catat'])->middleware(['izin:kas_bank.tambah', 'pratinjau']);

        // SHU
        Route::get('shu/pengaturan', [ShuController::class, 'pengaturan'])->middleware('izin:shu.lihat');
        Route::post('shu/pengaturan', [ShuController::class, 'simpanPengaturan'])->middleware('izin:shu.tambah|shu.ubah|pengaturan_umum.ubah');
        Route::get('shu/perhitungan', [ShuController::class, 'perhitungan'])->middleware('izin:shu.lihat');
        Route::post('shu/perhitungan', [ShuController::class, 'simpanDraf'])->middleware('izin:shu.tambah|shu.ubah');
        Route::get('shu/pengesahan', [ShuController::class, 'pengesahan'])->middleware('izin:shu.lihat');
        Route::post('shu/pengesahan/{tahun}/periksa', [ShuController::class, 'periksa'])->middleware('izin:shu.lihat');
        Route::post('shu/pengesahan/{tahun}/sahkan', [ShuController::class, 'sahkan'])->middleware(['izin:shu.setujui', 'pratinjau']);
        Route::get('shu/pembayaran', [ShuController::class, 'pembayaran'])->middleware('izin:shu.lihat');
        Route::post('shu/pembayaran/{tahun}', [ShuController::class, 'bayar'])->middleware(['izin:shu.tambah|shu.ubah|shu.setujui', 'pratinjau']);

        // Laporan
        Route::middleware('izin:laporan.lihat')->group(function () {
            Route::post('laporan/catatan', [LaporanController::class, 'simpanCatatan'])->middleware('izin:laporan.tambah|laporan.ubah');
            Route::get('laporan', [LaporanController::class, 'index']);
            Route::get('laporan/anggaran', [LaporanController::class, 'anggaran']);
            Route::post('laporan/anggaran', [LaporanController::class, 'simpanAnggaran'])->middleware('izin:laporan.tambah|laporan.ubah');
            Route::get('laporan/{jenis}', [LaporanController::class, 'lihat']);
        });

        // Pengaturan
        $atur = 'izin:pengaturan_umum.tambah|pengaturan_umum.ubah';
        Route::get('pengaturan/aturan', [PengaturanController::class, 'aturan'])->middleware('izin:pengaturan_umum.lihat');
        Route::post('pengaturan/aturan', [PengaturanController::class, 'simpanAturan'])->middleware('izin:pengaturan_umum.ubah');
        $jendela('pengaturan/aturan/jenis/tambah', PengaturanController::class, 'tambahJenis', 'pengaturan_umum.ubah');
        $jendela('pengaturan/aturan/jenis/{jenis}', PengaturanController::class, 'jenis', 'pengaturan_umum.ubah');
        Route::get('pengaturan/unit-kerja', [PengaturanController::class, 'unitKerja'])->middleware('izin:pengaturan_umum.lihat');
        Route::post('pengaturan/unit-kerja', [PengaturanController::class, 'unit'])->middleware($atur);
        $jendela('pengaturan/unit-kerja/{unit}/ubah', PengaturanController::class, 'unit', 'pengaturan_umum.tambah|pengaturan_umum.ubah');
        $jendela('pengaturan/unit-kerja/{unit}/hapus', PengaturanController::class, 'hapusUnit', 'pengaturan_umum.tambah|pengaturan_umum.ubah');
        Route::get('pengaturan/kop-logo', [PengaturanController::class, 'kop'])->middleware('izin:pengaturan_umum.lihat');
        Route::post('pengaturan/kop-logo', [PengaturanController::class, 'simpanKop'])->middleware('izin:pengaturan_umum.ubah');
        Route::get('pengaturan/pengurus', [PengaturanController::class, 'pengurus'])->middleware('izin:pengaturan_umum.lihat');
        Route::post('pengaturan/pengurus', [PengaturanController::class, 'simpanPengurus'])->middleware($atur);
        $jendela('pengaturan/pengurus/{pengurus}/ubah', PengaturanController::class, 'simpanPengurus', 'pengaturan_umum.tambah|pengaturan_umum.ubah');
        Route::get('pengaturan/tanda-tangan', [PengaturanController::class, 'ttd'])->middleware('izin:pengaturan_umum.lihat');
        Route::post('pengaturan/tanda-tangan', [PengaturanController::class, 'simpanTtd'])->middleware('izin:pengaturan_umum.ubah');
        Route::get('pengaturan/akun', [AkunController::class, 'index'])->middleware('izin:pengaturan_akun.lihat');
        $jendela('pengaturan/akun/tambah', AkunController::class, 'tambah', 'pengaturan_akun.tambah');
        $jendela('pengaturan/akun/{akun}/ubah', AkunController::class, 'ubah', 'pengaturan_akun.ubah');
        Route::get('pengaturan/pengguna', [PenggunaController::class, 'index'])->middleware('izin:pengaturan_pengguna.lihat');
        $jendela('pengaturan/pengguna/tambah', PenggunaController::class, 'tambah', 'pengaturan_pengguna.ubah');
        $jendela('pengaturan/pengguna/{user}/akses', PenggunaController::class, 'akses', 'pengaturan_pengguna.ubah');
        Route::get('pengaturan/peran/{peran?}', [PenggunaController::class, 'peran'])->middleware('izin:pengaturan_peran.lihat');
        Route::post('pengaturan/peran/{peran?}', [PenggunaController::class, 'simpanPeran'])->middleware('izin:pengaturan_peran.ubah');
        $jendela('pengaturan/peran/{peran}/hapus', PenggunaController::class, 'hapusPeran', 'pengaturan_peran.batalkan');
        Route::get('pengaturan/tutup-buku', [AkunController::class, 'tutupBuku'])->middleware('izin:pengaturan_tutup_buku.lihat');
        $jendela('pengaturan/tutup-buku/{periode}/tutup', AkunController::class, 'tutup', 'pengaturan_tutup_buku.tambah');
        Route::get('pengaturan/log', [PenggunaController::class, 'log'])->middleware('izin:pengaturan_log.lihat');

        // Khusus Super Admin
        Route::middleware('izin:super-admin')->group(function () use ($jendela) {
            $jendela('pengaturan/tutup-buku/{periode}/buka', AkunController::class, 'buka', 'super-admin');
            Route::get('pengaturan/impor-saldo-awal', [DataController::class, 'impor']);
            Route::post('pengaturan/impor-saldo-awal', [DataController::class, 'periksa']);
            Route::get('pengaturan/impor-saldo-awal/templat', [DataController::class, 'templat']);
            Route::post('pengaturan/impor-saldo-awal/simpan', [DataController::class, 'simpan']);
            $jendela('pengaturan/impor-saldo-awal/{saldo}/batal', DataController::class, 'batal', 'super-admin');
            Route::get('pengaturan/cadangan', [DataController::class, 'cadangan']);
            Route::get('pengaturan/cadangan/{jenis}', [DataController::class, 'unduh'])->whereIn('jenis', ['sql', 'xlsx', 'json']);
            $jendela('data/contoh', DataController::class, 'contoh', 'super-admin');
            $jendela('data/contoh/hapus', DataController::class, 'hapusContoh', 'super-admin');
            $jendela('data/reset', DataController::class, 'reset', 'super-admin');
            $jendela('koreksi/{jenis}/{id}/ubah', KoreksiController::class, 'ubah', 'super-admin');
            $jendela('koreksi/{jenis}/{id}/hapus', KoreksiController::class, 'hapus', 'super-admin');
        });
    });
});
