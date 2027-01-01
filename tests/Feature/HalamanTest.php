<?php

namespace Tests\Feature;

use App\Models\Anggota;
use App\Models\AnggotaKeluar;
use App\Models\Jurnal;
use App\Models\Pencairan;
use App\Models\Pinjaman;
use App\Models\Talangan;
use App\Models\Topup;
use App\Models\TransaksiKas;
use App\Models\TransaksiSimpanan;
use App\Models\User;
use App\Services\LaporanService;
use App\Services\ShuService;
use Database\Seeders\ContohSeeder;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Menjelajah aplikasi lewat HTTP seperti pengguna: semua menu, semua tombol, untuk keenam peran. */
class HalamanTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        putenv('CONTOH_PASSWORD=sandi-contoh-uji');
        $_ENV['CONTOH_PASSWORD'] = $_SERVER['CONTOH_PASSWORD'] = 'sandi-contoh-uji';
        $this->seed(ContohSeeder::class);
        app('auth')->forgetGuards();
    }

    private function orang(string $peran): User
    {
        return User::where('peran_id', $peran)->firstOrFail();
    }

    private function menu(): array
    {
        return array_merge(...array_map(fn ($m) => array_keys($m[2]), array_values(config('menu'))));
    }

    /** Mengikuti setiap tautan dan jendela yang terlihat. Yang ditampilkan harus bisa dibuka, dan tidak ada yang rusak. */
    private function jelajah(string $peran): int
    {
        $antre = ['/', '/sandi'];
        $sudah = [];
        while ($antre) {
            $u = array_shift($antre);
            $pola = preg_replace('/\d+/', '#', $u);
            if (isset($sudah[$pola]) && $sudah[$pola] >= 3 || isset($sudah["=$u"])) {
                continue;
            }
            $sudah[$pola] = ($sudah[$pola] ?? 0) + 1;
            $sudah["=$u"] = 1;
            $r = $this->get($u);
            $this->assertSame(200, $r->getStatusCode(), "$peran membuka $u: ".($r->exception ?? null)?->getMessage());
            if (! str_contains((string) $r->headers->get('Content-Type'), 'html')) {
                continue;
            }
            preg_match_all('/(?:href|data-jendela|src|hitung\W+)="?([^"\s>]+)"/', $r->getContent(), $m);
            preg_match_all('#formulir\(\'([^\']+)\'#', html_entity_decode($r->getContent()), $h);
            foreach (array_map(html_entity_decode(...), $m[1]) as $t) {
                $t = str_starts_with($t, 'http://localhost') ? (substr($t, 16) ?: '/') : $t;
                if (str_starts_with($t, '/') && ! preg_match('#^/(build|fonts|logo|favicon|keluar-akun|pengaturan/cadangan/)#', $t)) {
                    $antre[] = strtok($t, '#');
                }
            }
        }

        return count(array_filter(array_keys($sudah), fn ($k) => $k[0] === '='));
    }

    public function test_super_admin_membuka_semua_halaman_dan_jendela(): void
    {
        $this->bukuCocok();
        $this->get('/')->assertRedirect('/masuk');
        $this->actingAs($this->orang('super_admin'));
        app(ShuService::class)->simpanDraf(2026);
        $this->assertGreaterThan(150, $this->jelajah('super_admin'));
        foreach ($this->menu() as $m) {
            $this->get("/$m")->assertOk()->assertHeader('X-Content-Type-Options', 'nosniff');
        }
        $this->bukuCocok();
    }

    public function test_setiap_peran_hanya_membuka_menu_yang_diizinkan(): void
    {
        foreach (['bendahara', 'petugas', 'ketua', 'pengawas', 'anggota'] as $peran) {
            $u = $this->orang($peran);
            $this->actingAs($u);
            $this->jelajah($peran);
            foreach (config('menu') as [, , $isi]) {
                foreach ($isi as $alamat => $m) {
                    $ok = $u->boleh("{$m[1]}.lihat") && ! ($m[2] ?? false);
                    $this->assertSame($ok ? 200 : 403, $this->get("/$alamat")->status(), "$peran membuka $alamat");
                }
            }
        }
    }

    public function test_semua_laporan_layar_cetak_pdf_dan_excel(): void
    {
        $this->actingAs($this->orang('super_admin'));
        app(ShuService::class)->simpanDraf(2026);
        $q = 'mode=tahun&tahun=2026&anggota_id='.Anggota::where('nama', 'Tri Wahyuningsih')->value('id');
        foreach (array_keys(LaporanService::daftar()) as $j) {
            $this->get("/cetak/$j/lembar?$q")->assertOk()->assertSee('KOPERASI USAHA BERSAMA');
            $this->assertStringStartsWith('%PDF', $this->get("/cetak/$j/pdf?$q&kertas=F4")->assertOk()->getContent(), $j);
            $this->get("/laporan/$j/xlsx?$q")->assertOk()->assertDownload();
        }
        $k = app(LaporanService::class)->kesehatan('2026-12-31');
        $this->assertSame([$k['aset'], $k['buku']], [$k['pasiva'], $k['kartu']]);
        // Kas akhir di laporan arus kas sama dengan kas di laporan posisi keuangan.
        $akun = app(LaporanService::class)->angkaPosisi('2026-12-31')['akun'];
        $arus = collect(app(LaporanService::class)->buat('arus-kas', ['mode' => 'tahun', 'tahun' => 2026])['baris']);
        $this->assertContains($akun['1101']->saldo + $akun['1102']->saldo, $arus->last());
    }

    /** Jumlah di setiap rekapan dan daftar rincian harus sama dengan saldo buku besarnya, di akhir tahun maupun di tengah tahun. */
    public function test_rekapan_sama_dengan_buku_besar(): void
    {
        $l = app(LaporanService::class);
        foreach (['2026-12-31', '2026-07-17', '2026-03-31'] as $sampai) {
            $f = ['mode' => 'tanggal', 'dari' => '2026-02-10', 'sampai' => $sampai];
            $akhir = fn (string $j, int $i, string $gaya = 'total') => collect($l->buat($j, $f)['baris'])->last(fn ($b) => ($b['_'] ?? '') === $gaya)[$i];
            $a = $l->angkaPosisi($sampai)['akun'];
            $simpanan = (int) $a->whereIn('kode', \App\Models\JenisSimpanan::pluck('akun_kode'))->sum('saldo');
            $this->assertGreaterThan(0, $simpanan);
            $this->assertSame([$simpanan, $simpanan], [$akhir('rekap-simpanan', 6), $akhir('simpanan-per-jenis', 5)]);
            $this->assertSame($simpanan, collect($akhir('simpanan-per-unit', 0) === 'TOTAL' ? $l->buat('simpanan-per-unit', $f)['baris'] : [])->last()[7]);
            $this->assertSame([$a['1201']->saldo, $a['1203']->saldo], [$akhir('daftar-pinjaman', 6), $akhir('daftar-talangan', 7)]);
            $this->assertSame((int) $a->where('pos', 'kas')->sum('saldo'), $akhir('rekap-kas', 5));
            $this->assertSame((int) $a->where('kelompok', 'kewajiban')->sum('saldo'), $akhir('daftar-utang', 5));
            $this->assertSame((int) $a->where('pos', 'aset_tetap')->sum('saldo'), $akhir('daftar-aset-tetap', 4));
        }
        // Setoran dua belas bulan sama dengan kolom setoran di rekap satu tahun.
        $f = ['mode' => 'tahun', 'tahun' => 2026];
        $this->assertSame(collect($l->buat('rekap-simpanan', $f)['baris'])->last()[4], collect($l->buat('setoran-bulanan', $f)['baris'])->last()[13]);
        $r = app(\App\Services\RincianLaporan::class)->ringkasan($l);
        $kas = fn (string $t) => (int) $l->saldoAkun(null, $t)->where('pos', 'kas')->sum('saldo');
        $awal = \Illuminate\Support\Carbon::parse(hari_ini())->startOfMonth()->subMonths(11)->subDay()->toDateString();
        $this->assertSame($kas(hari_ini()) - $kas($awal), array_sum($r['grafik']['seri'][0][1]) - array_sum($r['grafik']['seri'][1][1]));
    }

    public function test_anggaran_diisi_lewat_halaman(): void
    {
        $this->actingAs($this->orang('pengawas'))->get('/laporan/anggaran?tahun=2026')->assertOk()->assertDontSee('Simpan anggaran');
        $this->postJson('/laporan/anggaran', ['tahun' => 2026, 'nominal' => ['4101' => '1']])->assertForbidden();
        $this->actingAs($this->orang('bendahara'))->postJson('/laporan/anggaran', ['tahun' => 2026, 'nominal' => ['4101' => '9.000.000', '5110' => '1.000.000', '5101' => '', '1101' => '5.000']])->assertOk();
        $this->assertSame([4101 => 9_000_000, 5110 => 1_000_000], \App\Models\Anggaran::where('tahun', 2026)->orderBy('akun_kode')->pluck('nominal', 'akun_kode')->map(fn ($n) => (int) $n)->all());
        $b = collect(app(LaporanService::class)->buat('realisasi-anggaran', ['mode' => 'tahun', 'tahun' => 2026])['baris'])->last();
        $this->assertSame(8_000_000, $b[1]);
    }

    /** Membuka jendela yang memuat pratinjau jurnal tidak boleh membukukan apa pun. */
    public function test_pratinjau_tidak_pernah_menyimpan(): void
    {
        $uji = ['X-Pratinjau' => '1'];
        $c = Pencairan::where('status', 'Diajukan')->firstOrFail();
        $s = TransaksiSimpanan::where(['sumber' => 'setoran', 'arah' => 'masuk'])->latest('id')->firstOrFail();
        $keadaan = fn () => [Jurnal::count(), TransaksiSimpanan::count(), $c->fresh()->status];
        $awal = $keadaan();
        $this->actingAs($this->orang('ketua'))->postJson("/simpanan/pencairan/{$c->id}/putuskan", ['putusan' => 'setuju'], $uji)->assertOk()->assertJsonStructure(['jurnal' => [[0, 1, 2, 3]], 'saldo']);
        $this->actingAs($this->orang('super_admin'))->postJson("/simpanan/setoran/{$s->id}/batal", ['alasan' => 'Salah ketik'], $uji)->assertOk()->assertJsonStructure(['jurnal' => [[0, 1, 2, 3]]]);
        $this->assertSame($awal, $keadaan());
    }

    public function test_catatan_laporan_bisa_dibuka_lagi_setelah_disimpan(): void
    {
        $this->actingAs($this->orang('bendahara'))->postJson('/laporan/catatan?mode=tahun&tahun=2026', ['judul_catatan' => 'Catatan 2026', 'isi' => 'Isi contoh'])->assertOk();
        $this->get('/laporan/catatan?mode=tahun&tahun=2026')->assertOk()->assertSee('Isi contoh')->assertSee('Terakhir diperbarui oleh');
    }

    public function test_keputusan_lewat_halaman(): void
    {
        $p = Pinjaman::where('status', 'Diajukan')->sole();
        $this->actingAs($this->orang('bendahara'))->postJson("/pinjaman/{$p->id}/putuskan", ['putusan' => 'setuju'])->assertForbidden();
        $this->actingAs($this->orang('ketua'))->postJson("/pinjaman/{$p->id}/putuskan", ['putusan' => 'tolak'])->assertStatus(422);
        $this->postJson("/pinjaman/{$p->id}/putuskan", ['putusan' => 'setuju'])->assertOk();
        $this->postJson("/pinjaman/{$p->id}/putuskan", ['putusan' => 'setuju'])->assertStatus(422);
        // Pratinjau memperlihatkan jurnal tanpa membukukannya.
        $t = Topup::where('status', 'Diajukan')->sole();
        $n = Jurnal::count();
        $j = $this->postJson("/pinjaman/topup/{$t->id}/putuskan", ['putusan' => 'setuju', 'tanggal' => '2026-12-31', 'tanggal_cair' => '2026-12-31', 'akun' => '1102'], ['X-Pratinjau' => '1'])->assertOk()->json('jurnal');
        $this->assertSame(array_sum(array_column($j, 2)), array_sum(array_column($j, 3)));
        $this->assertSame([$n, 'Diajukan'], [Jurnal::count(), $t->fresh()->status]);
        $this->postJson("/pinjaman/topup/{$t->id}/putuskan", ['putusan' => 'setuju', 'tanggal' => '2026-12-31', 'tanggal_cair' => '2026-12-31', 'akun' => '1102'])->assertOk();
        $this->assertSame('Selesai', $t->fresh()->status);
        $this->postJson('/kas/'.TransaksiKas::where('status', 'Diajukan')->value('id').'/putuskan', ['putusan' => 'tolak', 'alasan_tolak' => 'Belum perlu'])->assertOk();
        $k = AnggotaKeluar::where('status', 'Diajukan')->sole();
        $this->postJson("/keanggotaan/keluar/{$k->id}/putuskan", ['putusan' => 'setuju'])->assertOk();
        $this->actingAs($this->orang('pengawas'))->postJson("/keanggotaan/keluar/{$k->id}/batal", ['alasan' => 'Coba-coba'])->assertForbidden();
        $this->actingAs($this->orang('bendahara'))->postJson("/keanggotaan/keluar/{$k->id}/selesaikan", ['tanggal' => '2026-12-31', 'akun' => '1102'])->assertOk();
        // Penabung tidak mendapat SHU, jadi tidak punya rekening yang perlu dicatat.
        $this->postJson("/keanggotaan/keluar/{$k->id}/rekening", ['rek_bank' => 'BRI', 'rek_nomor' => '555666777'])->assertStatus(422);
        $w = AnggotaKeluar::shuBelumDibayar()->sole();
        $this->get("/keanggotaan/keluar/{$w->id}/rekening")->assertOk()->assertSee('0000111122223333');
        $this->postJson("/keanggotaan/keluar/{$w->id}/rekening", ['rek_bank' => 'BRI', 'rek_nomor' => 'abc'])->assertStatus(422);
        $this->postJson("/keanggotaan/keluar/{$w->id}/rekening", ['rek_bank' => 'BRI', 'rek_nomor' => '555-666-777'])->assertOk();
        $this->get('/keanggotaan/keluar?status=shu')->assertOk()->assertSee($w->nomor)->assertSee('SHU 2026 menunggu RAT');
        $this->get("/keanggotaan/keluar/{$w->id}/rincian")->assertOk()->assertSee('555666777')->assertSee('Dibayar setelah RAT');
        $this->postJson("/pinjaman/{$p->id}/cairkan", ['tanggal' => '2026-12-31', 'akun' => '1102'])->assertOk();
        $this->assertSame(['Keluar', 'Berjalan'], [$k->anggota->fresh()->status, $p->fresh()->status]);
        $this->bukuCocok();
    }

    public function test_shu_lewat_halaman_sampai_dibayar(): void
    {
        $k = AnggotaKeluar::where('status', 'Diajukan')->sole();
        $this->actingAs($this->orang('super_admin'))->postJson("/keanggotaan/keluar/{$k->id}/batal", ['alasan' => 'Tidak jadi'])->assertOk();
        $this->actingAs($this->orang('bendahara'))->postJson('/shu/perhitungan', ['tahun' => 2026])->assertOk();
        // Pengajuan tahun itu harus tuntas sebelum tahunnya dikunci.
        $this->actingAs($this->orang('super_admin'))->postJson('/shu/pengesahan/2026/sahkan', ['tanggal' => '2026-12-31'])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'menunggu keputusan'));
        foreach (['kas' => TransaksiKas::class, 'simpanan/pencairan' => \App\Models\Pencairan::class] as $u => $model) {
            $this->postJson("/$u/".$model::where('status', 'Diajukan')->sole()->id.'/putuskan', ['putusan' => 'tolak', 'alasan_tolak' => 'Tahun depan saja'])->assertOk();
        }
        $this->actingAs($this->orang('bendahara'))->postJson('/shu/perhitungan', ['tahun' => 2026])->assertOk();
        $this->postJson('/shu/pengesahan/2026/periksa')->assertForbidden();
        $this->actingAs($this->orang('pengawas'))->postJson('/shu/pengesahan/2026/periksa', ['catatan' => 'Cocok'])->assertOk();
        $this->actingAs($this->orang('ketua'))->postJson('/shu/pengesahan/2026/sahkan', ['tanggal' => '2026-12-31', 'catatan' => 'RAT'])->assertJsonPath('message', null)->assertOk();
        $id = \App\Models\ShuRincian::where('tahun', 2026)->where('nominal', '>', 0)->pluck('id')->all();
        $this->actingAs($this->orang('bendahara'))->postJson('/shu/pembayaran/2026', ['pilih' => $id, 'metode' => 'transfer', 'tanggal' => '2026-12-31'])->assertJsonPath('message', null)->assertOk();
        $this->get('/shu/pembayaran?tahun=2026')->assertOk()->assertSee('0000111122223333');
        $this->assertSame('Dibayar', \App\Models\ShuTahunan::find(2026)->status);
        $this->bukuCocok();
    }

    public function test_anggota_hanya_melihat_datanya_sendiri(): void
    {
        $retno = $this->orang('anggota');
        $lain = Pinjaman::where('anggota_id', '<>', $retno->anggota_id)->whereNotNull('tanggal_cair')->first();
        $this->actingAs($retno);
        foreach (['/', '/keanggotaan/data', '/pinjaman/pengajuan', "/cetak/kartu-anggota/lembar?anggota_id={$retno->anggota_id}", "/cetak/kartu-anggota/lembar?anggota_id={$lain->anggota_id}"] as $u) {
            $r = $this->get($u);
            $r->status() === 403 || $r->assertOk()->assertSee('Retno')->assertDontSee($lain->anggota->nama);
        }
        foreach (["/keanggotaan/data/{$lain->anggota_id}", "/pinjaman/{$lain->id}/jadwal", '/cetak/rekap/pdf', '/laporan/rekap/xlsx', '/laporan/posisi-keuangan', '/pinjaman/angsuran', '/jurnal/'.\App\Models\Jurnal::min('id')] as $u) {
            $this->get($u)->assertForbidden();
        }
        $this->get('/pinjaman/'.$retno->anggota->pinjaman()->value('id').'/jadwal')->assertOk();
        $this->postJson('/pinjaman/talangan', ['anggota_id' => $lain->anggota_id, 'nominal' => 100_000, 'keperluan' => 'Coba'])->assertForbidden();
        // Mengirim id anggota lain tetap dicatat atas nama sendiri, dan ditolak karena Retno masih punya pinjaman.
        $this->postJson('/pinjaman/pengajuan', ['anggota_id' => $this->orang('anggota')->id + 999, 'pokok' => '1.000.000', 'tenor' => 10, 'tanggal' => '2026-12-31', 'akun' => '1102', 'keperluan' => 'Sekolah'])->assertStatus(422)->assertJsonPath('message', fn ($m) => str_contains($m, 'Retno'));
    }

    public function test_masuk_daftar_dan_pengguna(): void
    {
        $data = ['login' => 'ketua', 'password' => 'salah'];
        for ($i = 0; $i < 5; $i++) {
            $this->post('/masuk', $data)->assertRedirect();
        }
        $this->post('/masuk', $data)->assertStatus(429);
        $this->travel(2)->minutes();
        $this->post('/masuk', ['password' => 'sandi-contoh-uji'] + $data)->assertRedirect('/');
        $this->assertAuthenticated();
        $this->orang('ketua')->update(['aktif' => false]);
        app('auth')->forgetGuards();
        $this->get('/')->assertRedirect('/masuk');
        $this->assertGuest();

        // Pendaftar baru tidak melihat apa pun sampai diberi peran.
        $this->post('/daftar', ['name' => 'Warga Baru', 'email' => 'Baru@contoh.test', 'password' => 'delapan88', 'password_confirmation' => 'delapan88', 'peran_id' => 'super_admin', 'menunggu' => 0])->assertRedirect('/menunggu');
        $baru = User::where('email', 'baru@contoh.test')->sole();
        $this->assertSame([null, true], [$baru->peran_id, $baru->menunggu]);
        $this->get('/')->assertRedirect('/menunggu');
        $this->get('/keanggotaan/data')->assertRedirect('/menunggu');
        $this->get('/menunggu')->assertOk()->assertSee('Warga Baru');

        $admin = $this->orang('super_admin');
        $this->actingAs($admin)->postJson("/pengaturan/pengguna/{$baru->id}/akses", ['status' => 'aktif'])->assertStatus(422);
        $this->postJson("/pengaturan/pengguna/{$baru->id}/akses", ['status' => 'aktif', 'peran_id' => 'anggota'])->assertStatus(422);
        $this->postJson("/pengaturan/pengguna/{$baru->id}/akses", ['status' => 'aktif', 'peran_id' => 'petugas'])->assertOk();
        $this->actingAs($baru->fresh())->get('/keanggotaan/data')->assertOk();
        $this->actingAs($admin)->postJson("/pengaturan/pengguna/{$admin->id}/akses", ['status' => 'nonaktif', 'peran_id' => 'super_admin'])->assertStatus(422);
        $this->postJson('/pengaturan/pengguna/tambah', ['name' => 'Kasir', 'username' => 'Budi Kasir', 'peran_id' => 'petugas', 'password' => 'cukup-panjang', 'status' => 'aktif'])->assertStatus(422);
        $this->postJson('/pengaturan/peran', ['kode' => 'kasir', 'nama' => 'Kasir', 'cakupan' => 'semua', 'izin' => ['kas_bank.lihat', 'pengaturan_pengguna.lihat', 'pengaturan_pengguna.ubah', 'pengaturan_peran.lihat', 'pengaturan_peran.ubah']])->assertOk();
        $this->postJson('/pengaturan/peran/kasir', ['nama' => 'Kasir', 'izin' => ['ngawur.izin']])->assertStatus(422);
        $this->postJson('/pengaturan/pengguna/tambah', ['name' => 'Kasir', 'username' => 'budi.kasir', 'peran_id' => 'kasir', 'password' => 'cukup-panjang', 'status' => 'aktif'])->assertOk();
        $kasir = User::where('username', 'budi.kasir')->sole();
        // Peran selain Super Admin tidak bisa menaikkan haknya sendiri.
        $this->actingAs($kasir)->postJson('/pengaturan/pengguna/tambah', ['name' => 'Xx', 'username' => 'xxx', 'peran_id' => 'super_admin', 'password' => 'cukup-panjang', 'status' => 'aktif'])->assertStatus(422);
        $this->postJson("/pengaturan/pengguna/{$kasir->id}/akses", ['status' => 'aktif', 'peran_id' => 'super_admin'])->assertStatus(422);
        $this->postJson('/pengaturan/peran/kasir', ['nama' => 'Kasir', 'izin' => ['kas_bank.setujui']])->assertStatus(422);
        $this->get('/pengaturan/cadangan/sql')->assertForbidden();
    }

    public function test_pengaturan_kas_dan_bukti(): void
    {
        Storage::fake('local');
        $this->actingAs($this->orang('super_admin'));
        $this->postJson('/keanggotaan/data/tambah', ['nama' => 'Lilis', 'jenis' => 'Aktif', 'status' => 'Aktif', 'unit_kerja_id' => 1, 'tanggal_masuk' => '2026-12-01'])->assertOk();
        $l = Anggota::where('nama', 'Lilis')->sole();
        $this->assertSame('KOP-2026-0005', $l->nomor);
        $this->postJson("/simpanan/nominal/3/{$l->id}", ['nominal' => '75.000'])->assertOk();
        $this->get('/simpanan/setoran?jenis=3&periode=2026-11')->assertOk()->assertSee('75.000');

        $kas = ['akun' => '1102', 'lawan' => '5102', 'nominal' => '125.000', 'keterangan' => 'Tinta printer', 'tanggal' => '2026-12-31'];
        $this->post('/kas/pengeluaran', $kas + ['bukti' => UploadedFile::fake()->create('jahat.php', 5, 'text/php')], ['Accept' => 'application/json'])->assertStatus(422);
        $this->post('/kas/pengeluaran', $kas + ['bukti' => UploadedFile::fake()->create('nota.pdf', 50, 'application/pdf')], ['Accept' => 'application/json'])->assertOk();
        $this->get('/kas/'.TransaksiKas::max('id').'/bukti')->assertOk();
        $this->postJson('/pengaturan/tutup-buku/2026-01/tutup', ['catatan' => 'Selesai'])->assertOk();
        $this->postJson('/pengaturan/tutup-buku/2026-01/buka', ['alasan' => 'Uji'])->assertOk();

        $aturan = array_map(fn ($v) => (string) $v, array_intersect_key(config('koperasi.aturan'), \App\Http\Controllers\PengaturanController::ATURAN + ['berlaku_mulai' => 1]));
        $this->postJson('/pengaturan/aturan', ['jasa_talangan' => '99'] + $aturan)->assertStatus(422);
        $this->postJson('/pengaturan/aturan', ['jasa_talangan' => '1,5', 'pinjaman_maks' => '60.000.000'] + $aturan)->assertOk();
        $this->assertSame([1.5, 60_000_000], [app(\App\Services\Aturan::class)->get('jasa_talangan'), app(\App\Services\Aturan::class)->get('pinjaman_maks')]);
        $this->postJson('/pengaturan/aturan/jenis/tambah', ['kode' => 'qurban', 'akun_kode' => '2103', 'nama' => 'Tabungan Qurban', 'nominal' => '100.000', 'berlaku_mulai' => '2026-01-01'])->assertJsonPath('message', null)->assertOk();
        $this->postJson('/pengaturan/aturan/jenis/1', ['nama' => 'Simpanan Pokok', 'nominal' => '100.000', 'frekuensi' => 'sekali', 'berlaku_mulai' => '2026-01-01', 'aktif' => 1])->assertStatus(422);
        $this->postJson('/pengaturan/unit-kerja', ['nama' => 'Posko Baru', 'status' => 'aktif', 'urutan' => 9])->assertOk();
        $this->postJson('/pengaturan/unit-kerja/1/hapus', ['ganti' => 2])->assertOk();
        $this->assertSame(0, Anggota::where('unit_kerja_id', 1)->count());
        $this->postJson('/pengaturan/akun/tambah', ['kode' => '5990', 'nama' => 'Beban Uji', 'pos' => 'beban_lain', 'sifat' => 'biasa'])->assertJsonPath('message', null)->assertOk();
        $this->postJson('/pengaturan/akun/tambah', ['kode' => '1990', 'nama' => 'Salah Kelompok', 'pos' => 'beban_lain', 'sifat' => 'biasa'])->assertStatus(422);

        $baris = fn ($t) => ['teks' => $t, 'huruf' => 'Montserrat', 'ukuran' => 12, 'tebal' => 1];
        $kop = ['baris' => [$baris('KOPERASI UJI'), $baris('B'), $baris(''), $baris('D')], 'garis' => 'ganda', 'lebar_logo' => 90, 'posisi_logo' => 'atas'];
        $png = UploadedFile::fake()->createWithContent('ttd.png', file_get_contents(public_path('favicon.png')));
        $this->post('/pengaturan/kop-logo', $kop + ['logo' => UploadedFile::fake()->createWithContent('logo.png', file_get_contents(public_path('logo.png')))], ['Accept' => 'application/json'])->assertOk();
        $this->post('/pengaturan/pengurus', ['nama' => 'Budi', 'jabatan' => 'Sekretaris', 'mulai' => '2026-01-01', 'selesai' => '2029-01-01', 'status' => 'aktif', 'urutan' => 4, 'ttd' => $png], ['Accept' => 'application/json'])->assertOk();
        $kolom = [['judul' => 'Disetujui', 'jabatan' => 'Sekretaris', 'sumber' => 'pengurus', 'rata' => 'tengah'], ['judul' => 'Saksi', 'jabatan' => 'Tamu', 'sumber' => 'manual', 'rata' => 'kanan', 'nama' => 'Pak Saksi']];
        $this->postJson('/pengaturan/tanda-tangan', ['jenis' => 'laporan_keuangan', 'jumlah' => 2, 'tinggi' => 20, 'tempat' => 'Purwokerto', 'gambar' => 1, 'kolom' => $kolom])->assertOk();
        $lembar = $this->get('/cetak/posisi-keuangan/lembar?setuju=1')->assertOk()->assertSee('KOPERASI UJI')->assertSee('Pak Saksi')->assertSee('Budi');
        $this->assertSame(2, substr_count($lembar->getContent(), 'data:image/png'));
        $this->assertStringStartsWith('%PDF', $this->get('/cetak/posisi-keuangan/pdf?setuju=1')->assertOk()->getContent());

        $this->assertStringContainsString('-- Selesai', $this->get('/pengaturan/cadangan/sql')->assertOk()->streamedContent());
        $isi = json_decode($this->get('/pengaturan/cadangan/json')->assertOk()->streamedContent(), true);
        $this->assertSame([23, false], [count($isi['anggota']), isset($isi['users'][0]['password'])]);
        $this->get('/pengaturan/cadangan/xlsx')->assertOk()->assertDownload();
        $this->bukuCocok();
    }

    public function test_reset_dan_data_contoh_dari_dasbor(): void
    {
        $this->actingAs($this->orang('super_admin'));
        $this->postJson('/data/reset', ['ketik' => 'reset'])->assertStatus(422);
        $this->postJson('/data/contoh/hapus')->assertJsonPath('message', null)->assertOk();
        $this->assertSame([0, 0, 0], [Anggota::count(), Jurnal::count(), Talangan::count()]);
        $this->assertGreaterThan(0, User::count());
        $this->postJson('/data/contoh')->assertJsonPath('message', null)->assertOk();
        $this->assertSame(22, Anggota::count());
        $this->bukuCocok();
        $this->postJson('/data/reset', ['ketik' => 'RESET'])->assertOk();
        $this->assertSame([22, 0], [Anggota::count(), Jurnal::count()]);
        $this->bukuCocok();
    }
}
