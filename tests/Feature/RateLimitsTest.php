<?php

use App\Filament\Pages\Auth\RequestPasswordReset;
use App\Models\Client;
use App\Models\Quote;
use App\Models\User;
use Filament\Auth\Notifications\ResetPassword;
use Filament\Facades\Filament;
use Filament\Notifications\Notification as FilamentNotification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Str;
use Livewire\Livewire;

uses(RefreshDatabase::class);

beforeEach(function () {
    Filament::setCurrentPanel('app');
    $this->withoutVite();
});

it('risponde 429 in italiano dopo 60 visite al minuto', function () {
    foreach (range(1, 60) as $visita) {
        $this->get('/login')->assertOk();
    }

    $this->get('/login')->assertStatus(429)->assertSee('Troppe richieste');
});

it('conta le visite per IP', function () {
    foreach (range(1, 60) as $visita) {
        $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.1'])->get('/login')->assertOk();
    }

    $this->withServerVariables(['REMOTE_ADDR' => '10.0.0.2'])->get('/login')->assertOk();
});

it('limita anche le pagine del pannello a chi non ha fatto l\'accesso', function () {
    foreach (range(1, 60) as $visita) {
        $this->get('/login')->assertOk();
    }

    $this->get('/password-reset/request')->assertStatus(429);
});

it('non frena chi ha fatto l\'accesso', function () {
    $this->actingAs(User::factory()->create());

    foreach (range(1, 70) as $visita) {
        $this->get(route('assets.lookup', 'inesistente'))->assertNotFound();
    }
});

it('ferma le richieste di reset dallo stesso IP entro l\'ora, anche lente', function () {
    Notification::fake();
    $utente = User::factory()->create();

    foreach (range(1, 10) as $richiesta) {
        Livewire::test(RequestPasswordReset::class)
            ->fillForm(['email' => Str::random(8).'@example.com'])
            ->call('request');

        // Oltre la finestra di Filament, così resta solo il tetto sull'ora.
        $this->travel(2)->minutes();
    }

    Livewire::test(RequestPasswordReset::class)
        ->fillForm(['email' => $utente->email])
        ->call('request');

    FilamentNotification::assertNotified('Troppe richieste');
    Notification::assertNothingSent();
});

it('conta anche i QR sconosciuti', function () {
    foreach (range(1, 60) as $visita) {
        $this->get(route('assets.lookup', 'inesistente'))->assertNotFound();
    }

    $this->get(route('assets.lookup', 'inesistente'))->assertStatus(429);
});

it('conta anche i link di preventivo non validi', function () {
    $preventivo = Quote::create([
        'user_id' => User::factory()->create()->id,
        'client_id' => Client::create(['name' => 'Acme SpA', 'vat_number' => 'IT01234567890'])->id,
        'number' => 'P2026-001',
        'issue_date' => now()->toDateString(),
        'description' => 'Migrazione server',
        'estimated_hours' => 10,
        'hourly_rate' => 50,
        'vat_rate' => 22,
        'status' => Quote::STATUS_SENT,
    ]);

    foreach (range(1, 60) as $visita) {
        $this->get(route('quote.document', $preventivo))->assertForbidden();
    }

    $this->get(route('quote.document', $preventivo))->assertStatus(429);
});

it('conta anche i link del calendario abbonamenti con firma non valida', function () {
    foreach (range(1, 60) as $visita) {
        $this->get('/abbonamenti/calendario.ics')->assertForbidden();
    }

    $this->get('/abbonamenti/calendario.ics')->assertStatus(429);
});

it('spedisce la mail di reset a chi la chiede', function () {
    Notification::fake();
    $utente = User::factory()->create();

    Livewire::test(RequestPasswordReset::class)
        ->fillForm(['email' => $utente->email])
        ->call('request')
        ->assertHasNoFormErrors();

    Notification::assertSentTo($utente, ResetPassword::class);
});

it('non limita il controllo di salute', function () {
    foreach (range(1, 70) as $visita) {
        $this->get('/up')->assertOk();
    }
});
