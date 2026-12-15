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
        Schema::table('users', function (Blueprint $table): void {
            $table->string('login')->nullable()->unique();
            $table->string('mac_address', 17)->nullable();
            $table->string('name')->nullable()->change();
            $table->string('email')->nullable()->change();
        });

        DB::table('users')->whereNull('login')->update(['login' => DB::raw('email')]);

        Schema::table('users', function (Blueprint $table): void {
            $table->string('login')->nullable(false)->change();
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        DB::table('users')->whereNull('name')->update(['name' => '']);

        DB::table('users')
            ->whereNull('email')
            ->orderBy('id')
            ->eachById(function (object $user): void {
                DB::table('users')
                    ->where('id', $user->id)
                    ->update(['email' => 'removed-login-'.$user->id.'@invalid.local']);
            });

        Schema::table('users', function (Blueprint $table): void {
            $table->dropUnique(['login']);
            $table->dropColumn(['login', 'mac_address']);
            $table->string('name')->nullable(false)->change();
            $table->string('email')->nullable(false)->change();
        });
    }
};
