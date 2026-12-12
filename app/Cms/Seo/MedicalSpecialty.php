<?php

declare(strict_types=1);

namespace App\Cms\Seo;

use Filament\Support\Contracts\HasLabel;

/**
 * Specjalności medyczne ze słownika schema.org (MedicalSpecialty).
 *
 * Wartość to dokładna nazwa wyliczenia w schema.org — do JSON-LD idzie
 * jako pełny adres https://schema.org/<wartość>. Lista obejmuje tylko
 * pozycje, które słownik naprawdę zawiera: wymyślona specjalność to dla
 * Google błąd walidacji, a nie dodatkowa informacja. Poradnia, której
 * w słowniku nie ma (np. chorób metabolicznych), dostaje najbliższą
 * nadrzędną (Endocrine) albo żadnej.
 */
enum MedicalSpecialty: string implements HasLabel
{
    case PrimaryCare = 'PrimaryCare';
    case Cardiovascular = 'Cardiovascular';
    case Endocrine = 'Endocrine';
    case Neurologic = 'Neurologic';
    case Rheumatologic = 'Rheumatologic';
    case Gynecologic = 'Gynecologic';
    case Obstetric = 'Obstetric';
    case Midwifery = 'Midwifery';
    case Pulmonary = 'Pulmonary';
    case SpeechPathology = 'SpeechPathology';
    case LaboratoryScience = 'LaboratoryScience';
    case Radiography = 'Radiography';
    case Pediatric = 'Pediatric';
    case Geriatric = 'Geriatric';
    case Nursing = 'Nursing';
    case Physiotherapy = 'Physiotherapy';
    case DietNutrition = 'DietNutrition';
    case Dermatology = 'Dermatology';
    case Gastroenterologic = 'Gastroenterologic';
    case Otolaryngologic = 'Otolaryngologic';
    case Musculoskeletal = 'Musculoskeletal';
    case Psychiatric = 'Psychiatric';

    public function getLabel(): string
    {
        return match ($this) {
            self::PrimaryCare => 'Podstawowa opieka zdrowotna (lekarz rodzinny)',
            self::Cardiovascular => 'Kardiologia',
            self::Endocrine => 'Endokrynologia i choroby metaboliczne',
            self::Neurologic => 'Neurologia',
            self::Rheumatologic => 'Reumatologia',
            self::Gynecologic => 'Ginekologia',
            self::Obstetric => 'Położnictwo',
            self::Midwifery => 'Opieka położnej',
            self::Pulmonary => 'Pulmonologia (choroby płuc)',
            self::SpeechPathology => 'Logopedia',
            self::LaboratoryScience => 'Diagnostyka laboratoryjna',
            self::Radiography => 'Diagnostyka obrazowa (RTG, USG)',
            self::Pediatric => 'Pediatria',
            self::Geriatric => 'Geriatria',
            self::Nursing => 'Opieka pielęgniarska',
            self::Physiotherapy => 'Fizjoterapia',
            self::DietNutrition => 'Dietetyka',
            self::Dermatology => 'Dermatologia',
            self::Gastroenterologic => 'Gastroenterologia',
            self::Otolaryngologic => 'Laryngologia',
            self::Musculoskeletal => 'Ortopedia i narząd ruchu',
            self::Psychiatric => 'Psychiatria',
        };
    }

    public function schemaUrl(): string
    {
        return 'https://schema.org/'.$this->value;
    }

    /**
     * Wartości z formularza na adresy schema.org; nieznane pomijamy.
     *
     * @return array<int, string>
     */
    public static function urls(mixed $values): array
    {
        if (! is_array($values)) {
            return [];
        }

        return array_values(array_unique(array_filter(array_map(
            static fn (mixed $value): ?string => is_string($value) ? self::tryFrom($value)?->schemaUrl() : null,
            $values,
        ))));
    }
}
