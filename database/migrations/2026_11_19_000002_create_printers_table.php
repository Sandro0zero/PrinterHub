<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('printers', function (Blueprint $table) {
            $table->id();
            $table->foreignId('site_id')->constrained()->cascadeOnDelete();
            $table->string('serial_number', 64)->unique();
            $table->string('short_serial', 32)->nullable();
            $table->string('ip_address', 45)->nullable();
            $table->string('model')->nullable();
            $table->boolean('is_color')->default(false);
            $table->string('status', 16)->default('offline');      // status terakhir yang dilaporkan agent
            $table->timestamp('status_checked_at')->nullable();    // kapan status itu diukur
            $table->timestamp('last_online_at')->nullable();
            $table->string('last_error', 500)->nullable();
            $table->timestamps();

            $table->index(['site_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('printers');
    }
};
