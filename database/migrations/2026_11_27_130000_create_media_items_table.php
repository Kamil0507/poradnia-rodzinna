<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Biblioteka mediów.
 *
 * Jeden rekord = jeden zasób (zdjęcie lub dokument) z własnym ALT i tytułem.
 * Sam plik oraz jego konwersje trzyma Spatie Media Library w tabeli `media`.
 *
 * Dlaczego osobny model, a nie pliki doczepione do strony:
 *  - ALT w JEDNYM miejscu, a nie przepisywany przy każdym użyciu,
 *  - ten sam plik da się użyć na wielu stronach bez duplikatu,
 *  - w JSON bloku zostaje media_id, więc nie ma tam żadnych ścieżek.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('media_items', function (Blueprint $table): void {
            $table->id();
            $table->string('title');

            // Domyślny opis alternatywny. Blok może go nadpisać dla
            // konkretnego użycia (alt_override) albo oznaczyć obraz
            // jako dekoracyjny.
            $table->string('alt')->nullable();
            $table->string('caption')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('media_items');
    }
};
