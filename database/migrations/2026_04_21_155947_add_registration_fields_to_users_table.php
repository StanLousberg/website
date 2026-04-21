<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Str;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name')->nullable()->after('name');
            $table->string('last_name')->nullable()->after('first_name');
            $table->string('username')->nullable()->after('email')->unique();
        });

        DB::table('users')
            ->select(['id', 'name', 'email'])
            ->orderBy('id')
            ->each(function (object $user): void {
                $nameParts = preg_split('/\s+/', trim($user->name), 2, PREG_SPLIT_NO_EMPTY) ?: [];
                $firstName = $nameParts[0] ?? 'User';
                $lastName = $nameParts[1] ?? null;
                $username = Str::slug(Str::before($user->email, '@'));

                if ($username === '') {
                    $username = 'user';
                }

                $candidate = $username;
                $suffix = 1;

                while (DB::table('users')->where('username', $candidate)->where('id', '!=', $user->id)->exists()) {
                    $suffix++;
                    $candidate = "{$username}-{$suffix}";
                }

                DB::table('users')
                    ->where('id', $user->id)
                    ->update([
                        'first_name' => $firstName,
                        'last_name' => $lastName,
                        'username' => $candidate,
                    ]);
            });

        Schema::table('users', function (Blueprint $table) {
            $table->string('first_name')->nullable(false)->change();
            $table->string('username')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::table('users', function (Blueprint $table) {
            $table->dropUnique(['username']);
            $table->dropColumn(['first_name', 'last_name', 'username']);
        });
    }
};
