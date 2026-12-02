<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * Le condizioni con cui «Genera fattura» calcola le righe passano dal cliente
 * al contratto. Ai contratti periodici già registrati si copia la
 * configurazione attuale del loro cliente.
 *
 * Le colonne sul cliente restano per ora nel database, non più usate dal
 * codice: si tolgono con una migrazione successiva, quando i contratti sono
 * verificati.
 */
return new class extends Migration
{
    /** @var array<int, string> */
    private const CAMPI = [
        'billing_model',
        'reconcile_previous_period',
        'forfait_amount',
        'forfait_lines',
        'default_hourly_rate',
        'hours_per_day',
        'daily_rate',
        'minimum_hours_per_month',
        'monthly_extra_amount',
        'monthly_extra_label',
        'consulting_label',
    ];

    public function up(): void
    {
        Schema::table('contratti', function (Blueprint $table) {
            $table->string('billing_model', 10)->nullable()->after('billing_timing');
            $table->boolean('reconcile_previous_period')->default(false)->after('billing_model');
            $table->decimal('forfait_amount', 10, 2)->nullable()->after('reconcile_previous_period');
            $table->json('forfait_lines')->nullable()->after('forfait_amount');
            $table->decimal('default_hourly_rate', 10, 2)->nullable()->after('forfait_lines');
            $table->decimal('hours_per_day', 4, 1)->nullable()->after('default_hourly_rate');
            $table->decimal('daily_rate', 10, 2)->nullable()->after('hours_per_day');
            $table->decimal('minimum_hours_per_month', 8, 2)->nullable()->after('daily_rate');
            $table->decimal('monthly_extra_amount', 10, 2)->nullable()->after('minimum_hours_per_month');
            $table->string('monthly_extra_label')->nullable()->after('monthly_extra_amount');
            $table->string('consulting_label')->nullable()->after('monthly_extra_label');
        });

        $contratti = DB::table('contratti')->whereNotNull('period_months')->whereNull('billing_model')->get(['id', 'client_id']);

        foreach ($contratti as $contratto) {
            $cliente = DB::table('clients')->where('id', $contratto->client_id)->first(self::CAMPI);

            if ($cliente === null) {
                continue;
            }

            DB::table('contratti')->where('id', $contratto->id)->update(array_merge(
                (array) $cliente,
                ['billing_model' => $cliente->billing_model ?: 'hourly', 'reconcile_previous_period' => (bool) $cliente->reconcile_previous_period],
            ));
        }
    }

    public function down(): void
    {
        Schema::table('contratti', function (Blueprint $table) {
            $table->dropColumn(self::CAMPI);
        });
    }
};
