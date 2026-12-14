<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->text('description')->nullable()->after('category');
            $table->json('composition')->nullable()->after('description');
            $table->json('nutrition')->nullable()->after('composition');
            $table->text('storage')->nullable()->after('nutrition');
            $table->string('shelf_life')->nullable()->after('storage');
            $table->text('serving_suggestion')->nullable()->after('shelf_life');
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('products', function (Blueprint $table) {
            $table->dropColumn([
                'description',
                'composition',
                'nutrition',
                'storage',
                'shelf_life',
                'serving_suggestion',
            ]);
        });
    }
};
