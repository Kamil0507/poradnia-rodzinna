<?php

declare(strict_types=1);

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Menu serwisu.
 *
 * Pozycje trzymamy w JSON, a nie w osobnej tabeli menu_items. Dlaczego:
 *
 *  - menu to dokument, nie encja — nigdy nie pytamy bazy „daj wszystkie
 *    pozycje menu o etykiecie X",
 *  - drzewo w JSON to jedno zapytanie zamiast rekurencji po parent_id,
 *  - Filament Repeater daje przeciąganie i zagnieżdżenie bez pisania
 *    własnego edytora drzewa.
 *
 * Kosztem jest brak dowolnej głębokości: obsługujemy dwa poziomy, co na
 * stronach firmowych wystarcza. Gdyby kiedyś było trzeba więcej, pozycje
 * przechodzą do osobnej tabeli, a MenuService zostaje bez zmian.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('menus', function (Blueprint $table): void {
            $table->id();
            $table->string('name');

            // Identyfikator używany w kodzie: MenuService::get('main').
            $table->string('handle')->unique();

            $table->json('items')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('menus');
    }
};
