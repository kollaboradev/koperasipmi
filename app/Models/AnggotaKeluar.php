<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnggotaKeluar extends Model
{
    protected $table = 'anggota_keluar';
    protected $guarded = [];

    protected $casts = ['rincian' => 'array', 'riwayat' => 'array', 'shu_menunggu' => 'boolean'];
    public const TERBUKA = ['Diajukan', 'Disetujui'];

    public function pembuat(): BelongsTo { return $this->belongsTo(User::class, 'dibuat_oleh'); }
    public function pemutus(): BelongsTo { return $this->belongsTo(User::class, 'diputuskan_oleh'); }
    public function pembayar(): BelongsTo { return $this->belongsTo(User::class, 'dibayar_oleh'); }
    public function jurnal(): BelongsTo { return $this->belongsTo(Jurnal::class); }
    public function anggota(): BelongsTo { return $this->belongsTo(Anggota::class); }

    public function tahunShu(): int { return (int) substr($this->tanggal_keluar, 0, 4); }

    /** Selesai, tetapi SHU tahun keluarnya belum disahkan atau belum dibayar. */
    public function scopeShuBelumDibayar(Builder $q): void
    {
        $q->where(['anggota_keluar.status' => 'Selesai', 'shu_menunggu' => true])->where(fn ($q) => $q
            ->whereNotExists(fn ($q) => $q->from('shu_tahunan as s')->whereRaw('s.tahun = YEAR(anggota_keluar.tanggal_keluar)')->whereIn('s.status', ['Disahkan', 'Dibayar']))
            ->orWhereExists(fn ($q) => $q->from('shu_rincian as r')->whereColumn('r.anggota_id', 'anggota_keluar.anggota_id')->whereRaw('r.tahun = YEAR(anggota_keluar.tanggal_keluar)')->where('r.nominal', '>', 0)->whereNull('r.tanggal_bayar')));
    }

    /** Keadaan SHU tahun keluar. Null bila pengajuannya belum selesai atau anggotanya tidak berhak. */
    public function statusShu(): ?string
    {
        if (! $this->shu_menunggu) {
            return null;
        }
        $tahun = $this->tahunShu();
        if (! ShuTahunan::where('tahun', $tahun)->whereIn('status', ['Disahkan', 'Dibayar'])->exists()) {
            return "SHU $tahun menunggu RAT";
        }
        $r = ShuRincian::where(['tahun' => $tahun, 'anggota_id' => $this->anggota_id])->where('nominal', '>', 0)->first();

        return match (true) {
            ! $r => "SHU $tahun Rp0",
            $r->tanggal_bayar !== null => "SHU $tahun ".rp($r->nominal).' dibayar '.tgl($r->tanggal_bayar),
            default => "SHU $tahun ".rp($r->nominal).' siap dibayar',
        };
    }

    public function bolehUbahRekening(): bool
    {
        return (in_array($this->status, self::TERBUKA, true) && $this->anggota->jenis === 'Aktif') || self::whereKey($this->id)->shuBelumDibayar()->exists();
    }

    public function rekening(): ?string
    {
        return $this->rek_nomor ? "{$this->rek_bank} {$this->rek_nomor} a.n. {$this->rek_nama}" : null;
    }
}
