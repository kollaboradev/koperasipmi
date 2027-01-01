@extends('layout')
@section('isi')
<x-judul h="Perhitungan SHU tahunan" p="Hanya anggota Aktif yang mendapat SHU, termasuk yang keluar di tahun itu.">
    <form method="get" class="saring m-0"><label>Tahun<input type="number" name="tahun" min="2000" max="{{ date('Y') }}" value="{{ $tahun }}" data-kirim></label></form>
</x-judul>
@if ($shu)<p class="kabar">Status SHU tahun {{ $tahun }} saat ini {{ $shu->status }}. {{ $terkunci ? 'Angka sudah disahkan dan terkunci.' : 'Draf bisa diperbarui sebelum disahkan Ketua.' }}</p>@endif
<div class="kisi k2">
    <div class="kotak"><h2>Pendapatan, beban, dan SHU bersih {{ $tahun }}</h2><x-rinci :baris="[['Pendapatan jasa pinjaman dan talangan (4101, 4103)', rp($h['pendapatan_jasa'])], ['Pendapatan bunga bank (4102)', rp($h['pendapatan_bunga'])], ['Pendapatan lain-lain', rp($h['pendapatan_lain'])], ['Total pendapatan', rp($h['pendapatan']), 1], ['Dikurangi seluruh beban tahun '.$tahun, rp(-$h['beban'])], ...($h['shu_keluar'] ? [['Dikurangi SHU yang dibayar ke anggota keluar', rp(-$h['shu_keluar'])]] : []), ['SHU bersih', rp($h['bersih']), 1]]"/></div>
    <div class="kotak"><h2>Alokasi sesuai pengaturan {{ $tahun }}</h2>
        @if ($galat)<p class="awas">{{ $galat }}</p>@else @php($p = array_map(floatval(...), $h['persen']))
        <x-rinci :baris="[['Jasa pengurus ('.$p['pengurus'].'%)', rp($h['pengurus'])], ['Souvenir ('.$p['souvenir'].'%)', rp($h['souvenir'])], ['Dana cadangan ('.$p['cadangan'].'%)', rp($h['cadangan'])], ['SHU anggota ('.$p['anggota'].'%)', rp($h['anggota']), 1], ['Bagian modal ('.$p['modal'].'%)', rp($h['pool_modal'])], ['Bagian jasa ('.$p['jasa'].'%)', rp($h['pool_jasa'])], ['Total SHU anggota, dibulatkan Rp100', rp($h['dibagikan']), 1], ['Selisih pembulatan (3302)', rp($h['pembulatan'])]]"/>
        @if (! $terkunci && (auth()->user()->boleh('shu.tambah') || auth()->user()->boleh('shu.ubah')))<form method="post" action="/shu/perhitungan" x-data="formulir" @submit.prevent="simpan($event)" class="mt-5">@csrf<input type="hidden" name="tahun" value="{{ $tahun }}">@if ("$tahun-12-31" > hari_ini())<p class="awas mb-3">Tahun buku belum berakhir, jadi draf ini perlu diperbarui lagi sesudah 31 Desember.</p>@endif<div class="galat" role="alert" x-show="galat" x-cloak x-text="galat"></div><button class="btn" :disabled="kirim" x-text="kirim ? 'Menyimpan draf...' : '{{ $shu ? 'Perbarui' : 'Simpan' }} draf SHU {{ $tahun }}'">Simpan draf</button></form>@endif
        @endif</div>
</div>
@unless ($galat)
<div class="kotak jarak"><div class="kepala"><div><h2>Rincian pembagian per anggota Aktif ({{ $rincian->count() }} anggota)</h2><p class="kecil">{{ $penabung }} anggota Penabung tidak diikutkan.</p></div>@if ($shu)@can('laporan.cetak')<a class="btn garis" href="/cetak/daftar-shu?mode=tahun&tahun={{ $tahun }}"><x-ikon n="cetak"/>Cetak</a>@endcan @endif</div>
    <x-tabel :kolom="['No. anggota', 'Nama', '>Modal (31 Des)', '>Jasa dibayar', '>SHU modal', '>SHU jasa', '>SHU bulat (Rp100)']" :isi="$rincian">
    @foreach ($rincian as $r)<tr><td>{{ $r->anggota->nomor }}</td><td><b>{{ $r->anggota->nama }}</b>@if ($r->anggota->status === 'Keluar')<small>Keluar {{ tgl($r->anggota->tanggal_keluar) }}</small>@endif</td><td class="kanan angka">{{ rp($r->modal) }}</td><td class="kanan angka">{{ rp($r->jasa) }}</td><td class="kanan angka">{{ rp($r->shu_modal) }}</td><td class="kanan angka">{{ rp($r->shu_jasa) }}</td><td class="kanan angka"><b>{{ rp($r->nominal) }}</b></td></tr>@endforeach
    <x-slot:kaki><tr><td colspan="2">Total</td><td class="kanan angka">{{ rp($h['total_modal']) }}</td><td class="kanan angka">{{ rp($h['total_jasa']) }}</td><td class="kanan" colspan="2">Selisih pembulatan {{ rp($h['pembulatan']) }}</td><td class="kanan angka">{{ rp($h['dibagikan']) }}</td></tr></x-slot:kaki>
    </x-tabel></div>
@endunless
@endsection
