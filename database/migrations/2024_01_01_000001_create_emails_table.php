<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('emails', function (Blueprint $table) {
            $table->id();
            $table->string('message_id')->unique();
            $table->string('from_email');
            $table->string('from_name')->nullable();
            $table->string('subject');
            $table->text('body');
            $table->timestamp('received_at');
            $table->enum('status', ['pending', 'processed', 'forwarded', 'ignored', 'failed'])->default('pending');
            $table->enum('type', ['issue', 'sales', 'mixed', 'internal'])->nullable();
            $table->json('keywords_found')->nullable();
            $table->string('forwarded_to')->nullable();
            $table->string('zoho_ticket_id')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('emails');
    }
}; 