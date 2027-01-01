@extends('layout')
@section('isi')
@php($u = auth()->user())
<x-judul h="Pencairan tabungan" p="Hanya untuk tabungan. Simpanan pokok dan wajib dikembalikan saat anggota keluar."/>
<x-tab :kini="$tab" :isi="[
    ...($u->boleh('simpanan.tambah') ? ['ajukan' => ['Ajukan pencairan', 'Pilih anggota dan nominal tabungan yang dicairkan', 'tambah']] : []),
    'daftar' => ['Daftar pengajuan ('.($menunggu ? $menunggu.' menunggu' : $banyak).')', 'Status dan persetujuan pencairan tabungan', 'cek'],
]"/>
@if ($tab === 'ajukan')
<div class="kotak">
    <form class="saring" method="get"><label>Jenis tabungan<select name="jenis" data-kirim>@foreach ($jenis as $x)<option value="{{ $x->id }}" @selected($x->id === $j->id)>{{ $x->nama }}</option>@endforeach</select></label></form>
    <form method="post" action="/simpanan/pencairan" x-data="formulir" @submit.prevent="simpan($event)"><div x-data="massal" @input="hitung()" @change="hitung()">@csrf<input type="hidden" name="jenis" value="{{ $j->id }}">
        <div class="isian tiga mb-4"><x-isian :f="App\Support\Isian::tanggal('tanggal', 'Tanggal pencairan')"/><x-isian :f="App\Support\Isian::kas('Sumber dana')"/><x-isian :f="App\Support\Isian::teks('keterangan', 'Catatan', wajib: false, contoh: 'Contoh: Pembagian THR 2026')"/></div>
        <label class="centang"><input type="checkbox" @change="semua($event)">Pilih semua</label>
        <x-tabel :kolom="['No. anggota', 'Nama', '>Saldo saat ini', '>Nominal cair']" :isi="$anggota" kosong="Belum ada anggota yang punya saldo pada jenis tabungan ini.">
        @foreach ($anggota as $a)<tr><td><label class="flex items-center gap-3"><input type="checkbox" name="pilih[]" value="{{ $a->id }}" aria-label="Pilih {{ $a->nama }}"><span class="angka">{{ $a->nomor }}</span></label></td><td><b>{{ $a->nama }}</b></td><td class="kanan angka">{{ rp($saldo[$a->id]) }}</td><td class="kanan"><input class="nominal" name="nominal[{{ $a->id }}]" inputmode="numeric" data-uang value="{{ number_format($saldo[$a->id], 0, ',', '.') }}" aria-label="Nominal {{ $a->nama }}"></td></tr>@endforeach
        </x-tabel>
        <div class="mt-6">@include('batang', ['tombol' => 'Ajukan ke Ketua'])</div>
    </div></form>
</div>
@else
<div class="kotak">
    <x-tabel :kolom="['Tanggal', 'Jenis dan catatan', 'Pengaju', '>Total', 'Status', '>Aksi']" :isi="$daftar" kosong="Belum ada pengajuan pencairan tabungan.">
    @foreach ($daftar as $p)
        <tr><td>{{ tgl($p->tanggal) }}<small>{{ $p->nomor }}</small></td><td><b>{{ $p->jenis->nama }} ({{ $p->item_count }} anggota)</b><small>{{ $p->keterangan }}{{ $p->alasan_tolak ? ' Alasan: '.$p->alasan_tolak : '' }}</small></td><td>{{ $p->pembuat->name }}</td><td class="kanan angka"><b>{{ rp($p->total) }}</b></td><td><x-cap :s="['Diajukan' => 'Menunggu Ketua', 'Selesai' => 'Disetujui dan dibukukan'][$p->status] ?? $p->status" :warna="['Diajukan' => 'tunggu', 'Selesai' => 'ok'][$p->status] ?? 'merah'"/></td>
        <td><div class="sel"><x-jurnal :id="$p->jurnal_id"/>
            @if ($p->status === 'Diajukan' && $u->boleh('simpanan.setujui'))@if ($p->dibuat_oleh === $u->id && ! $u->superAdmin())<x-cap s="Input sendiri"/>@else<button type="button" class="btn mini" data-jendela="/simpanan/pencairan/{{ $p->id }}/putuskan">Setujui atau tolak</button>@endif @endif
            <x-koreksi jenis="pencairan" :id="$p->id" :ubah="in_array($p->status, ['Diajukan', 'Selesai'])"/></div></td></tr>
    @endforeach
    </x-tabel>{{ $daftar->links() }}
</div>
@endif
@endsection
