<?php

use App\Http\Controllers\Api\OpenapiSdiWebhookController;
use App\Http\Controllers\Api\SubscriptionInvoiceController;
use App\Http\Middleware\VerifyBillingApiSignature;
use Illuminate\Support\Facades\Route;

/*
| API in ingresso. Un solo chiamante previsto (personal-ticketing) e un solo
| scopo: trasformare un abbonamento incassato in una fattura in bozza. Non
| c'è autenticazione a sessione né a utente — vale la firma HMAC del corpo
| (vedi VerifyBillingApiSignature), e ogni chiamata finisce in api_request_logs.
|
| L'endpoint NON parla con Fatture in Cloud: crea la bozza e si ferma. L'invio
| a FIC e al SDI resta un gesto manuale dal pannello.
|
| Documentazione per chi integra: docs/api-abbonamenti.md
*/
Route::middleware([VerifyBillingApiSignature::class, 'throttle:60,1'])
    ->prefix('billing')
    ->name('api.billing.')
    ->group(function (): void {
        Route::post('/subscription-invoices', SubscriptionInvoiceController::class)
            ->name('subscription-invoices.store');
    });

/*
| Webhook di Openapi (fatturazione elettronica della P.IVA personale): ricevute
| SdI e fatture ricevute. Si autentica col segreto nell'indirizzo, registrato
| su Openapi con `php artisan sdi:callback`.
*/
Route::post('/webhooks/openapi-sdi/{segreto}', OpenapiSdiWebhookController::class)
    ->middleware('throttle:120,1')
    ->name('api.webhooks.openapi-sdi');
