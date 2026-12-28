<?php

namespace App\Filament\Pages;

use App\Jobs\RunAssistantTurnJob;
use App\Models\Abbonamento;
use App\Models\AssistantMessage;
use App\Models\AssistantThread;
use App\Models\BankTransaction;
use App\Models\PassiveInvoice;
use App\Services\Abbonamenti\SegnaAbbonamento;
use App\Services\Ai\AiUsageRecorder;
use App\Services\Reconciliation\MovementActions;
use App\Services\Reconciliation\MovementReconciler;
use BackedEnum;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Livewire\Attributes\Locked;
use Throwable;

/**
 * Assistente AI (chat con Claude, con strumenti): legge movimenti e fatture e
 * propone riconciliazioni che l'utente conferma. Solo admin. Il turno gira in
 * modo sincrono nell'azione send() (nessun worker richiesto).
 */
class AssistenteAi extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedSparkles;

    protected static ?string $title = 'Assistente AI';

    protected static ?string $navigationLabel = 'Assistente AI';

    protected static ?int $navigationSort = -9;

    protected string $view = 'filament.pages.assistente-ai';

    /**
     * Conversazione aperta. La decide il server (mount, openThread, send) e mai
     * il payload: senza #[Locked] bastava un update su /livewire/update con un
     * id qualsiasi per leggere e scrivere la chat di un altro utente.
     */
    #[Locked]
    public ?int $threadId = null;

    public string $draft = '';

    /**
     * Chi lavora sulla contabilità (admin e controller) e il commercialista (accountant, in
     * sola lettura). I clienti no: vedono solo le proprie cose e la chat legge
     * tutti i conti dell'azienda.
     *
     * Ogni conversazione appartiene a chi l'ha scritta (i thread sono filtrati
     * per user_id), quindi aprire la pagina a più persone non espone a nessuno
     * le chat degli altri.
     */
    public static function canAccess(): bool
    {
        $user = auth()->user();

        return $user !== null && ($user->canManageFinance() || $user->isAccountant());
    }

    /**
     * Chi può eseguire azioni (confermare riconciliazioni): chi le fa anche a
     * mano dall'interfaccia, cioè admin e controller.
     */
    private function canReconcile(): bool
    {
        return (bool) auth()->user()?->canManageFinance();
    }

    public function mount(): void
    {
        $this->threadId = $this->ownThreads()->latest('id')->value('id');
    }

    /** Thread dell'utente collegato: l'unico insieme da cui si può pescare. */
    private function ownThreads(): Builder
    {
        return AssistantThread::where('user_id', auth()->id());
    }

    /** @return Collection<int, AssistantThread> */
    public function getThreadsProperty(): Collection
    {
        return $this->ownThreads()->latest('id')->limit(30)->get();
    }

    /** Costo AI totale del mese (USD), tutte le funzioni AI incluse. */
    public function getMonthlyCostProperty(): float
    {
        return app(AiUsageRecorder::class)->monthlyCost();
    }

    /** @return Collection<int, AssistantMessage> */
    public function getMessagesProperty(): Collection
    {
        if ($this->threadId === null) {
            return collect();
        }

        // Il filtro sul proprietario si rifà anche qui: la proprietà è bloccata,
        // ma un id sbagliato può arrivare comunque da un'azione futura.
        return AssistantMessage::where('assistant_thread_id', $this->threadId)
            ->whereIn('assistant_thread_id', $this->ownThreads()->select('id'))
            ->orderBy('id')
            ->get();
    }

    public function newChat(): void
    {
        $this->threadId = null;
        $this->draft = '';
    }

    public function openThread(int $id): void
    {
        // L'elenco mostra solo i thread propri: un id altrui qui è manomissione.
        abort_unless($this->ownThreads()->whereKey($id)->exists(), 403);

        $this->threadId = $id;
    }

    public function send(): void
    {
        $text = trim($this->draft);
        if ($text === '') {
            return;
        }

        $thread = $this->threadId
            ? $this->ownThreads()->find($this->threadId)
            : AssistantThread::create([
                'user_id' => auth()->id(),
                'title' => Str::limit($text, 40),
                'model' => (string) config('services.anthropic.model', 'claude-opus-5-6'),
            ]);

        if ($thread === null) {
            return;
        }
        $this->threadId = $thread->id;

        AssistantMessage::create([
            'assistant_thread_id' => $thread->id,
            'role' => 'user',
            'content' => $text,
            'status' => 'done',
        ]);

        $this->draft = '';

        // Il turno va in coda: dentro la richiesta web un turno lungo sfondava
        // il timeout e la pagina restava appesa. Il segnaposto 'pending' è
        // quello che l'utente vede girare, ed è la riga che il job riempirà.
        $placeholder = AssistantMessage::create([
            'assistant_thread_id' => $thread->id,
            'role' => 'assistant',
            'content' => '',
            'status' => 'pending',
        ]);

        RunAssistantTurnJob::dispatch($thread->id, $placeholder->id);
    }

    /**
     * Oltre questo tempo una risposta in lavorazione si considera persa. È il
     * timeout del job (10 minuti) più un margine: se il worker non gira, o è
     * stato riavviato a metà turno, nessuno scriverebbe mai quel segnaposto.
     */
    private const ATTESA_MASSIMA_MINUTI = 12;

    /** @return Builder<AssistantMessage> */
    private function pendingReplies(): Builder
    {
        return AssistantMessage::where('assistant_thread_id', $this->threadId)
            ->whereIn('assistant_thread_id', $this->ownThreads()->select('id'))
            ->where('status', 'pending');
    }

    /**
     * True finché c'è una risposta in lavorazione: guida il polling nella view,
     * che così smette da sé appena il job ha scritto.
     */
    public function getAwaitingReplyProperty(): bool
    {
        return $this->threadId !== null && $this->pendingReplies()->exists();
    }

    /**
     * Interrogata in polling mentre si aspetta. Il lavoro vero lo fa il job: qui
     * si chiude solo l'attesa che non può più arrivare a destinazione, perché una
     * pagina che gira a vuoto in silenzio è peggio di un errore scritto.
     */
    public function checkReply(): void
    {
        if ($this->threadId === null) {
            return;
        }

        $this->pendingReplies()
            ->where('created_at', '<', now()->subMinutes(self::ATTESA_MASSIMA_MINUTI))
            ->update([
                'content' => 'Non sono riuscito a rispondere: la richiesta è rimasta in sospeso troppo a lungo. Riprova.',
                'status' => 'failed',
            ]);
    }

    /**
     * Messaggio della conversazione aperta, che dev'essere dell'utente collegato:
     * le proposte si confermano solo dentro la propria chat.
     */
    private function ownMessage(int $messageId): ?AssistantMessage
    {
        if ($this->threadId === null) {
            return null;
        }

        return AssistantMessage::whereKey($messageId)
            ->where('assistant_thread_id', $this->threadId)
            ->whereIn('assistant_thread_id', $this->ownThreads()->select('id'))
            ->first();
    }

    public function confirmProposal(int $messageId, string $actionId): void
    {
        if (! $this->canReconcile()) {
            return;
        }

        $message = $this->ownMessage($messageId);
        if ($message === null) {
            return;
        }

        $actions = $message->actions ?? [];
        $idx = collect($actions)->search(fn (array $a): bool => ($a['id'] ?? null) === $actionId);
        if ($idx === false || ($actions[$idx]['status'] ?? null) !== 'pending') {
            return;
        }

        $action = $actions[$idx];

        $apply = function (string $title, ?string $body = null) use (&$actions, $idx, $message): void {
            $actions[$idx]['status'] = 'applied';
            $actions[$idx]['applied_at'] = now()->toDateTimeString();
            $message->actions = $actions;
            $message->save();
            Notification::make()->success()->title($title)->body($body)->send();
        };
        $void = function (string $title, string $body) use (&$actions, $idx, $message): void {
            $actions[$idx]['status'] = 'cancelled';
            $message->actions = $actions;
            $message->save();
            Notification::make()->warning()->title($title)->body($body)->send();
        };

        try {
            // Giroconto / partita di giro: collega tutti i movimenti del gruppo.
            if (($action['type'] ?? '') === 'transfer') {
                $tx = BankTransaction::find($action['movement_id'] ?? 0);
                // Compatibile sia col nuovo twin_ids (array) sia col vecchio twin_id.
                $twinIds = $action['twin_ids'] ?? array_filter([$action['twin_id'] ?? null]);
                $twins = BankTransaction::whereIn('id', $twinIds)->get();

                if ($tx === null || $twins->count() !== count($twinIds) || $twins->isEmpty()) {
                    Notification::make()->danger()->title('Movimento non trovato')->send();

                    return;
                }

                $members = $twins->prepend($tx);
                if ($members->contains(fn (BankTransaction $m): bool => $m->isTransfer() || $m->reconciled)) {
                    $void('Non più applicabile', 'Uno dei movimenti risulta già riconciliato o in una partita di giro.');

                    return;
                }

                app(MovementActions::class)->markAsTransferGroup($members);
                $apply($members->count() > 2 ? 'Segnato come partita di giro' : 'Segnato come giroconto');

                return;
            }

            // Abbonamento: la spesa (movimento o fattura passiva) è l'addebito di
            // un abbonamento trimestrale/annuale. Stesso servizio dell'azione del
            // pannello, con i dati riletti dal documento e non dalla proposta.
            if (($action['type'] ?? '') === 'subscription') {
                $source = isset($action['passive_invoice_id'])
                    ? PassiveInvoice::find($action['passive_invoice_id'])
                    : BankTransaction::find($action['movement_id'] ?? 0);
                if ($source === null) {
                    $void('Non più applicabile', 'La spesa indicata non esiste più.');

                    return;
                }
                $existingId = filled($action['existing_id'] ?? null) ? (int) $action['existing_id'] : null;
                if ($existingId !== null && ! Abbonamento::whereKey($existingId)->exists()) {
                    $void('Non più applicabile', "L'abbonamento indicato non esiste più.");

                    return;
                }
                $abbonamento = app(SegnaAbbonamento::class)->segna(
                    (string) ($action['name'] ?? 'Abbonamento'),
                    (string) ($action['cadence'] ?? ''),
                    $source instanceof PassiveInvoice ? $source->document_date : $source->booked_at,
                    isset($action['amount']) ? (float) $action['amount'] : null,
                    $source instanceof PassiveInvoice ? $source->supplier_id : null,
                    $existingId,
                );
                $apply('Segnato come abbonamento', 'Prossimo rinnovo: '.$abbonamento->next_renewal_on->format('d/m/Y').'.');

                return;
            }

            $tx = BankTransaction::find($action['movement_id'] ?? 0);
            if ($tx === null) {
                Notification::make()->danger()->title('Movimento non trovato')->send();

                return;
            }

            // Costo: crea il costo dal movimento e lo riconcilia.
            if (($action['type'] ?? '') === 'cost') {
                if ($tx->direction !== BankTransaction::DIRECTION_OUT || $tx->isTransfer()) {
                    $void('Non applicabile', 'Il movimento non è più un\'uscita valida per un costo.');

                    return;
                }
                if ($tx->unreconciledAmount() <= 0.01) {
                    $void('Già riconciliato', 'Nel frattempo il movimento risulta già riconciliato.');

                    return;
                }
                app(MovementActions::class)->markAsCost(
                    $tx,
                    (string) ($action['description'] ?? ''),
                    $action['category'] ?? null,
                    null,
                    (float) ($action['amount'] ?? $tx->unreconciledAmount()),
                );
                $apply('Costo creato e riconciliato', $action['category'] ? 'Categoria: '.$action['category'] : null);

                return;
            }

            // Riconciliazione verso documenti (default).
            if ($tx->unreconciledAmount() <= 0.01) {
                $void('Movimento già riconciliato', 'Nel frattempo il movimento risulta già riconciliato: proposta annullata.');

                return;
            }
            $outcome = app(MovementReconciler::class)->reconcile($tx, $action['targets'] ?? []);
            if ($outcome['attached'] === 0) {
                $void('Niente da riconciliare', ($outcome['skipped'] ?? []) !== []
                    ? 'I documenti indicati sono di un altro emittente rispetto al conto del movimento.'
                    : 'I documenti indicati risultano già riconciliati o pagati.');

                return;
            }
            $apply('Riconciliazione applicata', "Agganciati {$outcome['attached']} documenti.".($outcome['remaining'] > 0.01 ? ' Residuo € '.number_format($outcome['remaining'], 2, ',', '.') : ''));
        } catch (Throwable $e) {
            Notification::make()->danger()->title('Azione non riuscita')->body($e->getMessage())->send();
        }
    }

    public function cancelProposal(int $messageId, string $actionId): void
    {
        $message = $this->ownMessage($messageId);
        if ($message === null) {
            return;
        }

        $actions = $message->actions ?? [];
        $idx = collect($actions)->search(fn (array $a): bool => ($a['id'] ?? null) === $actionId);
        if ($idx === false || ($actions[$idx]['status'] ?? null) !== 'pending') {
            return;
        }

        $actions[$idx]['status'] = 'cancelled';
        $message->actions = $actions;
        $message->save();
    }
}
