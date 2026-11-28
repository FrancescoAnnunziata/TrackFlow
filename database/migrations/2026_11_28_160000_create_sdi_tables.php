<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Fatturazione elettronica dalla P.IVA personale tramite A-Cube.
 *
 * - numerazioni: l'ultimo numero usato per emittente, anno e tipo. Con A-Cube
 *   il numero lo assegna TrackFlow, in transazione con la riga bloccata.
 * - trasmissioni: ogni invio di una fattura allo SdI. Una fattura scartata si
 *   corregge e si reinvia con lo stesso numero, quindi può averne più d'una.
 * - notifiche_sdi: le ricevute dello SdI (consegna, scarto, mancata consegna).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('numerazioni', function (Blueprint $table) {
            $table->id();
            $table->foreignId('emittente_id')->constrained('emittenti');
            $table->unsignedSmallInteger('anno');
            $table->string('tipo', 32);
            $table->unsignedInteger('ultimo_numero')->default(0);
            $table->timestamps();
            $table->unique(['emittente_id', 'anno', 'tipo']);
        });

        Schema::create('trasmissioni', function (Blueprint $table) {
            $table->id();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->string('canale', 32);
            $table->string('id_esterno')->nullable()->index();
            $table->string('stato', 32);
            $table->string('marking', 64)->nullable();
            $table->string('nome_file_sdi')->nullable();
            $table->timestamp('inviata_il')->nullable();
            $table->timestamp('ultimo_controllo')->nullable();
            $table->text('errore')->nullable();
            $table->timestamps();
        });

        Schema::create('notifiche_sdi', function (Blueprint $table) {
            $table->id();
            $table->foreignId('trasmissione_id')->constrained('trasmissioni')->cascadeOnDelete();
            $table->string('id_esterno')->unique();
            $table->string('tipo', 8);
            $table->timestamp('ricevuta_il')->nullable();
            $table->string('nome_file')->nullable();
            $table->json('contenuto')->nullable();
            $table->timestamps();
        });

        // Passive ricevute da A-Cube: l'id del documento lato A-Cube evita doppioni.
        Schema::table('passive_invoices', function (Blueprint $table) {
            $table->string('acube_uuid')->nullable()->unique()->after('emittente_id');
        });
    }

    public function down(): void
    {
        Schema::table('passive_invoices', function (Blueprint $table) {
            $table->dropUnique(['acube_uuid']);
            $table->dropColumn('acube_uuid');
        });
        Schema::dropIfExists('notifiche_sdi');
        Schema::dropIfExists('trasmissioni');
        Schema::dropIfExists('numerazioni');
    }
};
