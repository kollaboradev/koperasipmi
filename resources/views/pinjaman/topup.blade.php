@extends('layout')
@section('isi')
@php($u = auth()->user())
<x-judul h="Top up pinjaman"/>
<x-tab :kini="$tab" :isi="[
    'baru' => ['Pengajuan baru', 'Isi formulir top up untuk pinjaman berjalan', 'tambah'],
    'daftar' => ['Daftar dan persetujuan'.($menunggu ? ' ('.$menunggu.')' : ''), 'Pengajuan yang menunggu diperiksa atau diputuskan', 'cek'],
    'riwayat' => ['Riwayat ('.$selesai.')', 'Top up yang sudah disetujui dan dicairkan', 'jam'],
    'pelunasan' => ['Pelunasan dipercepat', 'Lunasi pinjaman sebelum jatuh tempo', 'kas'],
]"/>
@if ($tab === 'baru')
    @if ($formulir)<x-borang :isi="$formulir"/>@else<p class="kabar">Peran akun Anda tidak punya izin membuat pengajuan top up.</p>@endif
@elseif ($tab === 'pelunasan')
    @if ($pelunasan)<x-borang :isi="$pelunasan"/>@else<p class="kabar">Peran akun Anda tidak punya izin mencatat pelunasan.</p>@endif
@elseif ($tab === 'daftar')
<div class="kotak">
    <form class="saring" method="get"><input type="hidden" name="tab" value="daftar"><label class="lebar">Cari<input type="search" name="cari" value="{{ request('cari') }}" placeholder="Cari nama, no. pengajuan, atau no. pinjaman lama"></label><label>Status<select name="status" data-kirim>@foreach (['' => 'Semua status', 'Draf' => 'Draf', 'Diajukan' => 'Diajukan', 'Diperiksa' => 'Dalam pemeriksaan', 'Ditolak' => 'Ditolak', 'Dibatalkan' => 'Dibatalkan'] as $k => $l)<option value="{{ $k }}" @selected(request('status', '') === $k)>{{ $l }}</option>@endforeach</select></label></form>
    @if ($daftar->isEmpty())<p class="kosong">Belum ada pengajuan top up yang cocok dengan filter.</p>@endif
    <div class="pustaka">
    @foreach ($daftar as $t)
        @php($sendiri = $t->dibuat_oleh === $u->id)
        <article><header><div class="aksi"><b>{{ $t->nomor }}</b><x-cap :s="$t->status === 'Diperiksa' ? 'Dalam pemeriksaan' : $t->status" :warna="in_array($t->status, ['Ditolak', 'Dibatalkan']) ? 'merah' : ($t->status === 'Draf' ? '' : 'tunggu')"/></div>
            <div class="sel">
                @if ($t->status === 'Draf' && $boleh && ($sendiri || $u->superAdmin()))<a class="btn garis mini" href="/pinjaman/topup?tab=baru&draf={{ $t->id }}">Ubah data</a><button type="button" class="btn mini" data-jendela="/pinjaman/topup/{{ $t->id }}/kirim">Ajukan sekarang</button>@endif
                @if (in_array($t->status, ['Diajukan', 'Diperiksa']) && $putus)
                    @if ($sendiri && ! $u->superAdmin())<x-cap s="Input sendiri"/>@else @if ($t->status === 'Diajukan')<button type="button" class="btn garis mini" data-jendela="/pinjaman/topup/{{ $t->id }}/periksa">Tandai diperiksa</button>@endif<button type="button" class="btn mini" data-jendela="/pinjaman/topup/{{ $t->id }}/putuskan">Setujui dan cairkan, atau tolak</button>@endif
                @endif
                @if (in_array($t->status, App\Models\Topup::TERBUKA) && ($sendiri || $u->boleh('pinjaman.batalkan')))<button type="button" class="btn garis mini" data-jendela="/pinjaman/topup/{{ $t->id }}/batal">Batalkan</button>@endif
                <x-koreksi jenis="topup" :id="$t->id" :ubah="in_array($t->status, App\Models\Topup::TERBUKA)"/>
            </div></header>
            <div><b>{{ $t->anggota->nama }}</b> ({{ $t->anggota->nomor }})<small class="block">Pinjaman lama {{ $t->lama->nomor }}, diajukan {{ tgl($t->tanggal_ajukan) }} oleh {{ $t->pembuat->name }}{{ $t->tanggal_periksa ? ', diperiksa '.tgl($t->tanggal_periksa) : '' }}{{ $t->alasan_tolak ? '. Alasan: '.$t->alasan_tolak : '' }}</small></div>
            @if ($t->rincian['telat'] ?? 0)<p class="awas">Saat diajukan ada {{ $t->rincian['telat'] }} angsuran lewat jatuh tempo.</p>@endif
            <div class="angka3"><div><span>Plafon baru</span><b class="angka">{{ rp($t->pokok) }}, {{ $t->tenor }} bln</b></div><div><span>Pelunasan</span><b class="angka">{{ rp($t->pelunasan) }}</b></div><div><span>Dana bersih</span><b class="angka">{{ rp($t->diterima) }}</b></div></div></article>
    @endforeach
    </div>{{ $daftar->links() }}
</div>
@else
<div class="kotak">
    <x-tabel :kolom="['No. pengajuan', 'Anggota', 'Pinjaman lama ke baru', '>Plafon baru', '>Total pelunasan', '>Dana bersih', 'Tgl. setuju', 'Tgl. cair', '>Aksi']" :isi="$daftar" kosong="Belum ada riwayat top up pinjaman.">
    @foreach ($daftar as $t)<tr><td><b>{{ $t->nomor }}</b></td><td>{{ $t->anggota->nama }}<small>{{ $t->anggota->nomor }}</small></td><td>{{ $t->lama->nomor }} ke {{ $t->baru?->nomor }}</td><td class="kanan angka">{{ rp($t->pokok) }}</td><td class="kanan angka">{{ rp($t->pelunasan) }}</td><td class="kanan angka"><b>{{ rp($t->diterima) }}</b></td><td>{{ tgl($t->tanggal_setuju) }}</td><td>{{ tgl($t->tanggal_cair) }}</td><td><div class="sel"><x-jurnal :id="$t->baru?->jurnal_cair_id"/><x-koreksi jenis="topup" :id="$t->id"/></div></td></tr>@endforeach
    </x-tabel>{{ $daftar->links() }}
</div>
@endif
@endsection
