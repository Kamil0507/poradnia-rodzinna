<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Ustawienia globalne serwisu — jeden wiersz, wartości w JSON.
 *
 * Tabela klucz-wartość wymagałaby rzutowania typów przy każdym odczycie
 * i nie dałaby się sensownie zwalidować. Jeden dokument plus typowany
 * obiekt SiteSettings daje jedno i drugie za darmo.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('settings', function (Blueprint $table): void {
            $table->id();
            $table->json('values')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('settings');
    }
};
