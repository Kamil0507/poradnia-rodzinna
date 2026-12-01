<?php

declare(strict_types=1);

namespace App\Cms\Menus;

use Illuminate\Contracts\View\View;
use Illuminate\Support\Collection;
use Illuminate\View\Component;

/**
 * Komponent <x-nav handle="main" /> — nawigacja oparta o menu z panelu.
 *
 * Klasa, a nie komponent anonimowy, żeby MenuService przyszedł przez
 * kontener zamiast być wołany z widoku.
 *
 * @property Collection<int, MenuNode> $items
 */
final class MenuNav extends Component
{
    /**
     * Dozwolone warianty i ich widoki.
     *
     * Whitelista, a nie sklejanie nazwy widoku ze stringa — nazwa widoku
     * nigdy nie pochodzi z danych.
     */
    private const VIEWS = [
        'bar' => 'cms::components.nav',
        'column' => 'cms::components.nav-column',
    ];

    /** @var Collection<int, MenuNode> */
    public Collection $items;

    public function __construct(
        MenuService $menus,
        public string $handle = 'main',
        public string $label = 'Menu główne',
        public string $variant = 'bar',
    ) {
        $this->items = $menus->get($handle);
    }

    public function render(): View
    {
        return view(self::VIEWS[$this->variant] ?? self::VIEWS['bar']);
    }
}
