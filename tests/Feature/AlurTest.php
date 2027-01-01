<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\AnggotaKeluar;
use App\Models\Jurnal;
use App\Models\PembayaranPinjaman;
use App\Models\Pinjaman;
use App\Models\ShuTahunan;
use App\Models\TransaksiSimpanan;
use App\Models\User;
use App\Services\Aturan;
use App\Services\Buku;
use App\Services\KasService;
use App\Services\KeluarService;
use App\Services\PinjamanService;
use App\Services\ShuService;
use App\Services\SimpananService;
use App\Services\TalanganService;
use App\Support\Ditolak;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

class AlurTest extends TestCase
{
    private PinjamanService $p;

    private Anggota $budi;

    protected function setUp(): void
    {
        parent::setUp();
        $this->p = app(PinjamanService::class);
        $this->sebagai('super_admin');
        app(KasService::class)->catat('penerimaan', '2025-01-02', '1102', '3201', 200_000_000, 'Dana awal');
        $this->budi = $this->anggota('Budi');
    }

    private const REK = ['bank' => 'BRI', 'nomor' => '1234 5678 90'];

    private function saldo(string $kode = '1102'): int
    {
        return app(Buku::class)->saldo($kode);
    }

    public function test_setoran_ganda_penabung_dan_pembatalan(): void
    {
        $s = app(SimpananService::class);
        $this->setor($this->budi, 'pokok', 100_000, '2025-01-03');
        $this->ditolak('/sudah menyetor/', fn () => $this->setor($this->budi, 'pokok', 100_000, '2025-01-20'));
        $this->setor($this->budi, 'pokok', 100_000, '2025-02-03');
        $this->setor($this->budi, 'wajib', 10_000, '2025-01-03');
        $this->ditolak('/sudah menyetor/', fn () => $this->setor($this->budi, 'wajib', 10_000, '2025-06-03'));
        $dewi = $this->anggota('Dewi', 'Penabung');
        $this->ditolak('/Penabung/', fn () => $this->setor($dewi, 'pokok', 100_000, '2025-01-03'));

        $t = TransaksiSimpanan::firstOrFail();
        $s->batalkanSetoran($t->id, 'Salah anggota');
        $this->ditolak('/sudah pernah/', fn () => $s->batalkanSetoran($t->id, 'Lagi'));
        $this->setor($this->budi, 'pokok', 100_000, '2025-01-05');
        $this->assertSame(210_000, $s->saldo($this->budi->id)->sum());
        $this->bukuCocok();

        // Satu baris salah membatalkan seluruh setoran massal.
        $keluar = $this->anggota('Lama');
        $keluar->update(['status' => 'Keluar']);
        $n = Jurnal::count();
        $this->ditolak('/Keluar/', fn () => $s->setor($this->jenis('hari_raya'), [$this->budi->id => 50_000, $keluar->id => 50_000], '2025-01-06', null, '1102'));
        $this->assertSame($n, Jurnal::count());
    }

    public function test_pinjaman_dari_pengajuan_sampai_lunas(): void
    {
        $dewi = $this->anggota('Dewi', 'Penabung');
        $ajukan = fn (Anggota $a, int $pokok, int $tenor) => $this->p->ajukan($a->id, $pokok, $tenor, '2025-01-10', '1102', '');
        $this->sebagai('petugas');
        $this->ditolak('/Penabung/', fn () => $ajukan($dewi, 1_000_000, 10));
        $this->ditolak('/50\.000\.000/', fn () => $ajukan($this->budi, 50_000_001, 72));
        $this->ditolak('/72/', fn () => $ajukan($this->budi, 10_000_000, 73));
        $p = $this->pinjam($this->budi, 1_000_000, 6, '2025-01-10');
        $this->ditolak('/top up/', fn () => $ajukan($this->budi, 1_000_000, 10));
        $this->ditolak('/urut/', fn () => $this->p->angsur([$p->id => 3], '2025-02-10', '1102'));
        $this->angsur($p, 1);
        $this->ditolak('/urut/', fn () => $this->p->angsur([$p->id => 1], '2025-02-10', '1102'));
        $this->bukuCocok();
        $this->angsur($p, 5);
        $this->assertSame(['Lunas', 'angsuran', 0], array_values($p->fresh()->only('status', 'cara_lunas', 'sisa_pokok')));
        $this->assertSame(200_060_000, $this->saldo());

        // Koreksi harus dari pembayaran terakhir.
        $b = PembayaranPinjaman::orderBy('id')->pluck('id');
        $this->ditolak('/lebih baru/', fn () => $this->p->batalkanBayar($b[0], 'Uji urutan'));
        $this->p->batalkanBayar($b[5], 'Belum dibayar');
        $this->p->batalkanBayar($b[4], 'Belum dibayar');
        $this->assertSame(['Berjalan', 4], array_values($p->fresh()->only('status', 'angsuran_dibayar')));
        $this->bukuCocok();
    }

    public function test_pengaju_tidak_boleh_memutuskan_sendiri(): void
    {
        $this->sebagai('ketua');
        $p = $this->p->ajukan($this->budi->id, 1_000_000, 10, '2025-01-10', '1102', '');
        $this->ditolak('/orang lain/', fn () => $this->p->putuskan($p->id, true));
        $this->ditolak('/belum disetujui/', fn () => $this->p->cairkan($p->id, '2025-01-10', '1102'));
    }

    public function test_top_up_sekali_jalan(): void
    {
        $lama = $this->pinjam($this->budi, 36_000_000, 36, '2025-01-10');
        $this->angsur($lama, 10);
        $this->sebagai('petugas');
        $this->ditolak('/lebih besar/', fn () => $this->p->ajukanTopup($lama->id, 29_240_000, 72, '2025-11-10', '1102', ''));
        $t = $this->p->ajukanTopup($lama->id, 50_000_000, 72, '2025-11-10', '1102', '');
        $this->ditolak('/belum selesai/', fn () => $this->p->ajukanTopup($lama->id, 50_000_000, 72, '2025-11-10', '1102', ''));
        $this->ditolak('/top up/', fn () => $this->p->lunasi($lama->id, '2025-11-10', '1102'));
        $sebelum = $this->saldo();
        $this->sebagai('ketua');
        $this->p->putuskanTopup($t->id, true, null, '2025-11-10');
        $this->ditolak('/Selesai/', fn () => $this->p->putuskanTopup($t->id, true, null, '2025-11-10'));
        $this->assertSame(20_760_000, $sebelum - $this->saldo());
        $this->assertSame('topup', $lama->fresh()->cara_lunas);
        $this->assertSame(0, $lama->jadwal()->where('status', 'belum')->count());
        $this->assertSame(50_000_000, $this->budi->pinjaman()->where('status', 'Berjalan')->sole()->sisa_pokok);
        $this->bukuCocok();
    }

    public function test_tunggakan_menahan_pelunasan_dan_memperingatkan_top_up(): void
    {
        $p = $this->pinjam($this->budi, 6_000_000, 6, '2025-06-01');
        // Top up tetap boleh diajukan; jumlah tunggakannya tercatat untuk dipertimbangkan Ketua.
        $t = $this->p->ajukanTopup($p->id, 10_000_000, 12, '2025-09-01', '1102', '');
        $this->assertSame(2, $this->p->hitungPelunasan($p->fresh(), '2025-09-01', false)['telat']);
        $this->p->tarikTopup($t->id, 'Ditunda');
        $this->ditolak('/menunggak/', fn () => $this->p->lunasi($p->id, '2025-09-01', '1102'));
        $this->angsur($p, 1);
        $sebelum = $this->saldo();
        // Sisa 5.000.000 + jasa 60.000 x (3 - 1 + 1).
        $this->p->lunasi($p->id, '2025-07-15', '1102');
        $this->assertSame(5_180_000, $this->saldo() - $sebelum);
        $this->bukuCocok();
        $this->p->batalkanBayar(PembayaranPinjaman::max('id'), 'Salah tombol');
        $this->assertSame(5, $p->jadwal()->where('status', 'belum')->count());
        $this->bukuCocok();
    }

    public function test_talangan(): void
    {
        $s = app(TalanganService::class);
        $this->sebagai('petugas');
        $this->ditolak('/1\.000\.000/', fn () => $s->ajukan($this->budi->id, 1_000_001, '2025-03-01', '1102', 'Berobat'));
        $t = $s->ajukan($this->budi->id, 1_000_000, '2025-03-01', '1102', 'Berobat');
        $this->ditolak('/masih memiliki talangan/', fn () => $s->ajukan($this->budi->id, 100_000, '2025-03-01', '1102', 'Lagi'));
        $this->sebagai('ketua');
        $s->putuskan($t->id, true, null, '2025-03-01');
        $this->sebagai('bendahara');
        $s->cairkan($t->id, '2025-03-01', '1102');
        $this->ditolak('/sudah Berjalan/', fn () => $s->cairkan($t->id, '2025-03-01', '1102'));
        $this->assertSame('Berjalan', $s->bayar($t->id, 400_000, 10_000, '2025-03-20', '1102')->status);
        $this->ditolak('/Jasa masih kurang/', fn () => $s->bayar($t->id, 600_000, 0, '2025-04-10', '1102'));
        $this->assertSame('Lunas', $s->bayar($t->id, 600_000, 10_000, '2025-04-10', '1102')->status);
        $this->bukuCocok();
    }

    public function test_kas_persetujuan_saldo_dan_pembatalan(): void
    {
        $k = app(KasService::class);
        $this->sebagai('petugas');
        foreach (['2101', '1201', '4101', '3301', '2201'] as $kode) {
            $this->ditolak('/menunya masing-masing/', fn () => $k->catat('pengeluaran', '2025-05-01', '1102', $kode, 1_000, 'Uji'));
        }
        $this->ditolak('/Saldo/', fn () => $k->catat('pengeluaran', '2025-05-01', '1101', '5102', 1_000, 'Kertas'));
        $t = $k->catat('pengeluaran', '2025-05-01', '1102', '5102', 250_000, 'Kertas');
        $this->assertSame(200_000_000, $this->saldo());
        $this->sebagai('ketua');
        $k->putuskan($t->id, true);
        $this->ditolak('/sudah Selesai/', fn () => $k->putuskan($t->id, true));
        $this->assertSame(199_750_000, $this->saldo());
        $this->sebagai('bendahara');
        $k->batalkan($t->id, 'Salah catat');
        $this->ditolak('/sudah Dibatalkan/', fn () => $k->batalkan($t->id, 'Lagi'));
        $this->assertSame(200_000_000, $this->saldo());

        $k->tutupBuku('2025-01', null);
        $this->ditolak('/tutup buku/', fn () => $this->setor($this->budi, 'pokok', 100_000, '2025-01-15'));
        $this->ditolak('/sudah lewat/', fn () => $k->tutupBuku('2026-12', null));
        $this->bukuCocok();
    }

    public function test_pencairan_tabungan(): void
    {
        $s = app(SimpananService::class);
        $j = $this->jenis('hari_raya');
        $this->setor($this->budi, 'hari_raya', 500_000, '2025-01-03');
        $this->sebagai('petugas');
        $this->ditolak('/hanya Rp500\.000/', fn () => $s->ajukanPencairan($j, [$this->budi->id => 600_000], '2025-06-01', '1102', ''));
        $p = $s->ajukanPencairan($j, [$this->budi->id => 400_000], '2025-06-01', '1102', '');
        $this->ditolak('/hanya Rp100\.000/', fn () => $s->ajukanPencairan($j, [$this->budi->id => 200_000], '2025-06-01', '1102', ''));
        $this->sebagai('ketua');
        $s->putuskanPencairan($p->id, true);
        $this->assertSame(100_000, $s->saldo($this->budi->id)[$j]);
        $this->sebagai('bendahara');
        $this->ditolak('/sudah dipakai/', fn () => $s->batalkanSetoran(TransaksiSimpanan::min('id'), 'Uji'));
        $this->bukuCocok();
    }

    public function test_shu_dihitung_diperiksa_disahkan_dibayar(): void
    {
        $s = app(ShuService::class);
        $sari = $this->anggota('Sari');
        $dewi = $this->anggota('Dewi', 'Penabung');
        foreach ([$this->budi, $sari] as $a) {
            $this->setor($a, 'pokok', 100_000, '2025-01-03');
        }
        $this->setor($dewi, 'hari_raya', 100_000, '2025-01-03');
        $p = $this->pinjam($this->budi, 12_000_000, 12, '2025-01-10');
        $this->angsur($p, 10);
        // Berubah jenis sesudah tahun buku tidak menggugurkan hak tahun itu.
        $this->sebagai('bendahara');
        app(SimpananService::class)->jadiPenabung($sari->id, '2026-02-01', 'Pensiun', 'tabungan', null, $this->jenis('hari_raya'));

        $h = $s->simpanDraf(2025)->hasil;
        $this->assertSame([1_200_000, 180_000, 60_000, 960_000], [$h['bersih'], $h['pengurus'], $h['souvenir'], $h['anggota']]);
        $r = ShuTahunan::find(2025)->rincian->pluck('nominal', 'anggota_id');
        $this->assertEquals([$this->budi->id => 720_000, $sari->id => 240_000], $r->all());
        $this->ditolak('/orang lain/', fn () => $s->periksa(2025, ''));
        $this->sebagai('ketua');
        $this->ditolak('/Pengawas/', fn () => $s->sahkan(2025, '2026-02-01', ''));
        $this->sebagai('pengawas');
        $s->periksa(2025, 'Cocok');
        $this->sebagai('super_admin');
        app(KasService::class)->jurnalUmum('2025-12-15', 'Susulan', null, [['5101', 100_000, 0], ['1102', 0, 100_000]]);
        $this->sebagai('ketua');
        $this->ditolak('/Hitung ulang/', fn () => $s->sahkan(2025, '2026-02-01', ''));
        $this->sebagai('bendahara');
        $s->simpanDraf(2025);
        $this->sebagai('pengawas');
        $s->periksa(2025, 'Cocok');
        $this->sebagai('ketua');
        $this->ditolak('/akhir tahun/', fn () => $s->sahkan(2025, '2025-12-30', ''));
        $s->sahkan(2025, '2026-02-01', 'RAT');
        $this->bukuCocok();
        $this->assertSame(0, $this->saldo('3301') + $this->saldo('4101') - $this->saldo('5101'));
        $this->ditolak('/disahkan/', fn () => $this->setor($this->budi, 'pokok', 100_000, '2025-11-01'));

        $this->sebagai('bendahara');
        $id = ShuTahunan::find(2025)->rincian->pluck('id', 'anggota_id');
        $s->bayar(2025, [$id[$this->budi->id]], 'transfer', '2026-02-02');
        $this->assertSame('Disahkan', ShuTahunan::find(2025)->status);
        $this->ditolak('/sudah dibayarkan/', fn () => $s->bayar(2025, [$id[$this->budi->id]], 'transfer', '2026-02-02'));
        $s->bayar(2025, [$id[$sari->id]], 'tabungan', '2026-02-02', $this->jenis('hari_raya'));
        $this->assertSame('Dibayar', ShuTahunan::find(2025)->status);
        $this->bukuCocok();
    }

    public function test_anggota_keluar_dengan_pinjaman(): void
    {
        $k = app(KeluarService::class);
        $this->setor($this->budi, 'pokok', 100_000, '2026-01-05');
        $u = User::create(['name' => 'Budi', 'email' => 'budi@uji.test', 'password' => 'x', 'peran_id' => 'anggota', 'anggota_id' => $this->budi->id, 'aktif' => true]);
        $p = $this->pinjam($this->budi, 1_200_000, 12, '2026-03-01');
        $this->ditolak('/sesudah tanggal keluar/', fn () => $k->ajukan($this->budi->id, '2026-02-01', 'Pindah', rekening: self::REK));
        $x = $k->ajukan($this->budi->id, '2026-12-31', 'Pindah tugas', rekening: self::REK);
        $this->ditolak('/proses keluar/', fn () => $this->setor($this->budi, 'hari_raya', 50_000, '2026-12-31'));
        $k->batalkan($x->id, 'Berubah pikiran');
        $this->angsur($p, 1);
        $x = $k->ajukan($this->budi->id, '2026-12-31', 'Pindah tugas', rekening: self::REK);
        $this->assertSame(1_100_000 + 12_000 * 6, $x->kewajiban);
        $this->assertSame($x->hak - $x->kewajiban, $x->bersih);
        $this->ditolak('/belum disetujui/', fn () => $k->selesaikan($x->id, '2026-12-31', '1102'));
        $this->sebagai('ketua');
        $k->putuskan($x->id, true);
        $this->sebagai('bendahara');
        $this->ditolak('/masih kurang/', fn () => $k->selesaikan($x->id, '2026-12-31', '1102'));
        $sebelum = $this->saldo();
        $this->assertTrue($k->selesaikan($x->id, '2026-12-31', '1102', true));
        $this->ditolak('/sudah Selesai/', fn () => $k->selesaikan($x->id, '2026-12-31', '1102', true));
        $this->assertSame(-$x->fresh()->bersih, $this->saldo() - $sebelum);
        $this->assertSame('Keluar', $this->budi->fresh()->status);
        $this->assertFalse($u->fresh()->aktif);
        $this->assertSame('keluar', $p->fresh()->cara_lunas);
        $this->bukuCocok();
    }

    public function test_anggota_keluar_dihitung_ulang_bila_saldo_berubah(): void
    {
        $k = app(KeluarService::class);
        $lina = $this->anggota('Lina');
        foreach ([$this->budi, $lina] as $a) {
            $this->setor($a, 'pokok', 100_000, '2026-01-05');
        }
        $this->setor($lina, 'hari_raya', 400_000, '2026-01-05');
        $this->angsur($this->pinjam($this->budi, 12_000_000, 12, '2026-02-01'), 10);
        $this->ditolak('/nomor rekening/', fn () => $k->ajukan($lina->id, '2026-12-31', 'Mutasi'));
        $x = $k->ajukan($lina->id, '2026-12-31', 'Mutasi', rekening: self::REK);
        $this->assertSame([0, 500_000, '1234567890', 'Lina'], [$x->shu, $x->bersih, $x->rek_nomor, $x->rek_nama]);
        $this->sebagai('ketua');
        $k->putuskan($x->id, true);
        // Koreksi langsung di database sesudah persetujuan.
        $t = TransaksiSimpanan::where(['anggota_id' => $lina->id, 'nominal' => 400_000])->sole();
        $t->update(['nominal' => 300_000]);
        DB::table('jurnal_baris')->where('jurnal_id', $t->jurnal_id)->update(['debit' => DB::raw('IF(debit > 0, 300000, 0)'), 'kredit' => DB::raw('IF(kredit > 0, 300000, 0)')]);
        $t->jurnal->update(['total' => 300_000]);
        $this->sebagai('bendahara');
        $this->assertFalse($k->selesaikan($x->id, '2026-12-31', '1102'));
        $this->assertSame(['Diajukan', 400_000], array_values($x->fresh()->only('status', 'bersih')));
        $this->sebagai('ketua');
        $k->putuskan($x->id, true);
        $sebelum = $this->saldo();
        $this->assertTrue($k->selesaikan($x->id, '2026-12-31', '1102'));
        $this->assertSame(400_000, $sebelum - $this->saldo());
        $this->bukuCocok();
        // Yang SHU-nya sudah dibayar saat keluar menurut aturan lama tidak mendapat bagian lagi.
        $x->fresh()->update(['shu_menunggu' => false, 'shu' => 240_000]);
        $h = app(ShuService::class)->hitung(2026);
        $this->assertSame(240_000, $h['ringkas']['shu_keluar']);
        $this->assertNotContains($lina->id, array_column($h['rincian'], 'anggota_id'));
    }

    public function test_shu_anggota_keluar_dibayar_setelah_rat(): void
    {
        $k = app(KeluarService::class);
        $s = app(ShuService::class);
        $lina = $this->anggota('Lina');
        $dewi = $this->anggota('Dewi', 'Penabung');
        foreach ([$this->budi, $lina] as $a) {
            $this->setor($a, 'pokok', 100_000, '2026-01-05');
        }
        $this->setor($dewi, 'hari_raya', 50_000, '2026-01-05');
        $this->angsur($this->pinjam($this->budi, 12_000_000, 12, '2026-02-01'), 5);
        $this->angsur($this->pinjam($lina, 12_000_000, 12, '2026-02-01'), 5);
        $keluar = function (Anggota $a, array $rek) use ($k): AnggotaKeluar {
            $this->sebagai('petugas');
            $x = $k->ajukan($a->id, '2026-07-15', 'Mutasi', rekening: $rek);
            $this->sebagai('ketua');
            $k->putuskan($x->id, true);
            $this->sebagai('bendahara');
            $this->assertTrue($k->selesaikan($x->id, '2026-07-15', '1102', true));

            return $x->fresh();
        };
        $x = $keluar($lina, self::REK);
        $d = $keluar($dewi, []);
        $this->assertSame(['SHU 2026 menunggu RAT', null], [$x->statusShu(), $d->statusShu()]);
        $this->assertSame([$x->id], AnggotaKeluar::shuBelumDibayar()->pluck('id')->all());
        $k->ubahRekening($x->id, ['bank' => 'BNI', 'nomor' => '99887766']);
        $this->bukuCocok();

        $s->simpanDraf(2026);
        $r = ShuTahunan::find(2026)->rincian->keyBy('anggota_id');
        $this->assertEqualsCanonicalizing([$this->budi->id, $lina->id], $r->keys()->all());
        // Modal Lina memakai simpanan sebelum dikembalikan; jasanya 5 angsuran ditambah 2 kali jasa pelunasan.
        $this->assertSame([100_000, 840_000], [$r[$lina->id]->modal, $r[$lina->id]->jasa]);
        $this->assertSame([100_000, 600_000], [$r[$this->budi->id]->modal, $r[$this->budi->id]->jasa]);
        // 1.440.000 x 80%: separuh menurut modal (sama besar), separuh menurut jasa (7 banding 5).
        $this->assertSame([624_000, 528_000], [$r[$lina->id]->nominal, $r[$this->budi->id]->nominal]);
        $this->travelTo('2027-02-10 09:00:00');
        $this->sebagai('super_admin');
        $s->sahkan(2026, '2027-02-10', 'RAT');
        $this->assertSame('SHU 2026 Rp624.000 siap dibayar', $x->statusShu());
        $this->sebagai('bendahara');
        $this->ditolak('/Keluar/', fn () => $s->bayar(2026, [$r[$lina->id]->id], 'tabungan', '2027-02-10', $this->jenis('hari_raya')));
        $sebelum = $this->saldo();
        $s->bayar(2026, [$r[$lina->id]->id], 'transfer', '2027-02-10');
        $this->assertSame(624_000, $sebelum - $this->saldo());
        $this->assertSame(0, AnggotaKeluar::shuBelumDibayar()->count());
        $this->ditolak('/tidak bisa diubah/', fn () => $k->ubahRekening($x->id, self::REK));
        // Tahun berikutnya ia tidak ikut lagi.
        $this->p->angsur([$this->budi->pinjaman()->sole()->id => 6], '2027-02-10', '1102');
        $this->assertSame([$this->budi->id], array_column($s->hitung(2027)['rincian'], 'anggota_id'));
        $this->bukuCocok();
    }

    public function test_penyelesaian_keluar_di_tahun_berikutnya(): void
    {
        $k = app(KeluarService::class);
        $s = app(ShuService::class);
        $lina = $this->anggota('Lina');
        foreach ([$this->budi, $lina] as $a) {
            $this->setor($a, 'pokok', 100_000, '2026-01-05');
        }
        $this->angsur($this->pinjam($this->budi, 12_000_000, 12, '2026-02-01'), 10);
        $x = $k->ajukan($lina->id, '2026-12-20', 'Mutasi', rekening: self::REK);
        $this->sebagai('ketua');
        $k->putuskan($x->id, true);
        $this->travelTo('2027-01-05 09:00:00');
        $this->sebagai('bendahara');
        $k->selesaikan($x->id, '2027-01-05', '1102');
        $r = collect($s->hitung(2026)['rincian'])->keyBy('anggota_id');
        $this->assertSame([100_000, 240_000], [$r[$lina->id]['modal'], $r[$lina->id]['nominal']]);
        $this->bukuCocok();
    }

    public function test_aturan_mengikuti_pengaturan(): void
    {
        app(Aturan::class)->simpan('aturan', ['pinjaman_maks' => 5_000_000]);
        $this->ditolak('/5\.000\.000/', fn () => $this->p->ajukan($this->budi->id, 5_000_001, 10, null, null, ''));
    }

    public function test_gagal_di_tengah_tidak_meninggalkan_data(): void
    {
        $n = [Jurnal::count(), DB::table('nomor_dokumen')->sum('terakhir')];
        try {
            app(Buku::class)->transaksi(function () {
                app(Buku::class)->jurnal('2026-12-31', 'uji', 'Uji', [['1102', 100, 0], ['3201', 0, 100]]);
                throw new Ditolak('putus');
            });
        } catch (Ditolak) {
        }
        $this->assertSame($n, [Jurnal::count(), DB::table('nomor_dokumen')->sum('terakhir')]);
        $this->ditolak('/seimbang/', fn () => app(Buku::class)->jurnal('2026-12-31', 'uji', 'Uji', [['1102', 100, 0], ['3201', 0, 99]]));
    }
}
