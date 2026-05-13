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
        Schema::table('users', function (Blueprint $table) {
            $table->timestamp('suspended_at')->nullable()->after('last_seen_at');
            $table->timestamp('suspended_until')->nullable()->after('suspended_at');
            $table->text('suspended_reason')->nullable()->after('suspended_until');
            $table->foreignId('suspended_by_id')->nullable()->after('suspended_reason')->constrained('users')->nullOnDelete();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropConstrainedForeignId('suspended_by_id');
            $table->dropColumn(['suspended_at', 'suspended_until', 'suspended_reason']);
        });
    }
};
