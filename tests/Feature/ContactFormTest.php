<?php

declare(strict_types=1);

namespace Tests\Feature;

use App\Cms\Forms\Submission;
use App\Cms\Pages\Page;
use App\Cms\Pages\PageStatus;
use App\Notifications\SubmissionReceived;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Support\Facades\Notification;
use Tests\TestCase;

/**
 * Formularz kontaktowy: od wyświetlenia bloku po zgłoszenie w panelu.
 */
final class ContactFormTest extends TestCase
{
    use RefreshDatabase;

    public function test_blok_renderuje_formularz_z_etykietami(): void
    {
        $page = $this->pageWithForm();

        $html = $this->get('/'.$page->slug)->assertOk()->getContent();

        $this->assertStringContainsString('<label for="contact-name">', $html);
        $this->assertStringContainsString('<label for="contact-email">', $html);
        $this->assertStringContainsString('<label for="contact-message">', $html);
        $this->assertStringContainsString('name="form_started_at"', $html);
        $this->assertStringContainsString('name="website"', $html);
    }

    public function test_poprawne_zgloszenie_zapisuje_sie_i_wysyla_powiadomienie(): void
    {
        Notification::fake();

        $page = $this->pageWithForm();

        $this->post($this->url($page), $this->payload())
            ->assertRedirect($page->url().'#formularz-wynik')
            ->assertSessionHas('cms.contact.sent', true);

        $submission = Submission::query()->sole();

        $this->assertSame('Anna Kowalska', $submission->name);
        $this->assertSame('anna@example.com', $submission->email);
        $this->assertSame($page->id, $submission->page_id);
        $this->assertNull($submission->read_at);

        Notification::assertSentOnDemand(SubmissionReceived::class);
    }

    public function test_adresat_pochodzi_z_ustawien_bloku(): void
    {
        Notification::fake();

        $page = $this->pageWithForm(recipient: 'biuro@klient.example');

        $this->post($this->url($page), $this->payload());

        Notification::assertSentOnDemand(
            SubmissionReceived::class,
            fn (SubmissionReceived $notification, array $channels, object $notifiable): bool => $notifiable->routes['mail'] === 'biuro@klient.example',
        );
    }

    public function test_po_wyslaniu_strona_pokazuje_podziekowanie(): void
    {
        Notification::fake();

        $page = $this->pageWithForm();

        $this->post($this->url($page), $this->payload());

        $this->get('/'.$page->slug)
            ->assertOk()
            ->assertSee('Dziękujemy za wiadomość.')
            ->assertDontSee('<label for="contact-message">', escape: false);
    }

    public function test_braki_w_formularzu_sa_zglaszane(): void
    {
        Notification::fake();

        $page = $this->pageWithForm();

        $this->post($this->url($page), $this->payload(['name' => '', 'email' => 'to-nie-email', 'message' => 'krótka']))
            ->assertSessionHasErrors(['name', 'email', 'message']);

        $this->assertSame(0, Submission::query()->count());
        Notification::assertNothingSent();
    }

    public function test_podsumowanie_bledow_prowadzi_do_pol_z_bledem(): void
    {
        $page = $this->pageWithForm();

        $response = $this->from($page->url())
            ->followingRedirects()
            ->post($this->url($page), $this->payload(['name' => '', 'email' => 'to-nie-email']));

        $response->assertOk();
        $response->assertSee('<a href="#contact-name">', escape: false);
        $response->assertSee('<a href="#contact-email">', escape: false);
        $response->assertDontSee('<a href="#contact-message">', escape: false);
        $response->assertSee('aria-invalid="true" aria-describedby="contact-name-error"', escape: false);
    }

    public function test_blad_pola_ukrytego_nie_jest_odnosnikiem(): void
    {
        $page = $this->pageWithForm();

        $response = $this->from($page->url())
            ->followingRedirects()
            ->post($this->url($page), $this->payload(['form_started_at' => 'cokolwiek']));

        $response->assertOk();
        $response->assertSee('class="contact-form__errors"', escape: false);
        $response->assertDontSee('href="#contact-', escape: false);
        $response->assertDontSee('href="#form_started_at"', escape: false);
    }

    public function test_klauzula_rodo_opisuje_przycisk_wysylki(): void
    {
        $page = $this->pageWithForm(extra: [
            'privacy_note' => 'Dane wykorzystamy tylko do odpowiedzi.',
            'privacy_link' => ['type' => 'url', 'url' => '/polityka-prywatnosci', 'label' => 'Polityka prywatności'],
        ]);

        $response = $this->get('/'.$page->slug);

        $response->assertOk();
        $response->assertSee('id="contact-privacy"', escape: false);
        $response->assertSee('Dane wykorzystamy tylko do odpowiedzi.');
        $response->assertSee('href="/polityka-prywatnosci"', escape: false);
        $response->assertSee('aria-describedby="contact-privacy"', escape: false);
    }

    public function test_bez_klauzuli_przycisk_nie_wskazuje_w_proznie(): void
    {
        $page = $this->pageWithForm();

        $response = $this->get('/'.$page->slug);

        $response->assertOk();
        $response->assertDontSee('contact-privacy', escape: false);
    }

    /**
     * Przekierowanie na fragment przenosi fokus tylko wtedy, gdy element
     * o tym id istnieje i przyjmuje fokus (tabindex).
     */
    public function test_po_wyslaniu_fokus_trafia_na_podziekowanie(): void
    {
        Notification::fake();

        $page = $this->pageWithForm();

        $this->post($this->url($page), $this->payload())
            ->assertRedirect($page->url().'#formularz-wynik');

        $html = $this->get('/'.$page->slug)->assertOk()->getContent();

        $this->assertSame(1, preg_match('/<p[^>]*\bid="formularz-wynik"[^>]*>\s*Dziękujemy za wiadomość\.<\/p>/', $html, $match));
        $this->assertStringContainsString('tabindex="-1"', $match[0]);
    }

    public function test_wypelniona_pulapka_blokuje_zgloszenie(): void
    {
        Notification::fake();

        $page = $this->pageWithForm();

        // Pole jest ukryte przed człowiekiem — wypełnia je tylko bot.
        $this->post($this->url($page), $this->payload(['website' => 'https://spam.example']))
            ->assertSessionHasErrors('website');

        $this->assertSame(0, Submission::query()->count());
        Notification::assertNothingSent();
    }

    public function test_natychmiastowa_wysylka_jest_odrzucana(): void
    {
        Notification::fake();

        $page = $this->pageWithForm();

        $this->post($this->url($page), $this->payload([
            'form_started_at' => Crypt::encryptString((string) now()->getTimestamp()),
        ]))->assertSessionHasErrors('message');

        $this->assertSame(0, Submission::query()->count());
    }

    public function test_podrobiony_znacznik_czasu_jest_odrzucany(): void
    {
        $page = $this->pageWithForm();

        $this->post($this->url($page), $this->payload(['form_started_at' => 'cokolwiek']))
            ->assertSessionHasErrors('form_started_at');

        $this->assertSame(0, Submission::query()->count());
    }

    public function test_porzucony_formularz_wymaga_odswiezenia(): void
    {
        $page = $this->pageWithForm();

        $this->post($this->url($page), $this->payload([
            'form_started_at' => Crypt::encryptString((string) now()->subDay()->getTimestamp()),
        ]))->assertSessionHasErrors('form_started_at');
    }

    public function test_awaria_poczty_nie_gubi_zgloszenia(): void
    {
        $page = $this->pageWithForm();

        Notification::shouldReceive('route')->andThrow(new \RuntimeException('SMTP padł'));

        $this->post($this->url($page), $this->payload())
            ->assertSessionHas('cms.contact.sent', true);

        // Zgłoszenie jest w bazie mimo awarii wysyłki.
        $this->assertSame(1, Submission::query()->count());
    }

    public function test_limit_zgloszen_z_jednego_adresu(): void
    {
        Notification::fake();

        $page = $this->pageWithForm();
        $attempts = (int) config('cms.contact.throttle.attempts');

        for ($i = 0; $i < $attempts; $i++) {
            $this->post($this->url($page), $this->payload())->assertRedirect();
        }

        $this->post($this->url($page), $this->payload())->assertStatus(429);

        $this->assertSame($attempts, Submission::query()->count());
    }

    public function test_zgloszenie_mozna_oznaczyc_jako_przeczytane(): void
    {
        $submission = Submission::query()->create([
            'name' => 'Anna Kowalska',
            'email' => 'anna@example.com',
            'message' => 'Wiadomość testowa.',
        ]);

        $this->assertFalse($submission->isRead());

        $submission->markAsRead();

        $this->assertTrue($submission->fresh()->isRead());
        $this->assertSame(0, Submission::query()->unread()->count());
    }

    /** @return array<string, mixed> */
    private function payload(array $overrides = []): array
    {
        return [
            'name' => 'Anna Kowalska',
            'email' => 'anna@example.com',
            'phone' => '+48 123 456 789',
            'message' => 'Chciałabym poprosić o wycenę nowej strony dla naszej firmy.',
            'website' => '',
            'form_started_at' => Crypt::encryptString((string) now()->subMinute()->getTimestamp()),
            ...$overrides,
        ];
    }

    private function url(Page $page): string
    {
        return route('cms.contact.store', ['page' => $page]);
    }

    /** @param array<string, mixed> $extra */
    private function pageWithForm(?string $recipient = null, array $extra = []): Page
    {
        $content = [[
            'type' => 'contact-form',
            'data' => [
                'heading' => 'Napisz do nas',
                'lead' => 'Odpowiadamy szybko.',
                'button_label' => 'Wyślij wiadomość',
                'recipient' => $recipient,
                'success_message' => 'Dziękujemy za wiadomość.',
                ...$extra,
            ],
        ]];

        return Page::query()->create([
            'title' => 'Kontakt',
            'slug' => 'kontakt',
            'status' => PageStatus::Published,
            'published_at' => now()->subDay(),
            'content' => $content,
            'published_content' => $content,
        ]);
    }
}
