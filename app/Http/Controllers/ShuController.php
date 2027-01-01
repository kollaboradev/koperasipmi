<?php

namespace App\Http\Controllers;

use App\Models\Anggota;
use App\Models\AnggotaKeluar;
use App\Models\ShuTahunan;
use App\Models\User;
use App\Services\Aturan;
use App\Services\ShuService;
use App\Support\Ditolak;
use App\Support\Isian;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class ShuController extends Controller
{
    private const PERSEN = ['pengurus', 'souvenir', 'cadangan', 'anggota', 'modal', 'jasa'];

    public function __construct(private ShuService $s, private Aturan $aturan) {}

    private function tahun(Request $r): int
    {
        return min(max($r->integer('tahun') ?: $this->s->tahunKerja(), 2000), now()->year + 1);
    }

    // --- Pengaturan alokasi per tahun ------------------------------------------------------------

    public function pengaturan(Request $r)
    {
        $tahun = $this->tahun($r);
        $u = $r->user();

        return view('shu.pengaturan', [
            'tahun' => $tahun, 'kunci' => $this->s->sudahSah($tahun), 'persen' => $this->aturan->persenShu($tahun), 'riwayat' => DB::table('shu_pengaturan')->orderByDesc('tahun')->get(),
            'boleh' => $u->boleh('shu.tambah') || $u->boleh('shu.ubah') || $u->boleh('pengaturan_umum.ubah'),
        ]);
    }

    public function simpanPengaturan(Request $r)
    {
        $tahun = $this->tahun($r);
        $p = array_map(fn ($k) => (float) str_replace(',', '.', (string) $r->input($k)), array_combine(self::PERSEN, self::PERSEN));
        $this->s->aturPersen($tahun, $p);

        return $this->selesai("Pengaturan alokasi SHU tahun $tahun tersimpan.", url("shu/pengaturan?tahun=$tahun"));
    }

    // --- Perhitungan -----------------------------------------------------------------------------

    public function perhitungan(Request $r)
    {
        $tahun = $this->tahun($r);
        $shu = ShuTahunan::find($tahun);
        $terkunci = $shu && in_array($shu->status, ['Disahkan', 'Dibayar'], true);
        $galat = null;
        if ($terkunci) {
            $h = $shu->hasil;
            $rincian = $shu->rincian()->with('anggota')->get()->map(fn ($x) => (object) [...$x->only(['modal', 'jasa', 'shu_modal', 'shu_jasa', 'nominal']), 'anggota' => $x->anggota]);
        } else {
            try {
                $x = $this->s->hitung($tahun);
                $h = $x['ringkas'];
                $orang = Anggota::whereIn('id', array_column($x['rincian'], 'anggota_id'))->get()->keyBy('id');
                $rincian = collect($x['rincian'])->map(fn ($b) => (object) [...$b, 'anggota' => $orang[$b['anggota_id']]]);
            } catch (Ditolak $e) {
                [$h, $rincian, $galat] = [$this->s->dasar($tahun), collect(), $e->getMessage()];
            }
        }

        return view('shu.perhitungan', ['tahun' => $tahun, 'shu' => $shu, 'terkunci' => $terkunci, 'h' => $h, 'galat' => $galat, 'rincian' => $rincian->sortBy('anggota.nama')->values(), 'penabung' => Anggota::where(['status' => 'Aktif', 'jenis' => 'Penabung'])->count()]);
    }

    public function simpanDraf(Request $r)
    {
        $tahun = $this->tahun($r);
        $this->s->simpanDraf($tahun);

        return $this->selesai("Draf perhitungan SHU tahun $tahun tersimpan untuk diperiksa Pengawas.", url("shu/perhitungan?tahun=$tahun"));
    }

    // --- Pemeriksaan dan pengesahan ----------------------------------------------------------------

    public function pengesahan(Request $r)
    {
        $daftar = ShuTahunan::orderByDesc('tahun')->get();
        $pilih = $daftar->firstWhere('tahun', $r->integer('tahun')) ?? $daftar->first();
        $u = $r->user();
        $isian = null;
        if ($pilih?->status === 'Draf' && ($u->peran_id === 'pengawas' || $u->boleh('shu.setujui')) && ! $u->superAdmin() && $u->peran_id !== 'ketua') {
            $isian = ['aksi' => url("shu/pengesahan/{$pilih->tahun}/periksa"), 'judul' => 'Catatan pemeriksaan Pengawas', 'tombol' => 'Tandai sudah diperiksa Pengawas', 'isian' => [Isian::teks('catatan', 'Catatan', wajib: false, contoh: 'Contoh: perhitungan dan bukti jurnal telah sesuai')]];
        } elseif ($pilih && $u->boleh('shu.setujui') && ($pilih->status === 'Diperiksa' || ($pilih->status === 'Draf' && $u->superAdmin()))) {
            $isian = ['aksi' => url("shu/pengesahan/{$pilih->tahun}/sahkan"), 'judul' => 'Pengesahan setelah RAT', 'teks' => "Setelah disahkan, angka dikunci dan transaksi tahun {$pilih->tahun} tidak bisa ditambah atau diubah lagi.", 'tombol' => 'Sahkan SHU dan kunci jurnal utang', 'pratinjau' => true, 'kolom' => 'dua', 'isian' => [Isian::tanggal('tanggal', 'Tanggal jurnal pengesahan'), Isian::teks('catatan', 'Catatan keputusan RAT', wajib: false, contoh: 'Disahkan dalam RAT tahun buku ...')]];
        }

        return view('shu.pengesahan', ['daftar' => $daftar, 's' => $pilih, 'formulir' => $isian, 'nama' => User::whereIn('id', array_filter([$pilih?->dibuat_oleh, $pilih?->diperiksa_oleh, $pilih?->disahkan_oleh]))->pluck('name', 'id'),
            'rincian' => $pilih ? $pilih->rincian()->with('anggota')->get()->sortBy('anggota.nama')->values() : collect()]);
    }

    public function periksa(Request $r, int $tahun)
    {
        abort_unless($r->user()->peran_id === 'pengawas' || $r->user()->boleh('shu.setujui'), 403);
        $this->s->periksa($tahun, $r->input('catatan'));

        return $this->selesai("Draf SHU tahun $tahun ditandai sudah diperiksa.");
    }

    public function sahkan(Request $r, int $tahun)
    {
        $this->s->sahkan($tahun, $r->input('tanggal'), $r->input('catatan'));

        return $this->selesai("SHU tahun $tahun disahkan, dikunci, dan dijurnal ke akun utang masing-masing.");
    }

    // --- Pembayaran ----------------------------------------------------------------------------------

    public function pembayaran(Request $r)
    {
        $siap = ShuTahunan::whereIn('status', ['Disahkan', 'Dibayar'])->withCount(['rincian as jumlah' => fn ($q) => $q->where('nominal', '>', 0), 'rincian as dibayar' => fn ($q) => $q->whereNotNull('tanggal_bayar')])->orderByDesc('tahun')->get();
        $s = $siap->firstWhere('tahun', $r->integer('tahun')) ?? $siap->first();

        $rekening = AnggotaKeluar::with('anggota')->where('status', 'Selesai')->whereNotNull('rek_nomor')->orderBy('id')->get()->mapWithKeys(fn ($k) => [$k->anggota_id => $k->rekening()]);

        return view('shu.pembayaran', ['siap' => $siap, 's' => $s, 'rekening' => $rekening, 'rincian' => $s ? $s->rincian()->with('anggota')->where('nominal', '>', 0)->get()->sortBy('anggota.nama')->values() : collect()]);
    }

    public function bayar(Request $r, int $tahun)
    {
        $pilih = array_map(intval(...), (array) $r->input('pilih', []));
        $n = $this->s->bayar($tahun, $pilih, (string) $r->input('metode'), $r->input('tanggal'), $r->integer('tabungan') ?: null);

        return $this->selesai('Pembayaran SHU berhasil untuk '.count($pilih).' anggota sebesar '.rp($n).'.');
    }
}
