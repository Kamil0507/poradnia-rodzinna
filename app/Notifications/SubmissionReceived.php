<?php

declare(strict_types=1);

namespace App\Notifications;

use App\Cms\Forms\Submission;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;

/**
 * Powiadomienie o nowym zgłoszeniu z formularza.
 *
 * Kolejkowane: wysyłka maila nie może opóźniać odpowiedzi dla odwiedzającego
 * ani jej wywrócić. Zgłoszenie jest już wtedy zapisane w bazie.
 */
final class SubmissionReceived extends Notification implements ShouldQueue
{
    use Queueable;

    public function __construct(
        private readonly Submission $submission,
    ) {}

    /** @return array<int, string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function toMail(object $notifiable): MailMessage
    {
        $submission = $this->submission;

        return (new MailMessage)
            ->subject('Nowa wiadomość z formularza: '.$submission->name)
            // Odpowiedź z klienta pocztowego trafia prosto do nadawcy.
            ->replyTo($submission->email, $submission->name)
            ->greeting('Nowe zgłoszenie z formularza kontaktowego')
            ->line('**Od:** '.$submission->name.' ('.$submission->email.')')
            ->when(
                filled($submission->phone),
                fn (MailMessage $mail): MailMessage => $mail->line('**Telefon:** '.$submission->phone),
            )
            ->when(
                $submission->page !== null,
                fn (MailMessage $mail): MailMessage => $mail->line('**Strona:** '.$submission->page->url()),
            )
            ->line('**Wiadomość:**')
            ->line($submission->message)
            ->salutation('— '.config('app.name'));
    }
}
