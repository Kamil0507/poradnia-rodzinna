<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Przekierowania 301/302.
 *
 * Tu świadomie NIE używamy JSON-a, w przeciwieństwie do bloków i menu.
 * Przekierowanie to wiersz, który odpytujemy przy każdym 404, liczymy mu
 * trafienia i sortujemy w panelu — czyli dokładnie to, do czego służy
 * tabela relacyjna.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('redirects', function (Blueprint $table): void {
            $table->id();

            // Ścieżka znormalizowana: bez wiodącego ukośnika, małymi literami,
            // bez query stringa. Pusta oznacza stronę główną.
            $table->string('from_path')->unique();

            $table->string('target_type')->default('page');
            $table->foreignId('target_page_id')->nullable()
                ->constrained('pages')->cascadeOnDelete();
            $table->string('target_url')->nullable();

            $table->unsignedSmallInteger('status_code')->default(301);
            $table->boolean('is_active')->default(true);

            // Pozwala zobaczyć, które przekierowania naprawdę pracują,
            // a które można skasować.
            $table->unsignedInteger('hits')->default(0);
            $table->timestamp('last_hit_at')->nullable();

            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('redirects');
    }
};
