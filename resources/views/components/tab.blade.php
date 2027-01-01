{{-- Tab berbentuk kartu seperti menu Laporan. isi: kunci => [nama, keterangan, ikon] --}}
@props(['isi', 'kini'])
<nav class="kelompok rona" aria-label="Bagian halaman"><div class="daftar-laporan">
    @foreach ($isi as $k => [$nama, $ket, $ikon])<a href="{{ request()->fullUrlWithQuery(['tab' => $k, 'page' => null]) }}" @if ($k === $kini) aria-current="page" @endif><i><x-ikon :n="$ikon"/></i><span><b>{{ $nama }}</b><small>{{ $ket }}</small></span><x-ikon n="kanan" class="panah"/></a>@endforeach
</div></nav>
