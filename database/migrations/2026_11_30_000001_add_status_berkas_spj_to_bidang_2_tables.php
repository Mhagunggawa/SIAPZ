<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        foreach (['arsip_pendistribusian', 'arsip_pendayagunaan'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                if (!Schema::hasColumn($table, 'status_berkas_spj')) {
                    $blueprint->string('status_berkas_spj', 30)->default('belum_lengkap')->index();
                }
            });
        }
    }

    public function down(): void
    {
        foreach (['arsip_pendistribusian', 'arsip_pendayagunaan'] as $table) {
            Schema::table($table, function (Blueprint $blueprint) use ($table) {
                if (Schema::hasColumn($table, 'status_berkas_spj')) {
                    $blueprint->dropColumn('status_berkas_spj');
                }
            });
        }
    }
};
