<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Pratinjau jurnal: permintaan yang sama persis dijalankan di dalam transaksi database,
 * jurnal yang terbentuk dibaca, lalu semuanya dibatalkan. Angka di layar karena itu selalu
 * sama dengan yang akan dibukukan. Dipasang untuk semua alamat, supaya pratinjau tidak pernah
 * tersimpan hanya karena satu rute lupa didaftarkan.
 */
class Pratinjau
{
    public function handle(Request $r, Closure $next)
    {
        if (! $r->isMethod('post') || $r->header('X-Pratinjau') !== '1') {
            return $next($r);
        }
        $akhir = (int) DB::table('jurnal')->max('id');
        DB::beginTransaction();
        try {
            $res = $next($r);
            $baris = $res->isSuccessful() ? DB::table('jurnal_baris as b')->join('jurnal as j', 'j.id', '=', 'b.jurnal_id')->join('akun as a', 'a.kode', '=', 'b.akun_kode')
                ->where('j.id', '>', $akhir)->where('j.user_id', $r->user()?->id)->groupBy('a.kode', 'a.nama', 'a.pos')->groupByRaw('b.debit > 0')->orderByRaw('b.debit > 0 DESC, a.kode')
                ->selectRaw('a.kode, a.nama, a.pos, SUM(b.debit) as debit, SUM(b.kredit) as kredit')->get() : collect();
        } finally {
            DB::rollBack();
            $r->session()->forget('pesan');
        }
        if (! $res->isSuccessful()) {
            return $res;
        }
        // Saldo kas atau bank yang tersentuh, sebelum dan sesudah transaksi.
        $saldo = $baris->where('pos', 'kas')->groupBy('kode')->map(function ($g, $kode) {
            $kini = (int) DB::table('jurnal_baris')->where('akun_kode', $kode)->sum(DB::raw('debit - kredit'));

            return ['nama' => $g[0]->nama, 'kini' => $kini, 'nanti' => $kini + (int) $g->sum('debit') - (int) $g->sum('kredit')];
        })->values();

        return response()->json(['jurnal' => $baris->map(fn ($b) => [$b->kode, $b->nama, (int) $b->debit, (int) $b->kredit])->values(), 'saldo' => $saldo]);
    }
}
