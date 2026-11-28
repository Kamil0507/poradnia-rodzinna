<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * SEO na poziomie strony.
 *
 * Bez Yoasta i bez wtyczek — kilka kolumn i komponent Blade wystarczą
 * na stronę firmową. Wszystkie pola są opcjonalne: puste oznacza sensowny
 * fallback (tytuł strony, własny adres, indeksowanie włączone).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->string('meta_title')->nullable()->after('published_at');
            $table->string('meta_description', 320)->nullable()->after('meta_title');
            $table->string('canonical_url')->nullable()->after('meta_description');

            $table->boolean('robots_index')->default(true)->after('canonical_url');
            $table->boolean('robots_follow')->default(true)->after('robots_index');

            $table->string('og_title')->nullable()->after('robots_follow');
            $table->string('og_description', 320)->nullable()->after('og_title');

            // Obraz Open Graph wskazuje na bibliotekę mediów, nie na ścieżkę.
            $table->foreignId('og_image_id')->nullable()->after('og_description')
                ->constrained('media_items')->nullOnDelete();
        });
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->dropConstrainedForeignId('og_image_id');

            $table->dropColumn([
                'meta_title',
                'meta_description',
                'canonical_url',
                'robots_index',
                'robots_follow',
                'og_title',
                'og_description',
            ]);
        });
    }
};
