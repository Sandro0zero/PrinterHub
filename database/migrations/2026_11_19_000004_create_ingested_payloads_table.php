<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('ingested_payloads', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('payload_id', 64);
            $table->timestamp('received_at');

            $table->unique(['site_id', 'payload_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('ingested_payloads');
    }
};
