<?php

use App\Models\Client;
use App\Models\Contratto;
use App\Models\Emittente;
use Tests\TestCase;

/*
|--------------------------------------------------------------------------
| Test Case
|--------------------------------------------------------------------------
|
| The closure you provide to your test functions is always bound to a specific PHPUnit test
| case class. By default, that class is "PHPUnit\Framework\TestCase". Of course, you may
| need to change it using the "pest()" function to bind a different classes or traits.
|
*/

pest()->extend(TestCase::class)
 // ->use(Illuminate\Foundation\Testing\RefreshDatabase::class)
    ->in('Feature');

/*
|--------------------------------------------------------------------------
| Expectations
|--------------------------------------------------------------------------
|
| When you're writing tests, you often need to check that values meet certain conditions. The
| "expect()" function gives you access to a set of "expectations" methods that you can use
| to assert different things. Of course, you may extend the Expectation API at any time.
|
*/

expect()->extend('toBeOne', function () {
    return $this->toBe(1);
});

/*
|--------------------------------------------------------------------------
| Functions
|--------------------------------------------------------------------------
|
| While Pest is very powerful out-of-the-box, you may have some testing code specific to your
| project that you don't want to repeat in every file. Here you can also expose helpers as
| global functions to help you to reduce the number of lines of code in your test files.
|
*/

/** G8 Labs: l'emittente principale, creato dalla migrazione. */
function emittenteSocieta(): Emittente
{
    return Emittente::principale();
}

/** La P.IVA personale di Giorgio, creata dalla migrazione. */
function emittentePiva(): Emittente
{
    return Emittente::where('chiave', 'giorgio')->firstOrFail();
}

/**
 * Cliente con un contratto periodico in corso. Accetta gli stessi campi che un
 * tempo stavano sul cliente (billing_model, billing_period_months, …): quelli
 * di fatturazione finiscono sul contratto, gli altri sul cliente.
 */
function clienteFatturabile(array $attrs, string $dal = '2020-01-01'): Client
{
    $campiContratto = [
        'billing_model', 'billing_timing', 'reconcile_previous_period', 'forfait_amount', 'forfait_lines',
        'default_hourly_rate', 'hours_per_day', 'daily_rate', 'minimum_hours_per_month',
        'monthly_extra_amount', 'monthly_extra_label',
    ];

    $contratto = array_intersect_key($attrs, array_flip($campiContratto));
    $mesi = (int) ($attrs['billing_period_months'] ?? 1);
    unset($attrs['billing_period_months']);

    $client = Client::create(array_diff_key($attrs, array_flip($campiContratto)));

    Contratto::create($contratto + [
        'client_id' => $client->id,
        'title' => 'Contratto di prova',
        'starts_on' => $dal,
        'period_months' => $mesi,
        'billing_model' => Client::MODEL_HOURLY,
        'billing_timing' => Client::TIMING_ARREARS,
    ]);

    return $client->fresh();
}
