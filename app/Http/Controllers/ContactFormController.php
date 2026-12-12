<?php

declare(strict_types=1);

namespace App\Http\Controllers;

use App\Cms\Forms\Submission;
use App\Cms\Library\ContactFormBlock;
use App\Cms\Pages\Page;
use App\Cms\Settings\SettingsRepository;
use App\Http\Requests\StoreSubmissionRequest;
use App\Notifications\SubmissionReceived;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\Notification;
use Throwable;

/**
 * Odbiór zgłoszenia z formularza kontaktowego.
 *
 * Kolejność jest tu istotna: najpierw zapis do bazy, potem powiadomienie.
 * Gdy poczta odmówi współpracy, odwiedzający i tak dostaje podziękowanie,
 * a zgłoszenie czeka w panelu — lead nie ginie przez problem z SMTP.
 */
final class ContactFormController extends Controller
{
    public function __invoke(StoreSubmissionRequest $request, Page $page): RedirectResponse
    {
        $submission = Submission::query()->create([
            ...$request->safe()->only(['name', 'email', 'phone', 'message']),
            'page_id' => $page->getKey(),
            'ip' => $request->ip(),
        ]);

        $this->notifyRecipient($submission, $page);

        return redirect()
            ->to($page->url().'#'.ContactFormBlock::RESULT_ANCHOR)
            ->with('cms.contact.sent', true);
    }

    private function notifyRecipient(Submission $submission, Page $page): void
    {
        try {
            Notification::route('mail', $this->recipientFor($page))
                ->notify(new SubmissionReceived($submission));
        } catch (Throwable $exception) {
            // Zgłoszenie jest już zapisane — awaria poczty nie może
            // zepsuć odpowiedzi dla odwiedzającego.
            report($exception);
        }
    }

    /**
     * Adresat w kolejności: ustawienie bloku, adres z ustawień serwisu,
     * wartość z konfiguracji. Najbardziej szczegółowe wygrywa.
     */
    private function recipientFor(Page $page): string
    {
        foreach ($page->published_content ?? [] as $block) {
            if (($block['type'] ?? null) !== 'contact-form') {
                continue;
            }

            $recipient = trim((string) ($block['data']['recipient'] ?? ''));

            if ($recipient !== '') {
                return $recipient;
            }
        }

        return app(SettingsRepository::class)->current()->contactEmail
            ?? (string) config('cms.contact.recipient');
    }
}
