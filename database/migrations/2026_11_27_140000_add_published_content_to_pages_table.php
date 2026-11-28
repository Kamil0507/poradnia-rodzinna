<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Rozdzielenie wersji roboczej od opublikowanej.
 *
 *   content            — to, co edytuje administrator (szkic)
 *   published_content  — to, co widzi odwiedzający stronę
 *
 * Bez tego każdy zapis w panelu natychmiast zmienia żywą stronę klienta,
 * łącznie z zapisem w połowie pracy. Pełny system rewizji to przerost formy;
 * dwie kolumny i akcja „Opublikuj zmiany" dają 90% wartości.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->json('published_content')->nullable()->after('content');
        });

        // Strony, które już są publiczne, mają od teraz opublikowaną
        // dokładnie tę treść, którą dotąd pokazywały.
        DB::table('pages')
            ->where('status', 'published')
            ->update(['published_content' => DB::raw('content')]);
    }

    public function down(): void
    {
        Schema::table('pages', function (Blueprint $table): void {
            $table->dropColumn('published_content');
        });
    }
};
