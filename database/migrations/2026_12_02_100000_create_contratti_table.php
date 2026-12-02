<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('contratti', function (Blueprint $table) {
            $table->id();
            $table->foreignId('client_id')->constrained()->cascadeOnDelete();
            $table->foreignId('emittente_id')->nullable()->constrained('emittenti')->nullOnDelete();
            $table->string('title');
            $table->date('signed_on')->nullable();
            $table->date('starts_on');
            // Vuota: a tempo indeterminato.
            $table->date('ends_on')->nullable();
            $table->boolean('tacit_renewal')->default(false);
            $table->unsignedSmallInteger('notice_days')->nullable();
            // Vuota: una tantum, nessuna fatturazione periodica da controllare.
            $table->unsignedTinyInteger('period_months')->nullable();
            $table->string('billing_timing', 10)->default('arrears');
            $table->unsignedSmallInteger('payment_days')->nullable();
            // [{description, kind, amount}]: le voci economiche del contratto.
            $table->json('services')->nullable();
            $table->text('notes')->nullable();
            $table->string('signed_pdf_path')->nullable();
            $table->timestamps();

            $table->index(['client_id', 'starts_on']);
        });

        // Una fattura può coprire più contratti dello stesso cliente (una voce
        // per contratto), e un contratto è coperto da molte fatture nel tempo.
        Schema::create('contratto_invoice', function (Blueprint $table) {
            $table->id();
            $table->foreignId('contratto_id')->constrained('contratti')->cascadeOnDelete();
            $table->foreignId('invoice_id')->constrained()->cascadeOnDelete();
            $table->timestamps();

            $table->unique(['contratto_id', 'invoice_id']);
        });

        Schema::table('quotes', function (Blueprint $table) {
            // Lavoro del preventivo finito: da qui in poi, senza fattura
            // collegata, il controllo mensile lo segnala da fatturare.
            $table->timestamp('completed_at')->nullable()->after('accepted_at');
        });
    }

    public function down(): void
    {
        Schema::table('quotes', function (Blueprint $table) {
            $table->dropColumn('completed_at');
        });
        Schema::dropIfExists('contratto_invoice');
        Schema::dropIfExists('contratti');
    }
};
