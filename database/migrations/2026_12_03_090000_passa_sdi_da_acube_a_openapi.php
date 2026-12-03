<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * La fatturazione elettronica della P.IVA personale passa da A-Cube a Openapi
 * (A-Cube non ha piani per una P.IVA forfettaria con pochi documenti). Il
 * canale cambia nome e l'identificativo delle passive diventa neutro.
 */
return new class extends Migration
{
    public function up(): void
    {
        foreach (['emittenti' => 'canale_invio', 'invoices' => 'canale', 'trasmissioni' => 'canale'] as $tabella => $colonna) {
            DB::table($tabella)->where($colonna, 'acube')->update([$colonna => 'openapi']);
        }

        Schema::table('passive_invoices', function (Blueprint $table) {
            $table->renameColumn('acube_uuid', 'sdi_uuid');
        });
    }

    public function down(): void
    {
        Schema::table('passive_invoices', function (Blueprint $table) {
            $table->renameColumn('sdi_uuid', 'acube_uuid');
        });

        foreach (['emittenti' => 'canale_invio', 'invoices' => 'canale', 'trasmissioni' => 'canale'] as $tabella => $colonna) {
            DB::table($tabella)->where($colonna, 'openapi')->update([$colonna => 'acube']);
        }
    }
};
