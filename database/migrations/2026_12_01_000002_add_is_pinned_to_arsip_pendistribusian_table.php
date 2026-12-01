<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration {
    public function up(): void
    {
        Schema::table('arsip_pendistribusian', function (Blueprint $table) {
            if (!Schema::hasColumn('arsip_pendistribusian', 'is_pinned')) {
                $table->boolean('is_pinned')->default(false)->index()->after('keterangan');
            }
            if (!Schema::hasColumn('arsip_pendistribusian', 'pinned_at')) {
                $table->timestamp('pinned_at')->nullable()->after('is_pinned');
            }
        });
    }

    public function down(): void
    {
        Schema::table('arsip_pendistribusian', function (Blueprint $table) {
            if (Schema::hasColumn('arsip_pendistribusian', 'pinned_at')) {
                $table->dropColumn('pinned_at');
            }
            if (Schema::hasColumn('arsip_pendistribusian', 'is_pinned')) {
                $table->dropColumn('is_pinned');
            }
        });
    }
};
