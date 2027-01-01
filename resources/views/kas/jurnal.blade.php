@extends('layout')
@section('isi')
@php($u = auth()->user())
<x-judul h="Jurnal umum">
    @if ($tab === 'jurnal')@can('laporan.cetak')<a class="btn garis" href="/cetak/daftar-jurnal?{{ $bulan ? "mode=bulan&bulan=$bulan" : 'mode=tahun&tahun='.date('Y') }}&sumber={{ request('sumber') }}"><x-ikon n="cetak"/>Cetak / PDF</a>@endcan @endif
    @can('kas_bank.tambah')<button type="button" class="btn" data-jendela="/kas/jurnal-umum/tambah"><x-ikon n="tambah"/>Tambah jurnal umum</button>@endcan
</x-judul>
<x-tab :kini="$tab" :isi="[
    'jurnal' => ['Jurnal umum dan daftar jurnal ('.$banyakJurnal.')', 'Semua ayat jurnal menurut periode dan sumber', 'buku'],
    'lacak' => ['Lacak semua transaksi', 'Cari transaksi anggota dari semua modul', 'mata'],
]"/>
@if ($tab === 'jurnal')
<x-kpi :isi="$kpi"/>
<div class="kotak jarak">
    <form class="saring" method="get"><label class="lebar">Cari nomor, keterangan, atau akun<input type="search" name="cari" value="{{ request('cari') }}" placeholder="Contoh: JU-2026, setoran, 1101, nama"></label>
        <label>Sumber transaksi<select name="sumber" data-kirim><option value="">Semua sumber transaksi</option>@foreach (App\Support\Sumber::JURNAL as $k => $l)<option value="{{ $k }}" @selected(request('sumber') === $k)>{{ $l }}</option>@endforeach</select></label>
        <label>Periode<input type="month" name="bulan" value="{{ $bulan ?? substr(hari_ini(), 0, 7) }}" data-kirim @disabled(! $bulan)></label><label class="centang"><input type="checkbox" name="semua" value="1" data-kirim @checked(! $bulan)>Semua periode</label></form>
    <x-tabel :kolom="['Tanggal', 'No. jurnal', 'Sumber', 'Keterangan dan akun', '>Debit', '>Kredit', '>Aksi']" :isi="$daftar" kosong="Belum ada jurnal pada filter yang dipilih.">
    @foreach ($daftar as $j)
        <tr><td>{{ tgl($j->tanggal) }}</td><td><b>{{ $j->nomor }}</b>@if ($j->membalik_id)<x-cap s="Pembalik" warna="merah"/>@endif @if ($j->pembalik_exists)<x-cap s="Dibatalkan atau dikoreksi" warna="tunggu"/>@endif</td><td>{{ App\Support\Sumber::nama($j->sumber) }}</td>
        <td>{{ $j->keterangan }}@foreach ($j->baris as $b)<small class="flex justify-between gap-4"><span>{{ $b->akun_kode }} {{ $b->akun->nama }}</span><span class="angka">{{ $b->debit ? 'D '.rp($b->debit) : 'K '.rp($b->kredit) }}</span></small>@endforeach</td>
        <td class="kanan angka">{{ rp($j->total) }}</td><td class="kanan angka">{{ rp($j->total) }}</td>
        <td><div class="sel"><x-jurnal :id="$j->id"/>@if ($j->sumber === 'umum')@if (! $j->pembalik_exists)@can('kas_bank.ubah')<button type="button" class="btn garis mini" data-jendela="/kas/jurnal-umum/{{ $j->id }}/ubah">Edit</button>@endcan @can('kas_bank.batalkan')<button type="button" class="btn garis mini" data-jendela="/kas/jurnal-umum/{{ $j->id }}/balik">Batalkan</button>@endcan @endif<x-koreksi jenis="jurnal" :id="$j->id" :ubah="! $j->pembalik_exists"/>@endif</div></td></tr>
    @endforeach
    </x-tabel>{{ $daftar->links() }}
    <p class="kecil">Jurnal dari transaksi diubah lewat menu asalnya.</p>
</div>
@else
<div class="kotak">
    <form class="saring" method="get"><input type="hidden" name="tab" value="lacak"><label class="lebar">Cari anggota, nomor transaksi, atau keterangan<input type="search" name="cari" value="{{ request('cari') }}" placeholder="Cari nama anggota, no. pinjaman, keterangan"></label>
        <label>Modul<select name="modul" data-kirim><option value="">Semua modul</option>@foreach (App\Support\Sumber::MODUL as $k => [$l])<option value="{{ $k }}" @selected(request('modul') === $k)>{{ $l }}</option>@endforeach</select></label><label>Bulan, boleh kosong<input type="month" name="bulan" value="{{ request('bulan') }}" data-kirim></label></form>
    <p class="kecil">Menampilkan {{ number_format($jumlah, 0, ',', '.') }} transaksi.</p>
    <x-tabel :kolom="['Tanggal', 'Modul', 'Referensi', 'Pihak atau anggota', 'Keterangan', '>Nominal', 'Status', '>Aksi']" :isi="$baris" kosong="Tidak ada transaksi yang cocok dengan filter.">
    {{-- Tautan hanya muncul untuk halaman yang boleh dibuka peran ini. --}}
    @php($terbuka = collect(App\Support\Menu::untuk(auth()->user()))->flatMap(fn ($m) => $m[2]))
    @foreach ($baris as $b)@php($m = App\Support\Sumber::MODUL[$b->modul])<tr><td>{{ tgl($b->tanggal) }}</td><td>{{ $m[0] }}</td><td><b>{{ $b->referensi }}</b></td><td>{{ $b->pihak }}</td><td>{{ $b->keterangan }}</td><td class="kanan angka"><b>{{ rp((int) $b->nominal) }}</b></td><td><x-cap :s="$b->status"/></td><td><div class="sel"><x-jurnal :id="$b->jurnal_id"/>@if ($terbuka->has(strtok($m[1], '?')))<a class="btn garis mini" href="/{{ $m[1] }}">Buka</a>@endif</div></td></tr>@endforeach
    </x-tabel>
    @if ($jumlah > 300)<p class="kecil">Menampilkan 300 transaksi terbaru dari {{ $jumlah }} hasil. Gunakan pencarian atau filter bulan untuk mempersempit.</p>@endif
</div>
@endif
@endsection
