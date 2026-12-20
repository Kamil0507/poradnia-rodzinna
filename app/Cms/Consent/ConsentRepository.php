<?php

declare(strict_types=1);

namespace App\Cms\Consent;

use App\Cms\Settings\SettingsRepository;
use App\Cms\Support\LinkResolver;

/**
 * Skrypty i zgody czytane z tego samego magazynu co reszta ustawień
 * (jeden wiersz settings), pod kluczami tracking_* i consent_*.
 */
final class ConsentRepository
{
    /** Klucze, które zapisuje strona „Skrypty i zgody” — i tylko ona. */
    public const KEYS = [
        'tracking_head',
        'tracking_body',
        'consent_enabled',
        'consent_version',
        'consent_title',
        'consent_text',
        'consent_accept_label',
        'consent_reject_label',
        'consent_settings_label',
        'consent_descriptions',
        'consent_policy_link',
    ];

    public function __construct(
        private readonly SettingsRepository $settings,
        private readonly LinkResolver $links,
    ) {}

    public function current(): ConsentSettings
    {
        $values = $this->settings->values();

        $text = static fn (string $key, string $default): string => is_string($values[$key] ?? null) && trim($values[$key]) !== ''
            ? trim($values[$key])
            : $default;

        return new ConsentSettings(
            enabled: (bool) ($values['consent_enabled'] ?? false),
            version: $text('consent_version', '1'),
            title: $text('consent_title', 'Szanujemy Twoją prywatność'),
            text: $text('consent_text', 'Używamy plików cookies niezbędnych do działania strony. '
                .'Za Twoją zgodą możemy użyć też innych, na przykład do statystyk odwiedzin '
                .'albo do wyświetlenia mapy Google. Wybór kategorii znajdziesz w ustawieniach, '
                .'a zgodę możesz w każdej chwili zmienić przyciskiem „Ustawienia cookies” na dole strony.'),
            acceptLabel: $text('consent_accept_label', 'Akceptuję wszystkie'),
            rejectLabel: $text('consent_reject_label', 'Odrzucam'),
            settingsLabel: $text('consent_settings_label', 'Ustawienia'),
            policyLink: is_array($values['consent_policy_link'] ?? null)
                ? $this->links->resolve($values['consent_policy_link'])
                : null,
            descriptions: array_filter(
                array_map(
                    static fn (mixed $description): string => is_string($description) ? trim($description) : '',
                    (array) ($values['consent_descriptions'] ?? []),
                ),
                static fn (string $description): bool => $description !== '',
            ),
            headScripts: [
                ...$this->analytics(),
                ...$this->scripts($values['tracking_head'] ?? []),
            ],
            bodyScripts: $this->scripts($values['tracking_body'] ?? []),
            mapsRequired: (bool) ($values['consent_maps_required'] ?? false),
        );
    }

    /**
     * Wpisy z panelu. Nieaktywne i puste pomijamy już tutaj — widok
     * dostaje tylko to, co ma się znaleźć na stronie.
     *
     * @return array<int, TrackingScript>
     */
    private function scripts(mixed $entries): array
    {
        $scripts = [];

        foreach ((array) $entries as $entry) {
            if (! is_array($entry) || ! ($entry['active'] ?? false)) {
                continue;
            }

            $code = trim((string) ($entry['code'] ?? ''));

            if ($code === '') {
                continue;
            }

            $scripts[] = new TrackingScript(
                name: (string) ($entry['name'] ?? ''),
                code: $code,
                // Nieznana kategoria (np. ręcznie zmieniony JSON) nie może
                // dać skryptowi przepustki „niezbędne”.
                category: ConsentCategory::tryFrom((string) ($entry['category'] ?? ''))
                    ?? ConsentCategory::Marketing,
            );
        }

        return $scripts;
    }

    /**
     * Google Analytics z identyfikatora w „Danych kontaktowych i stopce”.
     *
     * Kod jest nasz, a identyfikator przeszedł walidację formatu
     * (SiteSettings), więc to jedyny skrypt, którego treści nie wkleja
     * człowiek. Wchodzi jako „analityczne”, czyli czeka na zgodę.
     *
     * @return array<int, TrackingScript>
     */
    private function analytics(): array
    {
        $id = $this->settings->current()->analyticsId;

        if ($id === null) {
            return [];
        }

        return [new TrackingScript(
            name: 'Google Analytics',
            code: '<script async src="https://www.googletagmanager.com/gtag/js?id='.$id.'"></script>'."\n"
                .'<script>window.dataLayer=window.dataLayer||[];function gtag(){dataLayer.push(arguments);}'
                .'gtag(\'js\',new Date());gtag(\'config\','.json_encode($id).');</script>',
            category: ConsentCategory::Analytics,
        )];
    }
}
