@extends('layout')
@section('isi')
@php($u = auth()->user())
<x-judul h="Daftar akun">
    @can('laporan.cetak')<a class="btn garis" href="/cetak/neraca-saldo?mode=tahun&amp;tahun={{ date('Y') }}"><x-ikon n="cetak"/>Neraca saldo</a>@endcan
    @can('pengaturan_akun.tambah')<button type="button" class="btn" data-jendela="/pengaturan/akun/tambah"><x-ikon n="tambah"/>Tambah akun</button>@endcan
</x-judul>
<x-kpi :isi="[['Total debit', rp($debit)], ['Total kredit', rp($kredit)], ['Status jurnal', $debit === $kredit ? 'Seimbang' : 'Tidak seimbang', $debit === $kredit ? 'Debit sama dengan kredit' : 'Selisih '.rp(abs($debit - $kredit)), $debit !== $kredit]]"/>
<x-tab :kini="$tab" :isi="[
    'akun' => ['Daftar akun ('.$banyak[0].')', 'Kode, kelompok, dan saldo setiap akun', 'label'],
    'jurnal' => ['Riwayat jurnal ('.$banyak[1].')', 'Jurnal yang tercatat beserta rincian akunnya', 'buku'],
]"/>
<div class="kotak">
@if ($tab === 'akun')
    <form class="saring" method="get"><label class="lebar">Cari di daftar ini<input type="search" data-saring="#daftar-akun" placeholder="Kode atau nama akun"></label><label>Kelompok<select name="kelompok" data-kirim><option value="">Semua kelompok</option>@foreach (App\Http\Controllers\AkunController::KELOMPOK as $k => $l)<option value="{{ $k }}" @selected($kelompok === $k)>{{ $l }}</option>@endforeach</select></label></form>
    <x-tabel id="daftar-akun" :kolom="['Kode', 'Nama akun', 'Kelompok', 'Normal', '>Mutasi debit', '>Mutasi kredit', '>Saldo', ...($u->boleh('pengaturan_akun.ubah') ? ['>Aksi'] : [])]" :isi="$akun">
    @foreach ($akun as $a)@php($m = $mutasi[$a->kode] ?? null)@php($n = (int) ($m->debit ?? 0) - (int) ($m->kredit ?? 0))
        <tr><td><b>{{ $a->kode }}</b></td><td><b>{{ $a->nama }}</b>@unless ($a->bawaan)<x-cap s="Kustom"/>@endunless @unless ($a->aktif)<x-cap s="Nonaktif"/>@endunless<small>{{ $a->keterangan }}</small></td><td>{{ App\Http\Controllers\AkunController::KELOMPOK[$a->kelompok] }}<small>{{ config("coa.pos.{$a->pos}.0") }}</small></td><td>{{ ucfirst($a->saldo_normal) }}</td><td class="kanan angka">{{ rp($m->debit ?? 0) }}</td><td class="kanan angka">{{ rp($m->kredit ?? 0) }}</td><td class="kanan angka"><b>{{ rp($a->saldo_normal === 'debit' ? $n : -$n) }}</b></td>
        @can('pengaturan_akun.ubah')<td class="kanan"><button type="button" class="ikon" aria-label="Ubah akun {{ $a->kode }}" title="Ubah" data-jendela="/pengaturan/akun/{{ $a->kode }}/ubah"><x-ikon n="pena"/></button></td>@endcan</tr>
    @endforeach
    </x-tabel>
@else
    <x-tabel :kolom="['Tanggal / nomor', 'Keterangan', 'Rincian akun', '>Debit', '>Kredit']" :isi="$jurnal" kosong="Belum ada jurnal tercatat.">
    @foreach ($jurnal as $j)<tr><td>{{ tgl($j->tanggal) }}<small>{{ $j->nomor }}</small>@if ($j->membalik_id)<x-cap s="Jurnal balik" warna="merah"/>@endif</td><td>{{ $j->keterangan }}<small>Periode {{ tgl($j->tanggal, 'F Y') }}, oleh {{ $j->user->name }}</small></td><td>@foreach ($j->baris as $b)<div>{{ $b->akun_kode }} {{ $b->akun->nama }}</div>@endforeach</td><td class="kanan angka">@foreach ($j->baris as $b)<div>{{ $b->debit ? rp($b->debit) : '-' }}</div>@endforeach</td><td class="kanan angka">@foreach ($j->baris as $b)<div>{{ $b->kredit ? rp($b->kredit) : '-' }}</div>@endforeach</td></tr>@endforeach
    </x-tabel>{{ $jurnal->links() }}
@endif
</div>
@endsection
