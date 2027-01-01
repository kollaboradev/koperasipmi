@extends('layout')
@section('isi')
@php($u = auth()->user())
<x-judul h="Anggota keluar"/>
<x-tab :kini="$tab" :isi="['antrean' => 'Pengajuan dan antrean', 'penabung' => 'Aktif ke Penabung', 'arsip' => 'Arsip']"/>
@if ($tab === 'penabung')
    @if ($penabung)<x-borang :isi="$penabung"/>@else<p class="kabar">Peran {{ $u->peran->nama }} tidak punya izin mengubah jenis anggota.</p>@endif
@else
    @if ($tab === 'antrean')
    <x-kpi :isi="$kpi"/>
    @if ($formulir)<x-borang :isi="$formulir"/>@else<p class="kabar">Peran {{ $u->peran->nama }} tidak punya izin membuat pengajuan baru.</p>@endif
    @endif
    <div class="kotak jarak">
        <div class="kepala"><div><h2>{{ $tab === 'arsip' ? 'Arsip anggota keluar' : 'Daftar pengajuan dan penyelesaian' }}</h2><p>Status anggota baru berubah setelah dibayar.</p></div></div>
        <form class="saring" method="get"><input type="hidden" name="tab" value="{{ $tab }}"><label class="lebar">Cari<input type="search" name="cari" value="{{ $cari }}" placeholder="Cari nama atau nomor"></label>
            @if ($tab === 'antrean')<label>Status<select name="status" data-kirim>@foreach (['semua' => 'Semua status', 'menunggu' => 'Menunggu Ketua', 'siap' => 'Siap bayar', 'kurang' => 'Kurang bayar', 'selesai' => 'Selesai', 'shu' => 'SHU belum dibayar', 'ditolak' => 'Ditolak atau dibatalkan'] as $k => $l)<option value="{{ $k }}" @selected($k === $status)>{{ $l }}</option>@endforeach</select></label>@endif</form>
        <x-tabel :kolom="['Pengajuan', 'Anggota', '>Total hak', '>Kewajiban', '>Hak bersih', 'Status', '>Aksi']" :isi="$daftar" kosong="Belum ada pengajuan anggota keluar sesuai filter.">
        @foreach ($daftar as $k)
            <tr><td><b>{{ $k->nomor }}</b><small>{{ tgl($k->tanggal_keluar) }}</small></td><td><b>{{ $k->anggota->nama }}</b><small>{{ $k->anggota->nomor }}, {{ $k->anggota->unit?->nama }}</small></td><td class="kanan angka">{{ rp($k->hak) }}</td><td class="kanan angka">{{ rp(-$k->kewajiban) }}</td><td class="kanan angka"><b @class(['text-merah-tua' => $k->bersih < 0])>{{ rp($k->bersih) }}</b></td>
            <td>@php($s = App\Http\Controllers\KeluarController::status($k))<x-cap :s="$s" :warna="['Menunggu Ketua' => 'tunggu', 'Siap bayar' => 'ok', 'Kurang bayar' => 'merah'][$s] ?? null"/>@if ($k->jurnal)<small>{{ $k->jurnal->nomor }}</small>@endif @if ($x = $k->statusShu())<small>{{ $x }}</small>@endif</td>
            <td><div class="sel">
                @if ($k->status === 'Diajukan' && $u->boleh('keanggotaan_keluar.setujui') && ($u->superAdmin() || $k->dibuat_oleh !== $u->id))<button type="button" class="btn mini" data-jendela="/keanggotaan/keluar/{{ $k->id }}/putuskan">Periksa</button>@endif
                @if ($k->status === 'Disetujui' && $u->boleh('keanggotaan_keluar.ubah'))<button type="button" class="btn mini" data-jendela="/keanggotaan/keluar/{{ $k->id }}/selesaikan">Bayar dan selesaikan</button>@endif
                @if (in_array($k->status, ['Diajukan', 'Disetujui']) && ($u->boleh('keanggotaan_keluar.setujui') || ($k->status === 'Diajukan' && $u->boleh('keanggotaan_keluar.batalkan'))))<button type="button" class="btn garis mini" data-jendela="/keanggotaan/keluar/{{ $k->id }}/batal">Batalkan</button>@endif
                @if ($u->boleh('keanggotaan_keluar.ubah') && $k->bolehUbahRekening())<button type="button" class="btn garis mini" data-jendela="/keanggotaan/keluar/{{ $k->id }}/rekening">Rekening</button>@endif
                <button type="button" class="btn garis mini" data-jendela="/keanggotaan/keluar/{{ $k->id }}/rincian">Detail</button><x-jurnal :id="$k->jurnal_id"/>
            </div></td></tr>
        @endforeach
        </x-tabel>{{ $daftar->links() }}
    </div>
@endif
@endsection
