<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('agent_enrollments', function (Blueprint $table) {
            $table->id();
            $table->string('device_id', 128)->unique();
            $table->char('poll_secret_hash', 64);
            $table->string('hostname')->nullable();
            $table->string('agent_version', 32)->nullable();
            $table->string('source_ip', 45)->nullable();
            $table->timestamp('last_seen_at')->nullable()->index();
            $table->foreignId('site_id')->nullable()->constrained()->nullOnDelete();
            $table->text('result_token')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('rejected_at')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('agent_enrollments');
    }
};
