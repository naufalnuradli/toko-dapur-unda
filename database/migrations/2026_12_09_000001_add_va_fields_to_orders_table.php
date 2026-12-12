<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            if (! Schema::hasColumn('orders', 'va_number')) {
                $table->string('va_number', 64)->nullable()->after('qr_string');
            }

            if (! Schema::hasColumn('orders', 'va_bank')) {
                $table->string('va_bank', 20)->nullable()->after('va_number');
            }
        });
    }

    public function down(): void
    {
        Schema::table('orders', function (Blueprint $table) {
            $columnsToDrop = [];

            if (Schema::hasColumn('orders', 'va_number')) {
                $columnsToDrop[] = 'va_number';
            }

            if (Schema::hasColumn('orders', 'va_bank')) {
                $columnsToDrop[] = 'va_bank';
            }

            if ($columnsToDrop !== []) {
                $table->dropColumn($columnsToDrop);
            }
        });
    }
};
