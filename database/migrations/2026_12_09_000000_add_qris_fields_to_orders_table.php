<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'qris_url')) {
                $table->text('qris_url')->nullable()->after('snap_token');
            }

            if (! Schema::hasColumn('orders', 'qr_string')) {
                $table->text('qr_string')->nullable()->after('qris_url');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $columnsToDrop = [];

            if (Schema::hasColumn('orders', 'qris_url')) {
                $columnsToDrop[] = 'qris_url';
            }

            if (Schema::hasColumn('orders', 'qr_string')) {
                $columnsToDrop[] = 'qr_string';
            }

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
