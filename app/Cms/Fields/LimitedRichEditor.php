<?php

declare(strict_types=1);

namespace App\Cms\Fields;

use Filament\Forms\Components\RichEditor;

/**
 * Jedyny dozwolony RichEditor w blokach treści.
 *
 * Czego tu świadomie NIE MA i dlaczego:
 *  - nagłówków (h1-h3)  -> semantyka dokumentu wynika z bloku i jego pozycji,
 *                          a nie z tego, co klient pogrubi w akapicie,
 *  - tabel, obrazków, attachmentów, kolorów, inline style -> to design,
 *    a design jest odpowiedzialnością programisty.
 *
 * json() => treść zapisuje się jako STRUKTURA (TipTap), nie jako HTML.
 * Przy renderowaniu Filament przepuszcza ją przez Str::sanitizeHtml(),
 * więc administrator nie jest w stanie wstrzyknąć skryptu ani iframe'a.
 */
final class LimitedRichEditor
{
    public static function make(string $name = 'text', string $label = 'Treść'): RichEditor
    {
        return RichEditor::make($name)
            ->label($label)
            ->json()
            ->toolbarButtons([
                ['bold', 'italic', 'strike'],
                ['bulletList', 'orderedList'],
                ['link'],
                ['undo', 'redo'],
            ])
            ->maxLength(5000);
    }
}
