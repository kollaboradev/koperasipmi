@extends('layout')
@section('isi')
@php($u = auth()->user())
@php($bayar = $u->boleh('pinjaman.tambah') || $u->boleh('pinjaman.ubah'))
<x-judul h="Angsuran pinjaman"/>
<x-tab :kini="$tab" :isi="[
    'satuan' => ['Satuan ('.$jalan->count().')', 'Bayar angsuran per pinjaman', 'orang'],
    'massal' => ['Potong gaji massal', 'Bayar angsuran banyak anggota sekaligus', 'kas'],
    'riwayat' => ['Riwayat ('.$banyak.')', 'Pembayaran pinjaman yang sudah dicatat', 'jam'],
]"/>
<div class="kotak">
@if ($tab === 'satuan')
    <div class="saring"><label class="lebar">Cari<input type="search" data-saring="#jalan" placeholder="Cari nama atau nomor pinjaman"></label></div>
    <x-tabel id="jalan" :kolom="['Nomor dan anggota', 'Progres', '>Sisa pokok', 'Angsuran berikutnya', '>Aksi']" :isi="$jalan" kosong="Belum ada pinjaman berstatus Berjalan.">
    @foreach ($jalan as $p)
        <tr><td><b>{{ $p->anggota->nama }}</b><small>{{ $p->nomor }}, {{ $p->anggota->nomor }}</small></td><td>{{ $p->angsuran_dibayar }} / {{ $p->tenor }} bln<div class="maju mt-1"><i style="width:{{ $p->angsuran_dibayar / $p->tenor * 100 }}%"></i></div></td><td class="kanan angka">{{ rp($p->sisa_pokok) }}</td>
        <td>@if ($n = $p->berikutnya)<b class="angka">Ke-{{ $n->ke }}: {{ rp($n->pokok + $n->jasa) }}</b><small>Jatuh tempo {{ tgl($n->jatuh_tempo) }}{{ $p->tunggakan_count ? ', '.$p->tunggakan_count.' menunggak' : '' }}</small>@else-@endif</td>
        <td><div class="sel"><button type="button" class="btn garis mini" data-jendela="/pinjaman/{{ $p->id }}/jadwal">Jadwal</button>@if ($bayar && $n)<button type="button" class="btn mini" data-jendela="/pinjaman/{{ $p->id }}/bayar">Bayar ke-{{ $n->ke }}</button>@endif</div></td></tr>
    @endforeach
    </x-tabel>
@elseif ($tab === 'massal')
    <form method="post" action="/pinjaman/angsuran/massal" x-data="formulir(null, true)" @submit.prevent="simpan($event)" @input="ubah()" @change="ubah()"><div x-data="massal" @input="hitung()" @change="hitung()">@csrf
        <div class="isian tiga mb-4"><x-isian :f="App\Support\Isian::tanggal('tanggal', 'Tanggal pembayaran')"/><x-isian :f="App\Support\Isian::kas('Akun penerimaan')"/><x-isian :f="App\Support\Isian::teks('keterangan', 'Keterangan', wajib: false, contoh: 'Potong gaji massal')"/></div>
        <label class="centang"><input type="checkbox" @change="semua($event)">Pilih semua</label>
        <x-tabel :kolom="['Anggota', 'Angsuran', '>Pokok', '>Jasa', '>Total']" :isi="$jalan" kosong="Tidak ada angsuran aktif untuk potong gaji massal.">
        @foreach ($jalan as $p)@if ($n = $p->berikutnya)<tr><td><label class="flex items-center gap-3"><input type="checkbox" name="pilih[]" value="{{ $p->id }}" data-nilai="{{ $n->pokok + $n->jasa }}" aria-label="Pilih {{ $p->anggota->nama }}"><span><b>{{ $p->anggota->nama }}</b><small class="block">{{ $p->nomor }}</small></span></label><input type="hidden" name="ke[{{ $p->id }}]" value="{{ $n->ke }}"></td><td>Ke-{{ $n->ke }} ({{ tgl($n->jatuh_tempo) }})</td><td class="kanan angka">{{ rp($n->pokok) }}</td><td class="kanan angka">{{ rp($n->jasa) }}</td><td class="kanan angka"><b>{{ rp($n->pokok + $n->jasa) }}</b></td></tr>@endif @endforeach
        </x-tabel>
        <div class="mt-8"><x-pratinjau/></div>
        @if ($bayar)@include('batang', ['tombol' => 'Posting potong gaji massal'])@endif
    </div></form>
@else
    <form class="saring" method="get"><input type="hidden" name="tab" value="riwayat"><label>Filter anggota<select name="anggota" data-kirim><option value="">Semua anggota ({{ $banyak }} pembayaran)</option>@foreach ($orang as $o)<option value="{{ $o->id }}" @selected(request('anggota') == $o->id)>{{ $o->nama }} ({{ $o->nomor }})</option>@endforeach</select></label></form>
    <x-tabel :kolom="['Tanggal', 'Nomor dan anggota', 'Jenis', '>Pokok', '>Jasa', '>Total', '>Aksi']" :isi="$riwayat" kosong="Belum ada riwayat pembayaran pinjaman.">
    @foreach ($riwayat as $b)
        <tr><td>{{ tgl($b->tanggal) }}</td><td><b>{{ $b->anggota->nama }}</b><small>{{ $b->pinjaman->nomor }}{{ $b->ke ? ", ke-{$b->ke}" : '' }}{{ $b->keterangan ? ', '.$b->keterangan : '' }}</small></td><td><x-cap :s="$b->membalik_id ? 'Pembatalan' : ($b->pembalik_exists ? 'Dibatalkan' : ucfirst($b->jenis))" :warna="$b->membalik_id || $b->pembalik_exists ? 'merah' : 'ok'"/></td><td class="kanan angka">{{ rp($b->pokok) }}</td><td class="kanan angka">{{ rp($b->jasa) }}</td><td class="kanan angka"><b>{{ rp($b->pokok + $b->jasa) }}</b></td>
        <td><div class="sel"><x-jurnal :id="$b->jurnal_id"/>@if (! $b->membalik_id && in_array($b->jenis, ['angsuran', 'pelunasan']))@if (! $b->pembalik_exists && $u->boleh('pinjaman.batalkan'))<button type="button" class="btn garis mini" data-jendela="/pinjaman/angsuran/{{ $b->id }}/batal">Batalkan</button>@endif<x-koreksi jenis="bayar-pinjaman" :id="$b->id" :ubah="! $b->pembalik_exists"/>@endif</div></td></tr>
    @endforeach
    <x-slot:kaki><tr><td colspan="3">Total ({{ $jumlah->n }} transaksi)</td><td class="kanan angka">{{ rp($jumlah->pokok) }}</td><td class="kanan angka">{{ rp($jumlah->jasa) }}</td><td class="kanan angka">{{ rp($jumlah->pokok + $jumlah->jasa) }}</td><td></td></tr></x-slot:kaki>
    </x-tabel>{{ $riwayat->links() }}
@endif
</div>
@endsection
