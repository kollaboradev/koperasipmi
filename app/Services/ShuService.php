<?php

namespace App\Services;

use App\Models\Akun;
use App\Models\Anggota;
use App\Models\AnggotaKeluar;
use App\Models\JenisSimpanan;
use App\Models\Pencairan;
use App\Models\RiwayatJenis;
use App\Models\ShuRincian;
use App\Models\ShuTahunan;
use App\Models\TransaksiKas;
use App\Support\Ditolak;
use App\Support\Hitung;
use App\Support\KodeAkun;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

class ShuService
{
    public function __construct(private Buku $buku, private Aturan $aturan, private SimpananService $simpanan) {}

    /** Perhitungan SHU satu tahun buku sampai tanggal tertentu, selalu dibaca langsung dari pembukuan. */
    public function hitung(int $tahun, ?string $sampai = null): array
    {
        $sampai ??= "$tahun-12-31";
        $dasar = $this->sumber($tahun, $sampai);

        return Hitung::shu($dasar, $this->aturan->persenShu($tahun), $this->peserta("$tahun-01-01", $sampai));
    }

    /** Ringkasan pendapatan dan beban saja, dipakai saat SHU belum bisa dibagi. */
    public function dasar(int $tahun): array
    {
        $d = $this->sumber($tahun, "$tahun-12-31");
        $pendapatan = $d['jasa'] + $d['bunga'] + $d['lain'];

        return ['pendapatan_jasa' => $d['jasa'], 'pendapatan_bunga' => $d['bunga'], 'pendapatan_lain' => $d['lain'], 'beban' => $d['beban'], 'shu_keluar' => $d['keluar'], 'pendapatan' => $pendapatan, 'bersih' => $pendapatan - $d['beban'] - $d['keluar']];
    }

    private function sumber(int $tahun, string $sampai): array
    {
        $awal = "$tahun-01-01";
        $nilai = DB::table('jurnal_baris as b')->join('jurnal as j', 'j.id', '=', 'b.jurnal_id')->join('akun as a', 'a.kode', '=', 'b.akun_kode')
            ->whereBetween('j.tanggal', [$awal, $sampai])->whereIn('a.kelompok', ['pendapatan', 'beban'])
            ->groupBy('a.kode', 'a.kelompok')->selectRaw('a.kode, a.kelompok, SUM(b.kredit - b.debit) as n')->get();
        $jasa = [KodeAkun::JASA, KodeAkun::JASA_TALANGAN];
        $pendapatan = $nilai->where('kelompok', 'pendapatan')->mapWithKeys(fn ($r) => [$r->kode => (int) $r->n]);

        return [
            'jasa' => (int) $pendapatan->only($jasa)->sum(),
            'bunga' => $pendapatan[KodeAkun::BUNGA_BANK] ?? 0,
            'lain' => (int) $pendapatan->except([...$jasa, KodeAkun::BUNGA_BANK])->sum(),
            'beban' => -(int) $nilai->where('kelompok', 'beban')->sum('n'),
            'keluar' => (int) AnggotaKeluar::where('status', 'Selesai')->whereBetween('tanggal_keluar', [$awal, $sampai])->sum('shu'),
        ];
    }

    /**
     * Hanya anggota berjenis Aktif pada tanggal batas; perubahan jenis sesudahnya tidak mengubah tahun yang lalu.
     * Anggota yang keluar di tahun itu tetap ikut. Modalnya adalah simpanan sesaat sebelum dikembalikan. Yang SHU-nya
     * sudah dibayar saat keluar menurut aturan lama (shu_menunggu = 0) tidak ikut lagi, supaya tidak terbayar dua kali.
     */
    private function peserta(string $awal, string $sampai): array
    {
        $jenisDulu = RiwayatJenis::where('tanggal', '>', $sampai)->orderByDesc('tanggal')->orderByDesc('id')->pluck('jenis_lama', 'anggota_id');
        $modal = DB::table('transaksi_simpanan as t')->join('jenis_simpanan as j', 'j.id', '=', 't.jenis_simpanan_id')->where('j.kategori', 'ekuitas')
            ->where('t.tanggal', '<=', $sampai)->where('t.sumber', '<>', 'anggota_keluar')->groupBy('t.anggota_id')->selectRaw("t.anggota_id, SUM(IF(t.arah = 'masuk', t.nominal, -t.nominal)) as n")->pluck('n', 'anggota_id');
        $jasa = DB::query()->fromSub(
            DB::table('pembayaran_pinjaman')->select('anggota_id', 'jasa')->whereBetween('tanggal', [$awal, $sampai])
                ->unionAll(DB::table('pembayaran_talangan')->select('anggota_id', 'jasa')->whereBetween('tanggal', [$awal, $sampai])), 'x')
            ->groupBy('anggota_id')->selectRaw('anggota_id, SUM(jasa) as n')->pluck('n', 'anggota_id');

        return Anggota::where('status', '<>', 'Calon')->where('tanggal_masuk', '<=', $sampai)
            ->where(fn ($q) => $q->whereNull('tanggal_keluar')->orWhere('tanggal_keluar', '>', $sampai)
                ->orWhereIn('id', AnggotaKeluar::where(['status' => 'Selesai', 'shu_menunggu' => true])->whereBetween('tanggal_keluar', [$awal, $sampai])->select('anggota_id')))->orderBy('id')->get(['id', 'jenis'])
            ->filter(fn ($a) => ($jenisDulu[$a->id] ?? $a->jenis) === 'Aktif')
            ->map(fn ($a) => ['anggota_id' => $a->id, 'modal' => max(0, (int) ($modal[$a->id] ?? 0)), 'jasa' => max(0, (int) ($jasa[$a->id] ?? 0))])->values()->all();
    }

    /** @param array<string,float> $p */
    public function aturPersen(int $tahun, array $p): void
    {
        Ditolak::bila($this->sudahSah($tahun), "SHU tahun $tahun sudah disahkan, jadi pengaturannya terkunci.");
        Ditolak::bila((bool) array_filter($p, fn ($n) => $n < 0 || $n > 100), 'Setiap persentase harus antara 0 dan 100.');
        $alokasi = $p['pengurus'] + $p['souvenir'] + $p['cadangan'] + $p['anggota'];
        Ditolak::bila(abs($alokasi - 100) > 0.0001, "Total alokasi SHU harus tepat 100%, saat ini $alokasi%.");
        Ditolak::bila(abs($p['modal'] + $p['jasa'] - 100) > 0.0001, 'Total porsi modal dan jasa anggota harus tepat 100%, saat ini '.($p['modal'] + $p['jasa']).'%.');
        DB::table('shu_pengaturan')->updateOrInsert(['tahun' => $tahun], [...$p, 'user_id' => $this->buku->pelaku()->id, 'updated_at' => now(), 'created_at' => now()]);
        $this->buku->catat('shu', "Mengubah alokasi SHU tahun $tahun.", "SHU $tahun");
    }

    private function sidik(array $h): string
    {
        $r = $h['ringkas'];
        $persen = array_map(floatval(...), $r['persen']);
        unset($r['persen']);
        ksort($r);
        ksort($persen);

        return md5(json_encode([$r, $persen, array_map(array_values(...), $h['rincian'])]));
    }

    public function simpanDraf(int $tahun): ShuTahunan
    {
        return $this->buku->transaksi(function () use ($tahun) {
            Ditolak::bila($tahun < 2000 || $tahun > (int) now()->year, 'Tahun buku tidak valid.');
            $s = ShuTahunan::find($tahun);
            Ditolak::bila($s && in_array($s->status, ['Disahkan', 'Dibayar'], true), "SHU $tahun sudah disahkan, jadi tidak bisa dihitung ulang.");
            $h = $this->hitung($tahun);
            $s = ShuTahunan::updateOrCreate(['tahun' => $tahun], [
                'status' => 'Draf', 'hasil' => [...$h['ringkas'], 'sidik' => $this->sidik($h)], 'catatan_pengawas' => null, 'diperiksa_oleh' => null, 'dibuat_oleh' => $this->buku->pelaku()->id,
            ]);
            ShuRincian::where('tahun', $tahun)->delete();
            foreach (array_chunk($h['rincian'], 500) as $bagian) {
                ShuRincian::insert(array_map(fn ($r) => [...$r, 'tahun' => $tahun], $bagian));
            }
            $this->buku->catat('shu', "Menghitung SHU $tahun: ".rp($h['ringkas']['bersih']).'.');

            return $s;
        });
    }

    private function pastikanSesuai(ShuTahunan $s): void
    {
        Ditolak::bila(! hash_equals($s->hasil['sidik'], $this->sidik($this->hitung($s->tahun))), 'Pembukuan berubah setelah draf dibuat. Hitung ulang SHU lebih dulu.');
    }

    public function periksa(int $tahun, ?string $catatan): void
    {
        $this->buku->transaksi(function () use ($tahun, $catatan) {
            $s = ShuTahunan::findOrFail($tahun);
            Ditolak::bila($s->status !== 'Draf', "SHU $tahun sudah {$s->status}.");
            $this->buku->pastikanBukanPengaju($s->dibuat_oleh);
            $this->pastikanSesuai($s);
            $s->update(['status' => 'Diperiksa', 'catatan_pengawas' => mb_substr((string) $catatan, 0, 500), 'diperiksa_oleh' => $this->buku->pelaku()->id]);
            $this->buku->catat('shu', "Memeriksa SHU $tahun.");
        });
    }

    public function sahkan(int $tahun, ?string $tanggal, ?string $catatan): void
    {
        $this->buku->transaksi(function () use ($tahun, $tanggal, $catatan) {
            $s = ShuTahunan::findOrFail($tahun);
            $langsung = $s->status === 'Draf' && $this->buku->pelaku()->superAdmin();
            Ditolak::bila($s->status !== 'Diperiksa' && ! $langsung, $s->status === 'Draf' ? 'SHU harus diperiksa Pengawas dulu.' : "SHU $tahun sudah {$s->status}.");
            $tanggal = $this->buku->tanggal($tanggal, "$tahun-12-31", 'akhir tahun buku');
            Ditolak::bila(AnggotaKeluar::whereIn('status', AnggotaKeluar::TERBUKA)->whereYear('tanggal_keluar', $tahun)->exists(), "Masih ada anggota keluar tahun $tahun yang belum selesai.");
            // Sesudah disahkan, transaksi bertanggal tahun itu ditolak. Jadi semua pengajuannya harus tuntas dulu.
            foreach ([TransaksiKas::class => 'transaksi kas', Pencairan::class => 'pencairan tabungan'] as $model => $nama) {
                Ditolak::bila($model::where('status', 'Diajukan')->whereYear('tanggal', $tahun)->exists(), "Masih ada $nama tahun $tahun yang menunggu keputusan. Setujui atau tolak lebih dulu.");
            }
            $this->pastikanSesuai($s);
            $h = $s->hasil;
            $selisih = $h['pembulatan'];
            $j = $this->buku->jurnal($tanggal, 'pengesahan_shu', "Pengesahan pembagian SHU $tahun", [
                [KodeAkun::SHU_BERJALAN, $h['bersih'], 0], [KodeAkun::UTANG_PENGURUS, 0, $h['pengurus']], [KodeAkun::UTANG_SOUVENIR, 0, $h['souvenir']],
                [KodeAkun::CADANGAN, 0, $h['cadangan']], [KodeAkun::UTANG_SHU, 0, $h['dibagikan']], [KodeAkun::PEMBULATAN, max(0, -$selisih), max(0, $selisih)],
            ]);
            $s->update(['status' => 'Disahkan', 'tanggal_sah' => $tanggal, 'catatan_rat' => mb_substr((string) $catatan, 0, 500), 'jurnal_id' => $j->id, 'disahkan_oleh' => $this->buku->pelaku()->id]);
            $this->tandaiSelesai($s);
            $this->buku->catat('shu', "Mengesahkan SHU $tahun ".rp($h['bersih']).'.');
        });
    }

    private function tandaiSelesai(ShuTahunan $s): void
    {
        if (! $s->rincian()->where('nominal', '>', 0)->whereNull('tanggal_bayar')->exists()) {
            $s->update(['status' => 'Dibayar']);
        }
    }

    /** @param int[] $rincianId */
    public function bayar(int $tahun, array $rincianId, string $metode, ?string $tanggal, ?int $tabunganId = null): int
    {
        return $this->buku->transaksi(function () use ($tahun, $rincianId, $metode, $tanggal, $tabunganId) {
            $s = ShuTahunan::findOrFail($tahun);
            Ditolak::bila($s->status === 'Dibayar', "SHU $tahun sudah dibayarkan semua.");
            Ditolak::bila($s->status !== 'Disahkan', "SHU $tahun belum disahkan.");
            Ditolak::bila(! in_array($metode, ['tunai', 'transfer', 'tabungan'], true), 'Pilih cara pembayaran.');
            $tanggal = $this->buku->tanggal($tanggal, $s->tanggal_sah, 'tanggal pengesahan');
            $baris = $s->rincian()->with('anggota')->whereIn('id', $rincianId)->where('nominal', '>', 0)->get();
            Ditolak::bila($baris->isEmpty(), 'Pilih anggota yang SHU-nya dibayar.');
            $tujuan = $metode === 'tabungan' ? (JenisSimpanan::where('kategori', 'kewajiban')->find($tabunganId) ?? throw new Ditolak('Pilih tabungan tujuan.')) : null;
            $lawan = $tujuan?->akun_kode ?? ($metode === 'tunai' ? KodeAkun::KAS : KodeAkun::BANK);
            $total = (int) $baris->sum('nominal');
            if (! $tujuan) {
                $this->buku->pastikanSaldo($lawan, $total);
            }
            foreach ($baris as $r) {
                Ditolak::bila($r->tanggal_bayar !== null, "SHU {$r->anggota->nama} sudah dibayarkan.");
                $j = $this->buku->jurnal($tanggal, 'bayar_shu', "Pembayaran SHU $tahun, {$r->anggota->nama}", [[KodeAkun::UTANG_SHU, $r->nominal, 0], [$lawan, 0, $r->nominal]]);
                if ($tujuan) {
                    $this->simpanan->catat($this->buku->anggotaAktif($r->anggota_id), $tujuan, 'masuk', $r->nominal, $tanggal, $j, 'shu', KodeAkun::UTANG_SHU, "SHU $tahun");
                }
                $r->update(['metode' => $metode, 'tanggal_bayar' => $tanggal, 'jurnal_id' => $j->id]);
            }
            $this->tandaiSelesai($s);
            $this->buku->catat('shu', "Membayar SHU $tahun untuk {$baris->count()} anggota sebesar ".rp($total).'.');

            return $total;
        });
    }

    /** SHU tahun lalu yang sudah disahkan tetapi belum diterima anggota. Dibayar dari menu Pembayaran SHU, juga sesudah ia keluar. */
    public function belumDibayar(int $anggotaId): Collection
    {
        return ShuRincian::where('anggota_id', $anggotaId)->where('nominal', '>', 0)->whereNull('tanggal_bayar')
            ->whereIn('tahun', ShuTahunan::whereIn('status', ['Disahkan', 'Dibayar'])->select('tahun'))->orderBy('tahun')->pluck('nominal', 'tahun');
    }

    /** Tahun buku yang sedang dikerjakan: tahun lalu selama SHU-nya belum disahkan, selain itu tahun berjalan. */
    public function tahunKerja(): int
    {
        $lalu = now()->year - 1;

        return ! $this->sudahSah($lalu) && DB::table('jurnal')->whereBetween('tanggal', ["$lalu-01-01", "$lalu-12-31"])->exists() ? $lalu : $lalu + 1;
    }

    public function sudahSah(int $tahun): bool
    {
        return ShuTahunan::where('tahun', $tahun)->whereIn('status', ['Disahkan', 'Dibayar'])->exists();
    }
}
