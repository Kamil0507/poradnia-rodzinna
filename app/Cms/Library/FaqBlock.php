<?php

declare(strict_types=1);

namespace App\Cms\Library;

use App\Cms\Blocks\Block;
use App\Cms\Blocks\BlockContext;
use App\Cms\Blocks\BlockData;
use App\Cms\Fields\LimitedRichEditor;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\TextInput;
use Filament\Support\Icons\Heroicon;

/**
 * Najczęstsze pytania.
 *
 * Jedyny blok w bibliotece, który realnie zarabia na wynik rozszerzony
 * w wyszukiwarce — dlatego to on dostarcza dane strukturalne FAQPage.
 */
class FaqBlock extends Block
{
    public function type(): string
    {
        return 'faq';
    }

    public function label(): string
    {
        return 'Pytania i odpowiedzi';
    }

    public function icon(): Heroicon
    {
        return Heroicon::OutlinedQuestionMarkCircle;
    }

    public function group(): string
    {
        return 'Bloki uniwersalne';
    }

    public function schema(): array
    {
        return [
            TextInput::make('heading')
                ->label('Nagłówek')
                ->required()
                ->maxLength(140)
                ->columnSpanFull(),

            Repeater::make('items')
                ->label('Pytania')
                ->addActionLabel('Dodaj pytanie')
                ->itemLabel(fn (array $state): ?string => $state['question'] ?? null)
                ->collapsible()
                ->collapsed()
                ->reorderableWithDragAndDrop()
                ->minItems(1)
                ->defaultItems(1)
                ->schema([
                    TextInput::make('question')
                        ->label('Pytanie')
                        ->required()
                        ->maxLength(200),

                    LimitedRichEditor::make('answer', 'Odpowiedź'),
                ])
                ->columnSpanFull(),
        ];
    }

    public function itemLabel(array $state): ?string
    {
        return $state['heading'] ?? null;
    }

    public function data(BlockData $data, BlockContext $context): array
    {
        return [
            'heading' => $data->string('heading'),
            'items' => $data->items('items')
                ->map(fn (BlockData $item): array => [
                    'question' => $item->string('question'),
                    'answer' => $item->richText('answer'),
                ])
                ->filter(fn (array $item): bool => $item['question'] !== '')
                ->values(),
            'level' => $context->headingLevel(),
            'questionLevel' => $context->subHeadingLevel(),
        ];
    }

    /**
     * FAQPage dla wyszukiwarki.
     *
     * Odpowiedź idzie jako czysty tekst — Google oczekuje tu treści,
     * nie znaczników, a nasz RichEditor i tak zapisuje strukturę,
     * więc konwersja jest bezstratna.
     */
    public function schemaOrg(BlockData $data, BlockContext $context): ?array
    {
        $questions = $data->items('items')
            ->map(fn (BlockData $item): array => [
                'question' => $item->string('question'),
                'answer' => $item->richTextPlain('answer'),
            ])
            ->filter(fn (array $item): bool => $item['question'] !== '' && filled($item['answer']))
            ->map(fn (array $item): array => [
                '@type' => 'Question',
                'name' => $item['question'],
                'acceptedAnswer' => [
                    '@type' => 'Answer',
                    'text' => $item['answer'],
                ],
            ])
            ->values()
            ->all();

        // Pusty FAQPage to sygnał dla Google, że coś jest nie tak —
        // lepiej nie wystawiać go wcale.
        if ($questions === []) {
            return null;
        }

        return [
            '@type' => 'FAQPage',
            'mainEntity' => $questions,
        ];
    }
}
