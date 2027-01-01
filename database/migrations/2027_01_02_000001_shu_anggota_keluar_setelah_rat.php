<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/** SHU anggota keluar dibayar setelah RAT. Yang sudah selesai sebelumnya bernilai 0, karena SHU-nya dibayar saat keluar. */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('anggota_keluar', function (Blueprint $t) {
            $t->boolean('shu_menunggu')->default(false)->after('alasan_shu');
            $t->string('rek_bank', 60)->nullable()->after('shu_menunggu');
            $t->string('rek_nomor', 40)->nullable()->after('rek_bank');
            $t->string('rek_nama', 120)->nullable()->after('rek_nomor');
        });
    }

    public function down(): void
    {
        Schema::table('anggota_keluar', fn (Blueprint $t) => $t->dropColumn(['shu_menunggu', 'rek_bank', 'rek_nomor', 'rek_nama']));
    }
};
