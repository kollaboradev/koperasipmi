@extends('layout')
@section('isi')
@php($u = auth()->user())
@php($boleh = $s && $s->status === 'Disahkan' && ($u->boleh('shu.tambah') || $u->boleh('shu.ubah') || $u->boleh('shu.setujui')))
<x-judul h="Pembayaran SHU anggota"/>
@if (! $s)
<p class="awas">Belum ada SHU yang disahkan Ketua. Sahkan SHU lebih dulu di menu <a href="/shu/pengesahan">Pengesahan</a>.</p>
@else
<div class="kotak">
    <form class="saring" method="get"><label>Tahun SHU<select name="tahun" data-kirim>@foreach ($siap as $x)<option value="{{ $x->tahun }}" @selected($x->tahun === $s->tahun)>{{ $x->tahun }} ({{ $x->dibayar }}/{{ $x->jumlah }} dibayar)</option>@endforeach</select></label></form>
    <form method="post" action="/shu/pembayaran/{{ $s->tahun }}" x-data="formulir(null, true)" @submit.prevent="simpan($event)" @input="ubah()" @change="ubah()"><div x-data="massal" @input="hitung()" @change="hitung()">@csrf
        @if ($boleh)<div class="isian tiga mb-4"><label for="f-metode"><span>Metode bayar</span><select id="f-metode" name="metode" x-model="metode"><option value="transfer">Transfer bank (1102)</option><option value="tunai">Tunai kas (1101)</option><option value="tabungan">Pindah ke tabungan</option></select></label>
            <div x-show="metode === 'tabungan'" x-cloak><x-isian :f="App\Support\Isian::tabungan('Tujuan tabungan', false)"/></div><x-isian :f="App\Support\Isian::tanggal('tanggal', 'Tanggal pembayaran', null, 'Paling awal '.tgl($s->tanggal_sah).'.')"/></div>
            <label class="centang"><input type="checkbox" @change="semua($event)">Pilih semua belum bayar</label>@endif
        <h2 class="mt-4">Daftar penerima SHU tahun {{ $s->tahun }}</h2>
        <x-tabel :kolom="['Anggota', '>SHU diterima', 'Status', 'Metode dan tanggal', '>Aksi']" :isi="$rincian">
        @foreach ($rincian as $r)<tr><td><label class="flex items-center gap-3">@if ($boleh && ! $r->tanggal_bayar)<input type="checkbox" name="pilih[]" value="{{ $r->id }}" data-nilai="{{ $r->nominal }}">@endif<span><b>{{ $r->anggota->nama }}</b><small class="block">{{ $r->anggota->nomor }}@if ($r->anggota->status === 'Keluar'), keluar {{ tgl($r->anggota->tanggal_keluar) }}@endif</small>@if ($rek = $rekening[$r->anggota_id] ?? null)<small class="block">{{ $rek }}</small>@endif</span></label></td><td class="kanan angka"><b>{{ rp($r->nominal) }}</b></td><td><x-cap :s="$r->tanggal_bayar ? 'Sudah dibayar' : 'Belum dibayar'" :warna="$r->tanggal_bayar ? 'ok' : 'tunggu'"/></td><td>{{ $r->tanggal_bayar ? ucfirst($r->metode).', '.tgl($r->tanggal_bayar) : '-' }}</td><td><div class="sel"><x-jurnal :id="$r->jurnal_id"/></div></td></tr>@endforeach
        </x-tabel>
        @if ($boleh)<div class="mt-8"><x-pratinjau/></div>@include('batang', ['tombol' => 'Bayar yang dipilih'])@endif
    </div></form>
</div>
@endif
@endsection
