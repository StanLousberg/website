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
        Schema::create('legal_contents', function (Blueprint $table): void {
            $table->id();
            $table->string('type'); // terms_of_service | privacy_policy
            $table->string('locale', 10);
            $table->longText('content');
            $table->timestamps();

            $table->unique(['type', 'locale']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('legal_contents');
    }
};
