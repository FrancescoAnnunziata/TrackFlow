<?php

namespace App\Filament\Pages\Auth;

use DanHarrin\LivewireRateLimiting\Exceptions\TooManyRequestsException;
use Filament\Auth\Pages\PasswordReset\RequestPasswordReset as BaseRequestPasswordReset;
use Filament\Notifications\Notification;
use Filament\Support\Components\Attributes\Exposed;

/**
 * Il limite di Filament è 2 richieste al minuto per IP: tiene a bada le raffiche
 * ma non un bot lento, che così arriva a quasi 3.000 tentativi al giorno, e ogni
 * indirizzo valido è una mail spedita. Qui si aggiunge il tetto sull'ora.
 */
class RequestPasswordReset extends BaseRequestPasswordReset
{
    private const HOURLY_ATTEMPTS = 10;

    #[Exposed]
    public function request(): void
    {
        try {
            $this->rateLimit(self::HOURLY_ATTEMPTS, 3600, 'requestHourly');
        } catch (TooManyRequestsException $exception) {
            Notification::make()
                ->title('Troppe richieste')
                ->body('Riprova tra '.$exception->minutesUntilAvailable.' minuti.')
                ->danger()
                ->send();

            return;
        }

        parent::request();
    }
}
