<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('reminder_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('document_id')->constrained()->cascadeOnDelete();
            $table->date('expiry_date'); // salinan tanggal saat pengingat dikirim
            $table->unsignedSmallInteger('days_before');
            $table->string('channel', 20); // push, email
            $table->string('status', 20); // sent, failed
            $table->text('error_message')->nullable();
            $table->timestamp('sent_at')->nullable();

            // mencegah pengingat ganda untuk tahap yang sama
            $table->unique(
                ['document_id', 'expiry_date', 'days_before', 'channel'],
                'reminder_logs_unique'
            );
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('reminder_logs');
    }
};
