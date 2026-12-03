<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Katalog badan laboratoryjnych.
 *
 * Osobna tabela, a nie repeater w bloku: badan jest ponad sto, a repeater
 * z taka liczba pozycji jest w panelu nie do uzycia. Przy okazji daje to
 * wyszukiwanie i sortowanie po stronie bazy.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lab_tests', function (Blueprint $table): void {
            $table->id();
            $table->string('name');
            $table->string('category');
            $table->string('material')->nullable();
            $table->string('turnaround')->nullable();
            // Cena badania bez skierowania. NULL = jeszcze nieustalona,
            // widok pokazuje wtedy "cena wkrotce" zamiast zera.
            $table->decimal('price', 8, 2)->nullable();
            $table->boolean('popular')->default(false);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();

            $table->index('category');
            $table->index(['position', 'name']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lab_tests');
    }
};
