@extends('layout')
@section('isi')
@php($u = auth()->user())
<x-judul h="Talangan anggota"/>
<x-tab :kini="$tab" :isi="[
    'baru' => ['Pengajuan baru', 'Isi formulir talangan untuk anggota', 'tambah'],
    'daftar' => ['Daftar dan tindakan'.($terbuka ? ' ('.$terbuka.')' : ''), 'Persetujuan, pencairan, dan pelunasan talangan', 'cek'],
    'pembayaran' => ['Riwayat pembayaran ('.$banyak.')', 'Pembayaran talangan yang sudah dicatat', 'jam'],
]"/>
@if ($tab === 'baru')
<div class="kisi k2">
    @if ($formulir)<x-borang :isi="$formulir"/>@else<p class="kabar">Peran akun Anda tidak punya izin mengajukan talangan.</p>@endif
    <div class="kotak self-start"><h2>Ketentuan talangan</h2><x-rinci :baris="[['Batas maksimal', rp($aturan['talangan_maks'])], ['Jatuh tempo', $aturan['talangan_hari'].' hari sejak cair'], ['Jasa dasar', $aturan['jasa_talangan'].'% per 30 hari'], ['Jasa untuk nominal maksimal', rp($aturan['talangan_maks'] * $aturan['jasa_talangan'] / 100), 1]]"/><p class="kecil">Lewat jatuh tempo, jasa bertambah satu kali untuk setiap 30 hari keterlambatan yang dimulai.</p></div>
</div>
@elseif ($tab === 'daftar')
<div class="kotak">
    <form class="saring" method="get"><input type="hidden" name="tab" value="daftar"><label class="lebar">Cari<input type="search" name="cari" value="{{ request('cari') }}" placeholder="Cari nomor talangan, nama anggota, atau keperluan"></label><label>Status<select name="status" data-kirim><option value="">Semua status</option>@foreach (['Diajukan', 'Disetujui', 'Berjalan', 'Lunas', 'Ditolak', 'Dibatalkan'] as $s)<option @selected(request('status') === $s)>{{ $s }}</option>@endforeach</select></label></form>
    @if ($daftar->isEmpty())<p class="kosong">Belum ada data talangan yang cocok.</p>@endif
    <div class="pustaka">
    @foreach ($daftar as $t)
        <article><header><div class="aksi"><b>{{ $t->nomor }}</b><x-cap :s="$t->status"/>@if ($t->status === 'Berjalan' && $t->jatuh_tempo < hari_ini())<x-cap s="Lewat jatuh tempo" warna="merah"/>@endif</div>
            <div class="sel">
                @if ($t->status === 'Diajukan' && $putus)
                    @if (! $t->tanggal_periksa)<button type="button" class="btn garis mini" data-jendela="/pinjaman/talangan/{{ $t->id }}/verifikasi">Verifikasi</button>@endif
                    @if ($t->dibuat_oleh === $u->id && ! $u->superAdmin())<x-cap s="Input sendiri"/>@else<button type="button" class="btn mini" data-jendela="/pinjaman/talangan/{{ $t->id }}/putuskan">Setujui atau tolak</button>@endif
                @endif
                @if ($t->status === 'Disetujui' && ($u->boleh('pinjaman.ubah') || $putus))<button type="button" class="btn mini" data-jendela="/pinjaman/talangan/{{ $t->id }}/cairkan">Cairkan dana</button>@endif
                @if ($t->status === 'Berjalan' && ($u->boleh('pinjaman.ubah') || $u->boleh('pinjaman.tambah')))<button type="button" class="btn mini" data-jendela="/pinjaman/talangan/{{ $t->id }}/bayar">Catat pembayaran atau lunasi</button>@endif
                @if ($u->boleh('pinjaman.batalkan') && (in_array($t->status, ['Diajukan', 'Disetujui']) || ($t->status === 'Berjalan' && ! $t->pokok_dibayar && ! $t->jasa_dibayar)))<button type="button" class="btn garis mini" data-jendela="/pinjaman/talangan/{{ $t->id }}/batal">Batalkan</button>@endif
                <x-jurnal :id="$t->jurnal_cair_id"/><x-koreksi jenis="talangan" :id="$t->id" :ubah="in_array($t->status, ['Diajukan', 'Disetujui', 'Berjalan'])"/>
            </div></header>
            <div><b>{{ $t->anggota->nama }}</b> ({{ $t->anggota->nomor }})<small class="block">{{ $t->keperluan }}, {{ mb_strtolower(App\Models\Talangan::METODE[$t->metode]) }}{{ $t->rencana_potongan ? ' '.rp($t->rencana_potongan).' per bayar' : '' }}</small>
            <small class="block">{{ collect(['Diajukan' => $t->tanggal_ajukan, 'diverifikasi' => $t->tanggal_periksa, 'disetujui' => $t->status === 'Ditolak' ? null : $t->tanggal_setuju, 'cair' => $t->tanggal_cair, 'jatuh tempo' => $t->jatuh_tempo, 'lunas' => $t->tanggal_lunas])->filter()->map(fn ($v, $k) => $k.' '.tgl($v))->join(', ') }}{{ $t->alasan_tolak ? '. Alasan: '.$t->alasan_tolak : '' }}</small></div>
            <div class="angka3"><div><span>Pokok awal</span><b class="angka">{{ rp($t->nominal) }}</b></div><div><span>Sudah dibayar</span><b class="angka">{{ rp($t->pokok_dibayar) }}</b></div><div><span>Sisa pokok</span><b class="angka">{{ rp(in_array($t->status, ['Ditolak', 'Dibatalkan']) ? 0 : $t->nominal - $t->pokok_dibayar) }}</b></div></div></article>
    @endforeach
    </div>{{ $daftar->links() }}
</div>
@else
<div class="kotak">
    <x-tabel :kolom="['Tanggal', 'No. talangan', 'Anggota', 'Jenis', '>Pokok', '>Jasa', '>Total', '>Sisa pokok', '>Aksi']" :isi="$pembayaran" kosong="Belum ada riwayat pembayaran talangan.">
    @foreach ($pembayaran as $b)<tr><td>{{ tgl($b->tanggal) }}</td><td><b>{{ $b->talangan->nomor }}</b><small>{{ $b->keterangan }}</small></td><td>{{ $b->anggota->nama }}</td><td><x-cap :s="$b->membalik_id ? 'Pembatalan' : ($b->pembalik_exists ? 'Dibatalkan' : ($b->sisa_sesudah ? 'Sebagian' : 'Pelunasan'))" :warna="$b->membalik_id || $b->pembalik_exists ? 'merah' : 'ok'"/></td><td class="kanan angka">{{ rp($b->pokok) }}</td><td class="kanan angka">{{ rp($b->jasa) }}</td><td class="kanan angka"><b>{{ rp($b->pokok + $b->jasa) }}</b></td><td class="kanan angka">{{ rp($b->sisa_sesudah) }}</td>
        <td><div class="sel"><x-jurnal :id="$b->jurnal_id"/>@if (! $b->membalik_id && $b->akun_kode)@if (! $b->pembalik_exists && $u->boleh('pinjaman.batalkan'))<button type="button" class="btn garis mini" data-jendela="/pinjaman/talangan/bayar/{{ $b->id }}/batal">Batalkan</button>@endif<x-koreksi jenis="bayar-talangan" :id="$b->id" :ubah="! $b->pembalik_exists"/>@endif</div></td></tr>@endforeach
    </x-tabel>{{ $pembayaran->links() }}
</div>
@endif
@endsection
