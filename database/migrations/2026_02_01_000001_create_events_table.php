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
        Schema::create('events', function (Blueprint $table) {
            $table->id();
            $table->foreignId('organisation_id')->constrained()->cascadeOnDelete();
            $table->foreignId('created_by')->nullable()->constrained('users')->nullOnDelete();

            $table->string('title');
            $table->string('slug');
            $table->string('summary')->nullable();
            $table->text('description')->nullable();

            $table->string('venue')->nullable();
            $table->string('address')->nullable();
            $table->string('city')->nullable();
            $table->string('timezone')->default('UTC');

            // The standard agenda, copied onto every date of the event.
            $table->json('session_template')->nullable();

            $table->string('status', 20)->default('draft');

            // Recurrence rules. "none" is a one-off event.
            $table->string('recurrence_type', 20)->default('none');
            $table->unsignedInteger('recurrence_interval')->nullable();
            $table->json('recurrence_days')->nullable();
            $table->date('recurrence_end_date')->nullable();
            $table->unsignedInteger('recurrence_count')->nullable();

            $table->date('start_date')->nullable();
            $table->date('end_date')->nullable();

            $table->unsignedInteger('capacity')->nullable();
            $table->unsignedInteger('price_cents')->default(0);
            $table->string('currency', 3)->default('USD');

            $table->timestamp('booking_opens_at')->nullable();
            $table->timestamp('booking_closes_at')->nullable();
            $table->unsignedInteger('max_per_order')->default(10);

            $table->timestamp('published_at')->nullable();
            $table->timestamps();

            $table->unique(['organisation_id', 'slug']);
            $table->index(['status', 'start_date']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('events');
    }
};
