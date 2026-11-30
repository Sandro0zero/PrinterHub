<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('meter_readings', function (Blueprint $table) {
            $table->id();
            $table->foreignId('printer_id')->constrained()->cascadeOnDelete();
            $table->dateTime('read_at');
            $table->unsignedBigInteger('total_impressions')->nullable();
            $table->unsignedBigInteger('bw_impressions')->nullable();
            $table->unsignedBigInteger('color_impressions')->nullable();
            $table->json('supplies')->nullable();   // toner / drum / waste
            $table->json('raw')->nullable();        // billing + counters apa adanya dari agent
            $table->timestamps();

            $table->unique(['printer_id', 'read_at']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('meter_readings');
    }
};
