<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class CatatanLaporan extends Model
{
    protected $table = 'catatan_laporan';
    protected $guarded = [];
    protected $primaryKey = 'periode';
    public $incrementing = false;
    protected $keyType = 'string';

    public function user(): BelongsTo { return $this->belongsTo(User::class); }
}
