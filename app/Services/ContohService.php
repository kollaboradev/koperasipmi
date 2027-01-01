<?php

namespace App\Services;

use App\Http\Controllers\AnggotaController;
use App\Models\Anggaran;
use App\Models\Anggota;
use App\Models\JenisSimpanan;
use App\Models\Jurnal;
use App\Models\Pinjaman;
use App\Models\TransaksiSimpanan;
use App\Models\UnitKerja;
use App\Support\Ditolak;
use App\Support\KodeAkun;
use Closure;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

/**
 * Satu tahun buku rekaan: saldo awal, setoran gajian tiap bulan, pinjaman, top up, talangan, kas, sampai anggota keluar.
 * Setiap langkah memanggil layanan yang dipakai pengguna, diurutkan menurut tanggalnya, dan berhenti di hari ini.
 */
class ContohService
{
    /** kunci => [nama, jenis, unit kerja ke-, tanggal masuk, hari raya per bulan, pendidikan per bulan, alamat] */
    private const ANGGOTA = [
        'anjar' => ['Anjar Nugroho', 'Aktif', 1, '2021-03-08', 50_000, 50_000, 'Sokaraja'],
        'tri' => ['Tri Wahyuningsih', 'Aktif', 0, '2020-07-01', 100_000, 50_000, 'Purwokerto Timur'],
        'darsono' => ['Darsono', 'Aktif', 3, '2020-01-13', 50_000, 0, 'Kembaran'],
        'retno' => ['Retno Palupi', 'Aktif', 1, '2022-02-01', 50_000, 100_000, 'Purwokerto Selatan'],
        'galih' => ['Galih Permadi', 'Aktif', 3, '2023-05-15', 50_000, 0, 'Baturraden'],
        'umi' => ['Umi Kulsum', 'Aktif', 2, '2021-11-02', 75_000, 50_000, 'Ajibarang'],
        'imam' => ['Imam Mustofa', 'Aktif', 1, '2022-08-22', 50_000, 50_000, 'Sumbang'],
        'windi' => ['Windi Astriani', 'Aktif', 2, '2024-01-10', 50_000, 50_000, 'Purwokerto Barat'],
        'bambang' => ['Bambang Irawan', 'Aktif', 0, '2020-01-13', 150_000, 0, 'Karanglewas'],
        'nanda' => ['Nanda Oktaviani', 'Aktif', 1, '2024-06-03', 50_000, 0, 'Patikraja'],
        'satrio' => ['Satrio Wibisono', 'Aktif', 3, '2023-09-18', 50_000, 50_000, 'Cilongok'],
        'suparti' => ['Suparti', 'Aktif', 0, '2020-01-13', 50_000, 0, 'Banyumas'],
        'febri' => ['Febri Ardiansyah', 'Aktif', 1, '2023-01-09', 50_000, 50_000, 'Kedungbanteng'],
        'lia' => ['Lia Marlina', 'Aktif', 2, '2022-10-03', 50_000, 50_000, 'Purwokerto Utara'],
        'puji' => ['Puji Astuti', 'Aktif', 0, '2021-04-05', 100_000, 0, 'Kebasen'],
        'ngadiman' => ['Ngadiman', 'Penabung', 5, '2022-03-14', 50_000, 0, 'Somagede'],
        'rohmatun' => ['Rohmatun', 'Penabung', 5, '2023-02-20', 100_000, 50_000, 'Kalibagor'],
        'wiwit' => ['Wiwit Setyorini', 'Penabung', 2, '2024-09-02', 50_000, 50_000, 'Sokaraja'],
    ];

    private array $orang = [];

    /** @var array<int,array{0:string,1:Closure}> */
    private array $acara = [];

    private Carbon $awal;

    private Carbon $akhir;

    public function __construct(private ImporService $impor, private SimpananService $simpanan, private PinjamanService $pinjaman, private TalanganService $talangan, private KasService $kas, private KeluarService $keluar) {}

    /** Mulai 1 Januari. Di paruh pertama tahun dipakai tahun lalu, supaya selalu ada satu tahun buku yang lengkap untuk SHU. */
    public static function awal(): Carbon
    {
        return Carbon::today()->startOfYear()->subYears(now()->month < 7 ? 1 : 0);
    }

    private function id(string ...$kunci): array
    {
        return array_map(fn ($k) => $this->orang[$k]->id, $kunci);
    }

    private function tgl(int $bulan, int $hari): string
    {
        return $this->awal->copy()->addMonthsNoOverflow($bulan)->addDays($hari - 1)->toDateString();
    }

    private function pada(int $bulan, int $hari, Closure $kerja): void
    {
        $this->acara[] = [$this->tgl($bulan, $hari), $kerja];
    }

    /** @param Closure(string):mixed $jadi berganti pelaku menurut peran. Kosong berarti semuanya atas nama pengguna yang sedang masuk. */
    public function isi(?Closure $jadi = null): void
    {
        Ditolak::bila(Jurnal::exists() || Anggota::exists(), 'Data contoh hanya bisa diisi selama belum ada anggota dan transaksi.');
        $jadi ??= fn () => null;
        [$this->awal, $this->akhir, $this->acara] = [self::awal(), Carbon::today(), []];
        $jadi('super_admin');
        $this->saldoAwal();
        $this->bulanan($jadi);
        $this->peristiwa($jadi);
        $kini = $this->akhir->toDateString();
        foreach (collect($this->acara)->sortBy(fn ($a) => $a[0])->all() as [$tanggal, $kerja]) {
            if ($tanggal <= $kini) {
                $kerja($tanggal);
            }
        }
        $this->antrean($jadi, $kini);
        $this->anggaran();
        Anggota::query()->update(['contoh' => true]);
    }

    private function saldoAwal(): void
    {
        $tutup = $this->awal->copy()->subDay();
        $unit = UnitKerja::orderBy('urutan')->pluck('nama')->all();
        $urut = $baris = [];
        foreach (self::ANGGOTA as $k => [$nama, $jenis, $u, $masuk, $raya, $didik, $alamat]) {
            $tahun = substr($masuk, 0, 4);
            $bulan = min(60, (int) Carbon::parse($masuk)->startOfMonth()->diffInMonths($this->awal));
            $baris[$k] = [
                '_baris' => count($baris) + 2, 'nama' => $nama, 'nomor_anggota' => sprintf('KOP-%d-%04d', $tahun, $urut[$tahun] = ($urut[$tahun] ?? 0) + 1), 'jenis' => $jenis, 'unit_kerja' => $unit[$u] ?? '', 'tanggal_masuk' => $masuk, 'alamat' => $alamat,
                'simpanan_pokok' => $jenis === 'Aktif' ? $bulan * 100_000 : 0, 'simpanan_wajib' => $jenis === 'Aktif' ? 10_000 : 0,
                // Hari raya dicairkan setiap menjelang Lebaran, jadi yang tersisa hanya setoran sesudahnya.
                'tabungan_hari_raya' => min($bulan, 9) * $raya, 'tabungan_pendidikan' => min($bulan, 30) * $didik,
            ];
        }
        $lama = fn (string $k, int $pokok, int $tenor, int $dibayar, int $sisa) => ['_baris' => 2, 'nomor_anggota' => $baris[$k]['nomor_anggota'], 'nama' => $baris[$k]['nama'], 'pokok_awal' => $pokok, 'tenor' => $tenor,
            'tanggal_cair' => $this->tgl(-$dibayar - 1, 26), 'angsuran_dibayar' => $dibayar, 'sisa_pokok' => $sisa];
        $pinjaman = [$lama('tri', 24_000_000, 24, 9, 15_000_000), $lama('bambang', 30_000_000, 30, 14, 16_000_000), $lama('puji', 8_000_000, 10, 6, 3_200_000)];
        $jumlah = fn (string $k) => array_sum(array_column($baris, $k));
        $saldo = [
            KodeAkun::KAS => 865_000, KodeAkun::BANK => 97_412_500, KodeAkun::PIUTANG => 34_200_000, '1504' => 7_850_000, '1505' => -3_140_000,
            '2101' => -$jumlah('tabungan_hari_raya'), '2102' => -$jumlah('tabungan_pendidikan'), '3101' => -$jumlah('simpanan_pokok'), '3102' => -$jumlah('simpanan_wajib'), '3103' => -25_000_000,
        ];
        $saldo[KodeAkun::CADANGAN] = -array_sum($saldo);
        $akun = [];
        foreach ($saldo as $kode => $n) {
            $akun[] = ['_baris' => count($akun) + 2, 'kode_akun' => (string) $kode, 'debit' => max(0, $n), 'kredit' => max(0, -$n)];
        }
        $h = $this->impor->impor(['anggota' => array_values($baris), 'pinjaman' => $pinjaman, 'talangan' => [], 'saldo akun' => $akun], $tutup->toDateString());
        Ditolak::bila((bool) $h['galat'], 'Saldo awal contoh tidak cocok: '.($h['galat'][0] ?? ''));
        $ada = Anggota::get()->keyBy('nama');
        foreach (self::ANGGOTA as $k => $a) {
            $this->orang[$k] = $ada[$a[0]];
            // Nominal yang berbeda dari nominal bawaan disimpan per anggota, sama seperti tombol simpan di menu Setoran.
            foreach (['hari_raya' => $a[4], 'pendidikan' => $a[5]] as $kode => $n) {
                if ($n && $n !== 50_000) {
                    DB::table('nominal_anggota')->insert(['anggota_id' => $ada[$a[0]]->id, 'jenis_simpanan_id' => JenisSimpanan::where('kode', $kode)->value('id'), 'nominal' => $n]);
                }
            }
        }
    }

    private function bulanan(Closure $jadi): void
    {
        $jenis = JenisSimpanan::pluck('id', 'kode');
        $atk = [86_500, 142_000, 64_000, 118_500, 97_000, 205_000, 73_500, 131_000, 88_000, 156_500, 92_500, 174_000];
        $bunga = [71_240, 64_815, 58_930, 61_475, 52_660, 49_905, 55_320, 57_145, 60_780, 48_215, 53_690, 59_460];
        for ($m = 0; $m <= $this->awal->diffInMonths($this->akhir); $m++) {
            $this->pada($m, 5, function (string $t) use ($jadi, $jenis, $m) {
                $jadi('bendahara');
                $ada = Anggota::where('status', 'Aktif')->get()->keyBy('id');
                $ikut = collect($this->orang)->filter(fn ($a) => isset($ada[$a->id]));
                // Galih belum menyetor di dua bulan terakhir, Suparti melewatkan satu bulan.
                $pokok = $ikut->filter(fn ($a, $k) => $ada[$a->id]->jenis === 'Aktif' && ! ($k === 'galih' && $m >= 10) && ! ($k === 'suparti' && $m === 6));
                $this->simpanan->setor($jenis['pokok'], $pokok->mapWithKeys(fn ($a) => [$a->id => 100_000])->all(), $t, null, '1102');
                foreach (['hari_raya' => 4, 'pendidikan' => 5] as $kode => $kolom) {
                    $this->simpanan->setor($jenis[$kode], $ikut->mapWithKeys(fn ($a, $k) => [$a->id => self::ANGGOTA[$k][$kolom] ?? 50_000])->all(), $t, null, '1102');
                }
            });
            $this->pada($m, 12, function (string $t) use ($jadi, $atk, $m) {
                $this->belanja($jadi, $t, '5110', $atk[$m % 12], ['Kertas HVS dan map', 'Fotokopi kartu anggota', 'Tinta printer', 'Materai dan amplop'][$m % 4], $m % 2 ? '1101' : '1102');
            });
            $this->pada($m, 25, function (string $t) use ($jadi, $m) {
                $jadi('bendahara');
                $batas = Carbon::parse($t)->endOfMonth()->toDateString();
                $bayar = Pinjaman::with('berikutnya')->where('status', 'Berjalan')->get()->filter(fn ($p) => $p->berikutnya->jatuh_tempo <= $batas && ! ($m >= 8 && $p->anggota_id === $this->orang['satrio']->id));
                $bayar->isEmpty() || $this->pinjaman->angsur($bayar->mapWithKeys(fn ($p) => [$p->id => $p->berikutnya->ke])->all(), $t, '1102', 'Potong gaji '.tgl($t, 'F Y'));
            });
            $this->pada($m, 28, function (string $t) use ($jadi, $bunga, $m) {
                $jadi('bendahara');
                $this->kas->catat('bunga_bank', $t, null, null, $bunga[$m % 12], 'Bunga tabungan '.tgl($t, 'F'));
                $this->kas->catat('pajak_bank', $t, null, null, (int) round($bunga[$m % 12] * 0.2) + 7_500, 'Pajak bunga dan administrasi '.tgl($t, 'F'));
            });
        }
    }

    private function belanja(Closure $jadi, string $t, string $akun, int $nominal, string $ket, string $kas, ?string $tolak = null): void
    {
        $jadi('petugas');
        $k = $this->kas->catat('pengeluaran', $t, $kas, $akun, $nominal, $ket);
        $jadi('ketua');
        $this->kas->putuskan($k->id, ! $tolak, $tolak);
    }

    private function pinjam(Closure $jadi, int $bulan, string $k, int $pokok, int $tenor, string $keperluan): void
    {
        $this->pada($bulan, 22, function (string $t) use ($jadi, $k, $pokok, $tenor, $keperluan) {
            $jadi('petugas');
            $this->pinjaman->ajukan($this->id($k)[0], $pokok, $tenor, $t, '1102', $keperluan);
        });
        $this->pada($bulan, 24, function (string $t) use ($jadi, $k) {
            $jadi('ketua');
            $this->pinjaman->putuskan($this->orang[$k]->pinjaman()->where('status', 'Diajukan')->sole()->id, true, null, $t);
        });
        $this->pada($bulan, 26, function (string $t) use ($jadi, $k) {
            $jadi('bendahara');
            $this->pinjaman->cairkan($this->orang[$k]->pinjaman()->where('status', 'Disetujui')->sole()->id, $t, '1102');
        });
    }

    private function peristiwa(Closure $jadi): void
    {
        $jenis = JenisSimpanan::pluck('id', 'kode');
        $this->pinjam($jadi, 0, 'anjar', 12_000_000, 12, 'Biaya masuk sekolah anak');
        $this->pinjam($jadi, 1, 'retno', 18_000_000, 24, 'Renovasi dapur');
        $this->pinjam($jadi, 3, 'satrio', 10_000_000, 20, 'Uang muka motor');
        $this->pinjam($jadi, 5, 'umi', 5_000_000, 10, 'Modal warung');
        $this->pinjam($jadi, 8, 'febri', 15_000_000, 18, 'Biaya pernikahan');

        $this->pada(1, 21, fn ($t) => $this->belanja($jadi, $t, '5101', 1_850_000, 'Konsumsi dan cetak buku RAT', '1102'));
        $this->pada(1, 9, function ($t) use ($jadi) {
            $jadi('bendahara');
            $this->kas->catat('tarik_bank', $t, null, null, 1_500_000, 'Isi kas tunai');
        });
        $this->pada(2, 9, function ($t) use ($jadi, $jenis) {
            $jadi('petugas');
            $item = array_map(fn ($n) => $n, array_combine($this->id('tri', 'darsono', 'bambang', 'suparti', 'puji', 'rohmatun'), [900_000, 450_000, 1_500_000, 400_000, 1_000_000, 900_000]));
            $p = $this->simpanan->ajukanPencairan($jenis['hari_raya'], $item, $t, '1102', 'Pencairan menjelang Lebaran');
            $jadi('ketua');
            $this->simpanan->putuskanPencairan($p->id, true);
        });
        foreach ([[3, 'dimas', 'Dimas Arya Saputra', 3, 'Purwojati'], [7, 'kartika', 'Kartika Dewanti', 1, 'Purwokerto Timur']] as [$m, $k, $nama, $unit, $alamat]) {
            $this->pada($m, 2, function ($t) use ($jadi, $jenis, $k, $nama, $unit, $alamat) {
                $jadi('petugas');
                $this->orang[$k] = $this->baru($nama, $unit, $alamat, $t, 'Aktif');
                $jadi('bendahara');
                $this->simpanan->setor($jenis['wajib'], [$this->orang[$k]->id => 10_000], $t, null, '1101');
            });
        }
        $this->talangan($jadi, 1, 11, 'lia', 750_000, 'Servis kendaraan');
        $this->pada(2, 6, fn () => $this->bayarTalangan($jadi, 'lia', 750_000));
        $this->talangan($jadi, 5, 8, 'nanda', 1_000_000, 'Rawat inap orang tua');
        $this->pada(5, 27, fn () => $this->bayarTalangan($jadi, 'nanda', 400_000));
        $this->pada(6, 6, fn () => $this->bayarTalangan($jadi, 'nanda', 600_000));
        $this->talangan($jadi, 10, 2, 'darsono', 600_000, 'Bayar pajak kendaraan');

        $this->pada(4, 27, function ($t) use ($jadi) {
            $jadi('petugas');
            $x = $this->pinjaman->ajukanTopup($this->orang['bambang']->pinjaman()->where('status', 'Berjalan')->sole()->id, 25_000_000, 36, $t, '1102', 'Perbaikan atap rumah');
            $jadi('ketua');
            $this->pinjaman->periksaTopup($x->id);
            $this->pinjaman->putuskanTopup($x->id, true, null, $t, $t);
        });
        $this->pada(6, 14, function ($t) use ($jadi, $jenis) {
            $jadi('bendahara');
            $id = $this->id('dimas')[0];
            $this->simpanan->setor($jenis['pokok'], [$id => 100_000], $t, substr($this->tgl(7, 1), 0, 7), '1102', 'Setoran dibayar lebih awal');
            $this->simpanan->batalkanSetoran((int) TransaksiSimpanan::where('anggota_id', $id)->max('id'), 'Salah periode, disetor ulang bulan depan');
        });
        $this->pada(7, 28, function ($t) use ($jadi) {
            $jadi('petugas');
            $k = $this->keluar->ajukan($this->id('windi')[0], $t, 'Pindah kerja ke Semarang', rekening: ['bank' => 'BRI', 'nomor' => '0000111122223333']);
            $jadi('ketua');
            $this->keluar->putuskan($k->id, true);
            $jadi('bendahara');
            $this->keluar->selesaikan($k->id, $t, '1102', false, 'TRF-0828');
        });
        $this->pada(9, 27, function ($t) use ($jadi) {
            $jadi('bendahara');
            $this->pinjaman->lunasi($this->orang['umi']->pinjaman()->where('status', 'Berjalan')->sole()->id, $t, '1102', 'Dilunasi lebih awal');
        });
        $this->pada(9, 30, function ($t) use ($jadi, $jenis) {
            $jadi('bendahara');
            $this->simpanan->jadiPenabung($this->id('suparti')[0], $t, 'Memasuki masa pensiun', 'tabungan', null, $jenis['hari_raya']);
        });
        $this->pada(10, 18, fn ($t) => $this->belanja($jadi, $t, '5112', 480_000, 'Perjalanan pelatihan ke Yogyakarta', '1102', 'Pakai anggaran tahun depan'));
        $this->pada(5, 30, fn ($t) => $this->cocokkan($jadi, $t));
        $this->pada(11, 30, fn ($t) => $this->cocokkan($jadi, $t));
    }

    private function cocokkan(Closure $jadi, string $t): void
    {
        $jadi('bendahara');
        $buku = app(Buku::class);
        $this->kas->rekonsiliasi($t, $buku->saldo(KodeAkun::KAS, $t), $buku->saldo(KodeAkun::BANK, $t), 'Cocok dengan rekening koran');
    }

    private function baru(string $nama, int $unit, string $alamat, string $masuk, string $status): Anggota
    {
        return Anggota::create(['nomor' => AnggotaController::nomorBaru((int) substr($masuk, 0, 4)), 'nama' => $nama, 'jenis' => 'Aktif', 'status' => $status, 'unit_kerja_id' => UnitKerja::orderBy('urutan')->skip($unit)->value('id'), 'alamat' => $alamat, 'tanggal_masuk' => $masuk, 'dibuat_oleh' => app(Buku::class)->pelaku()->id]);
    }

    private function talangan(Closure $jadi, int $bulan, int $hari, string $k, int $nominal, string $keperluan): void
    {
        $this->pada($bulan, $hari, function (string $t) use ($jadi, $k, $nominal, $keperluan) {
            $jadi('petugas');
            $x = $this->talangan->ajukan($this->id($k)[0], $nominal, $t, '1102', $keperluan);
            $jadi('ketua');
            $this->talangan->putuskan($x->id, true, null, $t);
            $jadi('bendahara');
            $this->talangan->cairkan($x->id, $t, '1102');
        });
    }

    private function bayarTalangan(Closure $jadi, string $k, int $pokok): void
    {
        $jadi('bendahara');
        $t = $this->orang[$k]->talangan()->where('status', 'Berjalan')->sole();
        $tanggal = $t->pokok_dibayar ? $this->tgl(6, 6) : ($k === 'lia' ? $this->tgl(2, 6) : $this->tgl(5, 27));
        $this->talangan->bayar($t->id, $pokok, $this->talangan->hitung($t, $tanggal)['jasa'], $tanggal, '1102');
    }

    /** Anggaran hasil RAT untuk tahun-tahun yang dilewati data contoh. */
    private function anggaran(): void
    {
        $isi = ['4101' => 10_500_000, '4102' => 660_000, '4103' => 60_000, '5104' => 240_000, '5110' => 1_500_000, '5112' => 750_000, '5113' => 1_200_000, '5101' => 1_500_000];
        foreach (range((int) $this->awal->year, (int) $this->akhir->year) as $i => $tahun) {
            foreach ($isi as $kode => $n) {
                Anggaran::insert(['tahun' => $tahun, 'akun_kode' => (string) $kode, 'nominal' => (int) round($n * (1 + $i * 0.05), -4), 'created_at' => now(), 'updated_at' => now()]);
            }
        }
    }

    /** Pengajuan yang belum diputuskan, supaya antrean Ketua dan Bendahara ada isinya. */
    private function antrean(Closure $jadi, string $kini): void
    {
        $jadi('petugas');
        $jenis = JenisSimpanan::pluck('id', 'kode');
        $this->baru('Aditya Ramadhani', 1, 'Jatilawang', $kini, 'Calon');
        $this->baru('Sekar Ayuningtyas', 2, 'Rawalo', $kini, 'Calon');
        $this->pinjaman->ajukan($this->id('imam')[0], 7_500_000, 15, $kini, '1102', 'Biaya kuliah anak');
        $this->pinjaman->ajukanTopup($this->orang['retno']->pinjaman()->where('status', 'Berjalan')->sole()->id, 30_000_000, 36, $kini, '1102', 'Tambahan renovasi rumah');
        $this->talangan->ajukan($this->id('lia')[0], 500_000, $kini, '1101', 'Ganti ban mobil');
        $this->simpanan->ajukanPencairan($jenis['pendidikan'], [$this->id('rohmatun')[0] => 500_000], $kini, '1102', 'Daftar ulang semester');
        $this->kas->catat('pengeluaran', $kini, '1101', '5113', 265_000, 'Konsumsi rapat pengurus');
        $this->keluar->ajukan($this->id('ngadiman')[0], $kini, 'Mengundurkan diri');
    }
}
