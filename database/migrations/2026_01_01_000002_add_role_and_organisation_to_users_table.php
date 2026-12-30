<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('role', 20)->default('customer')->after('email');
            $table->string('status', 20)->default('active')->after('role');
            $table->string('phone', 30)->nullable()->after('status');
            $table->foreignId('organisation_id')
                ->nullable()
                ->after('phone')
                ->constrained('organisations')
                ->nullOnDelete();

            $table->index(['organisation_id', 'role']);
        });

        // Accounts that existed before roles were introduced become customers.
        DB::table('users')->whereNull('role')->orWhere('role', '')->update(['role' => 'customer']);
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropForeign(['organisation_id']);
            $table->dropIndex(['organisation_id', 'role']);
            $table->dropColumn(['role', 'status', 'phone', 'organisation_id']);
        });
    }
};
