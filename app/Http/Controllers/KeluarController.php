<?php

namespace App\Http\Controllers;

use App\Models\Akun;
use App\Models\Anggota;
use App\Models\AnggotaKeluar;
use App\Models\JenisSimpanan;
use App\Services\Buku;
use App\Services\KasService;
use App\Services\KeluarService;
use App\Services\ShuService;
use App\Services\SimpananService;
use App\Support\Ditolak;
use App\Support\Isian;
use Illuminate\Http\Request;

/** Tiga tahap: pengajuan, persetujuan Ketua, lalu pembayaran beserta jurnalnya. */
class KeluarController extends Controller
{
    public function __construct(private KeluarService $s) {}

    public function index(Request $r)
    {
        $tab = in_array($r->input('tab'), ['penabung', 'arsip'], true) ? $r->input('tab') : 'antrean';
        $status = $r->input('status', 'semua');
        $cari = trim((string) $r->input('cari'));
        $terbuka = AnggotaKeluar::whereIn('status', AnggotaKeluar::TERBUKA)->get(['status', 'bersih']);
        $q = AnggotaKeluar::with('anggota.unit', 'jurnal')->latest('id')
            ->when($cari !== '', fn ($q) => $q->where(fn ($q) => $q->where('nomor', 'like', "%$cari%")->orWhereHas('anggota', fn ($q) => $q->where('nama', 'like', "%$cari%")->orWhere('nomor', 'like', "%$cari%"))));
        match ($status) {
            'menunggu' => $q->where('status', 'Diajukan'),
            'siap' => $q->where('status', 'Disetujui')->where('bersih', '>=', 0),
            'kurang' => $q->where('status', 'Disetujui')->where('bersih', '<', 0),
            'selesai' => $q->where('status', 'Selesai'),
            'shu' => $q->shuBelumDibayar(),
            'ditolak' => $q->whereIn('status', ['Ditolak', 'Dibatalkan']),
            default => $tab === 'arsip' ? $q->whereNotIn('status', AnggotaKeluar::TERBUKA) : null,
        };

        return view('keanggotaan.keluar', [
            'tab' => $tab, 'status' => $status, 'cari' => $cari, 'daftar' => $q->paginate(20)->withQueryString(),
            'kpi' => [['Menunggu Ketua', $terbuka->where('status', 'Diajukan')->count()], ['Siap dibayar', $terbuka->where('status', 'Disetujui')->where('bersih', '>=', 0)->count()], ['Kurang bayar', $terbuka->where('status', 'Disetujui')->where('bersih', '<', 0)->count()], ['Selesai', AnggotaKeluar::where('status', 'Selesai')->count()]],
            'formulir' => $tab === 'antrean' && $r->user()->boleh('keanggotaan_keluar.tambah') ? $this->isianAjukan($r) : null,
            'penabung' => $tab === 'penabung' && $r->user()->boleh('keanggotaan_keluar.tambah') ? $this->isianPenabung() : null,
        ]);
    }

    public static function ringkas(array $h): array
    {
        return [
            ...array_map(fn ($s) => ["{$s['nama']} (".($s['akun'] ?? '').')', rp($s['nominal'])], $h['simpanan']), ...($h['shu'] ? [['SHU berjalan (3301)', rp($h['shu'])]] : []), ['Total hak anggota', rp($h['hak'])],
            ...collect([...$h['pinjaman'], ...$h['talangan']])->flatMap(fn ($p) => [["{$p['nomor']} (sisa pokok)", rp(-$p['pokok'])], ["{$p['nomor']} (jasa)", rp(-$p['jasa'])]])->all(),
            ...($h['lain'] ? [[$h['lain_ket'] ?: 'Kewajiban lain', rp(-$h['lain'])]] : []), ['Total kewajiban', rp(-$h['kewajiban'])],
            [$h['bersih'] < 0 ? 'Kekurangan dibayar anggota' : 'Hak bersih dibayar ke anggota', rp(abs($h['bersih'])), 1],
            ...(($h['shu_tahun'] ?? null) ? [["SHU tahun {$h['shu_tahun']}", 'Dibayar setelah RAT']] : []),
        ];
    }

    private static function isianRekening(?AnggotaKeluar $k = null): array
    {
        return [Isian::teks('rek_bank', 'Bank untuk transfer SHU', $k?->rek_bank, wajib: false, contoh: 'Contoh: BRI'), Isian::teks('rek_nomor', 'Nomor rekening', $k?->rek_nomor, 'Hanya Penabung yang boleh mengosongkan. SHU ditransfer ke sini setelah RAT.', false),
            Isian::teks('rek_nama', 'Nama pemilik rekening', $k?->rek_nama, 'Kosongkan bila sama dengan nama anggota.', false)];
    }

    private static function rekening(Request $r): array
    {
        return ['bank' => $r->input('rek_bank'), 'nomor' => $r->input('rek_nomor'), 'nama' => $r->input('rek_nama')];
    }

    private function isianAjukan(Request $r): array
    {
        $pendapatan = Akun::where(['kelompok' => 'pendapatan', 'aktif' => true])->whereNotIn('kode', KasService::terkunci())->orderBy('kode')->get()->mapWithKeys(fn ($a) => [$a->kode => "{$a->kode} - {$a->nama}"]);

        return ['aksi' => url('keanggotaan/keluar/ajukan'), 'judul' => 'Tahap 1. Pengajuan anggota keluar', 'teks' => 'Saldo dan status anggota tidak berubah saat pengajuan.', 'tombol' => 'Simpan pengajuan', 'hitung' => url('hitung/keluar'), 'kolom' => 'dua', 'isian' => [
            Isian::anggota(terpilih: $r->integer('anggota') ?: null), Isian::tanggal('tanggal', 'Tanggal keluar'), Isian::kas('Rencana akun kas atau bank'), Isian::alasan('Alasan keluar', 'Contoh: pensiun, pindah tugas, atau mengundurkan diri'),
            ...self::isianRekening(),
            Isian::uang('lain', 'Kewajiban lain', null, null, false), Isian::teks('lain_ket', 'Keterangan kewajiban lain', wajib: false, contoh: 'Contoh: potongan administrasi'),
            Isian::pilih('lain_akun', 'Akun kredit kewajiban lain', $pendapatan, '4109', wajib: false),
        ]];
    }

    public function hitung(Request $r, Buku $buku)
    {
        Ditolak::bila(! $r->integer('anggota_id'), 'Pilih anggota untuk melihat hak dan kewajibannya.');
        $a = Anggota::findOrFail($r->integer('anggota_id'));
        $t = $buku->tanggal($r->input('tanggal'), $a->tanggal_masuk, 'tanggal masuk');
        $this->s->periksa($a, $t);

        $utang = app(ShuService::class)->belumDibayar($a->id)->map(fn ($n, $tahun) => "SHU $tahun ".rp($n))->join(', ');

        return ['baris' => self::ringkas($this->s->hitung($a, $t, angka($r->input('lain')), (string) $r->input('lain_ket'))), 'awas' => $utang ? "$utang sudah disahkan tetapi belum dibayar, dan tidak termasuk hitungan ini. Bayarkan lewat menu Pembayaran SHU." : ''];
    }

    public function ajukan(Request $r)
    {
        Ditolak::bila(! $r->integer('anggota_id'), 'Pilih anggota aktif lebih dulu.');
        $k = $this->s->ajukan($r->integer('anggota_id'), $r->input('tanggal'), $r->input('alasan'), angka($r->input('lain')), $r->input('lain_ket'), $r->input('akun'), $r->input('lain_akun'), self::rekening($r));

        return $this->selesai("Pengajuan {$k->nomor} tersimpan dan menunggu Ketua. Saldo dan status anggota belum berubah.", url('keanggotaan/keluar'));
    }

    public function formPutuskan(AnggotaKeluar $keluar)
    {
        $h = $this->s->hitung($keluar->anggota, $keluar->tanggal_keluar, $keluar->rincian['lain'], $keluar->rincian['lain_ket']);

        return $this->jendela(['judul' => 'Tahap 2. Pemeriksaan Ketua', 'teks' => "{$keluar->nomor}, {$keluar->anggota->nama}. Alasan: {$keluar->alasan}. ".($keluar->catatan ?? ''), 'tombol' => 'Setujui, lanjut pembayaran', 'tolak' => 'Tolak pengajuan', 'ringkas' => self::ringkas($h), 'isian' => [
            Isian::teks('catatan', 'Catatan persetujuan', wajib: false, contoh: 'Contoh: disetujui, bayar lewat bank'),
        ]]);
    }

    public function putuskan(Request $r, AnggotaKeluar $keluar)
    {
        $ya = $this->setuju($r);
        $this->s->putuskan($keluar->id, $ya, $r->input('alasan_tolak'), $r->input('catatan'));

        return $this->selesai($ya ? "{$keluar->nomor} disetujui. Bendahara bisa menyelesaikan pembayarannya." : "{$keluar->nomor} ditolak.");
    }

    public function formSelesaikan(AnggotaKeluar $keluar)
    {
        $kurang = $keluar->bersih < 0;

        return $this->jendela(['judul' => 'Tahap 3. Pembayaran dan jurnal', 'teks' => "{$keluar->nomor}, {$keluar->anggota->nama}. Simpanan ditutup, pinjaman dilunasi, dan statusnya menjadi Keluar.", 'tombol' => 'Konfirmasi dan selesaikan', 'ringkas' => self::ringkas($keluar->rincian), 'pratinjau' => true, 'isian' => [
            Isian::tanggal('tanggal', 'Tanggal pembayaran'), Isian::kas($kurang ? 'Masuk ke akun' : 'Dibayar dari akun', $keluar->akun_kode), Isian::teks('referensi', 'No. referensi atau bukti transfer', wajib: false, contoh: 'Contoh: TRF-20261229-01'),
            Isian::teks('catatan', 'Catatan pembayaran', wajib: false), ...($kurang ? [Isian::centang('diterima', 'Kekurangan '.rp(-$keluar->bersih).' sudah diterima dari anggota', false, true)] : []),
        ]]);
    }

    public function selesaikan(Request $r, AnggotaKeluar $keluar)
    {
        $ok = $this->s->selesaikan($keluar->id, $r->input('tanggal'), $r->input('akun'), $r->boolean('diterima'), $r->input('referensi'), $r->input('catatan'));

        return $this->selesai($ok ? "{$keluar->nomor} selesai. {$keluar->anggota->nama} sudah keluar dan jurnalnya dibukukan." : 'Saldo berubah sejak disetujui, jadi pengajuan dikirim lagi ke Ketua dengan angka terbaru.');
    }

    public function formRekening(AnggotaKeluar $keluar)
    {
        return $this->jendela(['judul' => 'Rekening untuk transfer SHU', 'teks' => "{$keluar->nomor}, {$keluar->anggota->nama}.", 'tombol' => 'Simpan rekening', 'isian' => self::isianRekening($keluar)]);
    }

    public function rekeningSimpan(Request $r, AnggotaKeluar $keluar)
    {
        $this->s->ubahRekening($keluar->id, self::rekening($r));

        return $this->selesai("Rekening {$keluar->anggota->nama} tersimpan.");
    }

    private function pastikanBolehBatal(): void
    {
        $u = request()->user();
        abort_unless($u->boleh('keanggotaan_keluar.batalkan') || $u->boleh('keanggotaan_keluar.setujui'), 403);
    }

    public function formBatal(AnggotaKeluar $keluar)
    {
        $this->pastikanBolehBatal();

        return $this->jendela(['judul' => 'Batalkan pengajuan keluar', 'teks' => "{$keluar->anggota->nama} akan tetap menjadi anggota.", 'tombol' => 'Batalkan pengajuan', 'bahaya' => true, 'isian' => [Isian::alasan()]]);
    }

    public function batal(Request $r, AnggotaKeluar $keluar)
    {
        $this->pastikanBolehBatal();
        $this->s->batalkan($keluar->id, $r->input('alasan'));

        return $this->selesai('Pengajuan keluar dibatalkan.');
    }

    public function rincian(AnggotaKeluar $keluar)
    {
        return $this->jendela(['baca' => true, 'judul' => "{$keluar->nomor}, {$keluar->anggota->nama}", 'ringkas' => [
            ['Status', self::status($keluar)], ...self::ringkas($keluar->rincian), ...($keluar->alasan_shu ? [['Alasan koreksi SHU', $keluar->alasan_shu]] : []), ...($keluar->statusShu() ? [['Status SHU', $keluar->statusShu()]] : []), ['Rekening SHU', $keluar->rekening() ?? '-'], ['Jurnal', $keluar->jurnal?->nomor ?? 'Belum dibukukan'],
            ['Diajukan oleh', $keluar->pembuat->name], ['Disetujui oleh', $keluar->pemutus?->name ?? '-'], ['Diselesaikan oleh', $keluar->pembayar?->name ?? '-'], ['Referensi pembayaran', $keluar->referensi ?? '-'],
        ], 'sisip' => ['keanggotaan.riwayat', ['riwayat' => $keluar->riwayat ?? []]]]);
    }

    public static function status(AnggotaKeluar $k): string
    {
        return match (true) {
            $k->status === 'Diajukan' => 'Menunggu Ketua',
            $k->status === 'Disetujui' && $k->bersih < 0 => 'Kurang bayar',
            $k->status === 'Disetujui' => 'Siap bayar',
            default => $k->status,
        };
    }

    // --- Aktif ke Penabung ----------------------------------------------------------------

    private function isianPenabung(): array
    {
        return ['aksi' => url('keanggotaan/keluar/penabung'), 'judul' => 'Ubah anggota Aktif menjadi Penabung', 'teks' => 'Semua pinjaman dan talangan harus lunas lebih dulu. Simpanan pokok dan wajib dipindahkan ke tabungan atau dicairkan.', 'tombol' => 'Ubah ke Penabung', 'hitung' => url('hitung/penabung'), 'pratinjau' => true, 'kolom' => 'dua', 'isian' => [
            Isian::anggota(fn ($q) => $q->where('jenis', 'Aktif')), Isian::tanggal('tanggal', 'Tanggal perubahan'), Isian::pilih('metode', 'Perlakuan pokok dan wajib', ['tabungan' => 'Pindahkan ke tabungan', 'cair' => 'Cairkan lewat kas atau bank']),
            Isian::tabungan('Tabungan tujuan, bila dipindahkan', false), Isian::kas('Akun pembayaran, bila dicairkan'), Isian::alasan('Alasan perubahan', 'Contoh: permintaan pindah menjadi penabung'),
        ]];
    }

    public function hitungPenabung(Request $r, SimpananService $s)
    {
        Ditolak::bila(! $r->integer('anggota_id'), 'Pilih anggota Aktif lebih dulu.');
        $saldo = $s->saldo($r->integer('anggota_id'));
        $ekuitas = JenisSimpanan::where('kategori', 'ekuitas')->orderBy('id')->get();

        return ['baris' => [...$ekuitas->map(fn ($j) => [$j->nama, rp($saldo[$j->id] ?? 0)]), ['Total yang dipindahkan', rp($ekuitas->sum(fn ($j) => $saldo[$j->id] ?? 0)), 1]]];
    }

    public function penabung(Request $r, SimpananService $s)
    {
        Ditolak::bila(! $r->integer('anggota_id'), 'Pilih anggota aktif lebih dulu.');
        $a = Anggota::findOrFail($r->integer('anggota_id'));
        $s->jadiPenabung($a->id, $r->input('tanggal'), $r->input('alasan'), (string) $r->input('metode'), $r->input('akun'), (int) $r->input('tabungan'));

        return $this->selesai("{$a->nama} sekarang menjadi anggota Penabung.");
    }
}
