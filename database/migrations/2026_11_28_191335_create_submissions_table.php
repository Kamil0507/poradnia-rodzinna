<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Zgłoszenia z formularza kontaktowego.
 *
 * Zapis do bazy jest pierwszy i bezwarunkowy. Mail bywa odrzucony przez
 * serwer odbiorcy albo wpada do spamu — lead nie może przez to zniknąć.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('submissions', function (Blueprint $table): void {
            $table->id();

            // Z jakiej strony przyszło zgłoszenie. Usunięcie strony
            // nie kasuje leada, tylko odpina go od źródła.
            $table->foreignId('page_id')->nullable()
                ->constrained('pages')->nullOnDelete();

            $table->string('name');
            $table->string('email');
            $table->string('phone')->nullable();
            $table->text('message');

            // Dane techniczne do obrony przed nadużyciami. To dane osobowe —
            // przy wdrożeniu u klienta trzeba ustalić okres przechowywania.
            $table->string('ip', 45)->nullable();

            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index('created_at');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('submissions');
    }
};
