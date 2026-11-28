<?php

declare(strict_types=1);

namespace App\Cms\Menus;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

/**
 * Komponent <x-nav handle="main" /> — nawigacja w layoucie.
 *
 * Klasa, a nie komponent anonimowy, żeby MenuService przyszedł przez
 * kontener zamiast być wołany z widoku.
 *
 * @property Collection<int, MenuNode> $items
 */
final class MenuNav extends Component
{
    /** @var Collection<int, MenuNode> */
    public Collection $items;

    public function __construct(
        MenuService $menus,
        public string $handle = 'main',
        public string $label = 'Menu główne',
    ) {
        $this->items = $menus->get($handle);
    }

    public function render(): View
    {
        return view('cms::components.nav');
    }
}
