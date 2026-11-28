<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Role użytkowników i uwierzytelnianie dwuskładnikowe.
 *
 * Sekret 2FA i kody odzyskiwania są szyfrowane castem na modelu — w bazie
 * leży szyfrogram, więc sam dostęp do zrzutu bazy nie wystarczy, żeby
 * generować kody logowania.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->string('role')->default('editor')->after('email');

            $table->text('app_authentication_secret')->nullable()->after('password');
            $table->text('app_authentication_recovery_codes')->nullable()->after('app_authentication_secret');
        });

        // Konta istniejące przed wprowadzeniem ról zakładał programista,
        // więc zostają administratorami. Nowe są redaktorami domyślnie.
        DB::table('users')->update(['role' => 'admin']);
    }

    public function down(): void
    {
        Schema::table('users', function (Blueprint $table): void {
            $table->dropColumn([
                'role',
                'app_authentication_secret',
                'app_authentication_recovery_codes',
            ]);
        });
    }
};
