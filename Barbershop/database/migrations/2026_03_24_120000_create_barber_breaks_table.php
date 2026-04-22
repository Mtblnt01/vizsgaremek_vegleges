<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('barber_breaks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('barber_id')->constrained('barbers')->onDelete('cascade');
            $table->string('title');              // pl. "Ebédszünet", "Betegség", "Szabadság"
            $table->dateTime('start_at');
            $table->dateTime('end_at');
            $table->boolean('recurring')->default(false); // napi ismétlődő (pl. ebédszünet)
            $table->timestamps();

            $table->index(['barber_id', 'start_at', 'end_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('barber_breaks');
    }
};
