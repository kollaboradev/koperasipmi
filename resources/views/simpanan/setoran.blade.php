@extends('layout')
@section('isi')
@php($u = auth()->user())
<x-judul h="Setoran simpanan dan tabungan"/>
<x-tab :kini="$tab" :isi="[
    ...($u->boleh('simpanan.tambah') ? ['massal' => ['Setoran massal', 'Catat setoran banyak anggota sekaligus', 'dompet']] : []),
    'riwayat' => ['Riwayat dan pembatalan ('.$jumlah.')', 'Lihat atau batalkan transaksi simpanan', 'jam'],
]"/>
@foreach ($masalah as $m)<p class="awas mb-4">Selisih buku besar dan kartu anggota: {{ $m }}</p>@endforeach
@if ($tab === 'massal')
<div class="kotak">
    <form class="saring" method="get">
        <label>Jenis simpanan atau tabungan<select name="jenis" data-kirim>@foreach ($jenis->where('aktif', true) as $x)<option value="{{ $x->id }}" @selected($x->id === $j->id)>{{ $x->nama }}, {{ $x->frekuensi === 'sekali' ? 'sekali masuk' : 'bulanan' }}, akun {{ $x->akun_kode }}</option>@endforeach</select></label>
        <label>Tanggal setor<input type="date" name="tanggal" value="{{ $tanggal }}" max="{{ hari_ini() }}" data-kirim></label>
        @if ($j->frekuensi === 'bulanan')<label>Untuk bulan<input type="month" name="periode" value="{{ $periode }}" data-kirim></label>@endif
        <label class="lebar">Cari<input type="search" name="cari" value="{{ request('cari') }}" placeholder="Cari nama, nomor, atau unit kerja"></label>
        <label>Status<select name="setor" data-kirim><option value="">Semua status ({{ $semua }})</option><option value="belum" @selected(request('setor') === 'belum')>Belum setor ({{ $semua - $sudah->count() }})</option><option value="sudah" @selected(request('setor') === 'sudah')>Sudah setor ({{ $sudah->count() }})</option></select></label>
        <label>Unit kerja<select name="unit" data-kirim><option value="">Semua unit kerja</option>@foreach ($unit as $id => $n)<option value="{{ $id }}" @selected(request('unit') == $id)>{{ $n }}</option>@endforeach</select></label>
    </form>
    <p class="kabar">Aturan aktif: {{ $j->nama }}, {{ $j->frekuensi === 'sekali' ? 'sekali saat masuk' : 'rutin tiap bulan' }}, bawaan {{ rp($j->nominal) }}, {{ $j->hanya_aktif || $j->kategori === 'ekuitas' ? 'hanya anggota Aktif' : 'Aktif dan Penabung' }}, dikreditkan ke akun {{ $j->akun_kode }}.</p>
    @unless ($terbuka)<p class="galat mt-3">Periode {{ tgl($tanggal, 'F Y') }} sudah tutup buku. Pilih tanggal di bulan yang masih terbuka.</p>@endunless
    <form method="post" action="/simpanan/setoran" x-data="formulir(null, true)" @submit.prevent="simpan($event)" @input="ubah()" @change="ubah()" class="mt-4"><div x-data="massal" @input="hitung()" @change="hitung()">@csrf<input type="hidden" name="jenis" value="{{ $j->id }}"><input type="hidden" name="periode" value="{{ $periode }}"><input type="hidden" name="tanggal" value="{{ $tanggal }}">
        <div class="isian dua mb-4"><x-isian :f="App\Support\Isian::kas('Terima ke akun')"/><x-isian :f="App\Support\Isian::teks('keterangan', 'Keterangan', wajib: false, contoh: 'Setoran '.tgl($periode.'-01', 'F Y'))"/></div>
        <label class="centang"><input type="checkbox" @change="semua($event)">Pilih semua yang belum setor</label>
        <x-tabel :kolom="['No. anggota', 'Nama anggota', 'Jenis', $j->frekuensi === 'sekali' ? 'Status (sekali masuk)' : 'Status '.tgl($periode.'-01', 'M Y'), '>Nominal setor']" :isi="$anggota" kosong="Tidak ada anggota yang cocok dengan pencarian atau filter.">
        @foreach ($anggota as $a)<tr><td><label class="flex items-center gap-3"><input type="checkbox" name="pilih[]" value="{{ $a->id }}" @disabled(isset($sudah[$a->id])) aria-label="Pilih {{ $a->nama }}"><span class="angka">{{ $a->nomor }}</span></label></td><td><b>{{ $a->nama }}</b><small>{{ $a->unit?->nama }}</small></td><td>{{ $a->jenis }}</td><td><x-cap :s="isset($sudah[$a->id]) ? 'Sudah setor' : 'Belum setor'" :warna="isset($sudah[$a->id]) ? 'ok' : 'tunggu'"/></td>
            <td class="kanan">@unless (isset($sudah[$a->id]))<span class="inline-flex gap-2"><input class="nominal" name="nominal[{{ $a->id }}]" inputmode="numeric" data-uang value="{{ number_format($nominal[$a->id] ?? $j->nominal, 0, ',', '.') }}" aria-label="Nominal {{ $a->nama }}">@if ($j->kategori === 'kewajiban')<button type="button" class="btn garis mini" title="Simpan sebagai nominal bulanan anggota ini" data-default="/simpanan/nominal/{{ $j->id }}/{{ $a->id }}">Default</button>@endif</span>@endunless</td></tr>@endforeach
        </x-tabel>
        <div class="mt-8"><x-pratinjau/></div>
        @include('batang', ['tombol' => 'Posting setoran massal'])
    </div></form>
</div>
@else
<div class="kotak">
    <form class="saring" method="get"><input type="hidden" name="tab" value="riwayat">
        <label class="lebar">Cari<input type="search" name="cari" value="{{ request('cari') }}" placeholder="Cari nama, no. anggota, atau keterangan"></label>
        <label>Jenis<select name="jenis" data-kirim><option value="">Semua jenis simpanan</option>@foreach ($jenis as $x)<option value="{{ $x->id }}" @selected(request('jenis') == $x->id)>{{ $x->nama }}</option>@endforeach</select></label>
        <label>Bulan<input type="month" name="bulan" value="{{ request('bulan') }}" data-kirim></label>
        <label>Status<select name="status" data-kirim>@foreach (['' => 'Semua status', 'masuk' => 'Setoran masuk aktif', 'keluar' => 'Pencairan keluar', 'batal' => 'Dibatalkan', 'balik' => 'Transaksi balik'] as $k => $l)<option value="{{ $k }}" @selected(request('status', '') === $k)>{{ $l }}</option>@endforeach</select></label>
        <a class="btn garis" href="/simpanan/setoran?tab=riwayat">Reset filter</a>
    </form>
    <p class="kabar mb-4">Menampilkan {{ $transaksi->total() }} dari {{ $jumlah }} transaksi. Total bersih {{ rp($bersih) }}.</p>
    <x-tabel :kolom="['Tanggal', 'Anggota', 'Jenis', 'Arah / status', '>Nominal', '>Aksi']" :isi="$transaksi" kosong="Tidak ada transaksi yang sesuai filter.">
    @foreach ($transaksi as $t)
        <tr><td>{{ tgl($t->tanggal) }}</td><td><b>{{ $t->anggota->nama }}</b><small>{{ $t->anggota->nomor }}</small></td><td>{{ $t->jenis->nama }}<small>{{ $t->keterangan }}</small></td>
        <td><x-cap :s="$t->membalik_id ? 'Transaksi balik' : ($t->pembalik_exists ? 'Dibatalkan' : ($t->arah === 'masuk' ? 'Setoran masuk' : 'Pencairan keluar'))" :warna="$t->membalik_id || $t->pembalik_exists ? 'merah' : ($t->arah === 'masuk' ? 'ok' : 'tunggu')"/></td>
        <td class="kanan angka"><b>{{ $t->arah === 'keluar' ? '-' : '' }}{{ rp($t->nominal) }}</b></td>
        <td><div class="sel"><x-jurnal :id="$t->jurnal_id"/>@if ($t->sumber === 'setoran' && ! $t->pembalik_exists && $u->boleh('simpanan.batalkan'))<button type="button" class="btn garis mini" data-jendela="/simpanan/setoran/{{ $t->id }}/batal">Batalkan</button>@endif @if ($t->sumber === 'setoran')<x-koreksi jenis="simpanan" :id="$t->id" :ubah="! $t->pembalik_exists"/>@endif</div></td></tr>
    @endforeach
    </x-tabel>{{ $transaksi->links() }}
</div>
@endif
@endsection
