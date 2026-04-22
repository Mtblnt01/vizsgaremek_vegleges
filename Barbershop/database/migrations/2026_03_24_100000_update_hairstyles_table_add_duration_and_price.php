<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('hairstyles', function (Blueprint $table) {
            $table->integer('price')->after('description')->default(0);
            $table->integer('duration_min')->after('price')->default(30);
        });

        // Remove old price_from column if it exists
        if (Schema::hasColumn('hairstyles', 'price_from')) {
            Schema::table('hairstyles', function (Blueprint $table) {
                $table->dropColumn('price_from');
            });
        }
    }

    public function down(): void
    {
        Schema::table('hairstyles', function (Blueprint $table) {
            $table->integer('price_from')->nullable();
            $table->dropColumn(['price', 'duration_min']);
        });
    }
};
