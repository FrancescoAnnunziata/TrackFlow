<?php

namespace App\Filament\Pages;

use App\Models\Impostazione;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\TagsInput;
use Filament\Forms\Concerns\InteractsWithForms;
use Filament\Forms\Contracts\HasForms;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Impostazioni che si cambiano dall'interfaccia invece che dal .env: per ora i
 * destinatari delle mail automatiche.
 */
class Impostazioni extends Page implements HasForms
{
    use InteractsWithForms;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBellAlert;

    protected static string|UnitEnum|null $navigationGroup = 'Impostazioni';

    protected static ?string $navigationLabel = 'Notifiche';

    protected static ?string $title = 'Notifiche';

    protected static ?string $slug = 'impostazioni/notifiche';

    protected string $view = 'filament.pages.impostazioni';

    /** @var array<string, mixed> */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->canManageFinance() ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'controllo_fatture' => Impostazione::get(Impostazione::DESTINATARI_CONTROLLO_FATTURE, []),
            'abbonamenti' => Impostazione::get(Impostazione::DESTINATARI_ABBONAMENTI, []),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Destinatari delle mail automatiche')
                    ->description('Scrivi un indirizzo e premi Invio per aggiungerlo. Le modifiche valgono dalla prossima mail.')
                    ->components([
                        TagsInput::make('controllo_fatture')
                            ->label('Controllo fatture di fine mese')
                            ->helperText('Ricevono, a mezzanotte dell\'ultimo giorno del mese, l\'elenco dei contratti da fatturare e dei preventivi completati senza fattura. Se vuoto, la mail va ai destinatari del promemoria abbonamenti.')
                            ->placeholder('nome@g8labs.it')
                            ->nestedRecursiveRules(['email']),
                        TagsInput::make('abbonamenti')
                            ->label('Promemoria rinnovo abbonamenti')
                            ->helperText('Ricevono la mail una settimana prima del rinnovo di un abbonamento fornitore.')
                            ->placeholder('nome@g8labs.it')
                            ->nestedRecursiveRules(['email']),
                    ]),
            ])
            ->statePath('data');
    }

    public function save(): void
    {
        $data = $this->form->getState();

        Impostazione::set(Impostazione::DESTINATARI_CONTROLLO_FATTURE, array_values($data['controllo_fatture'] ?? []));
        Impostazione::set(Impostazione::DESTINATARI_ABBONAMENTI, array_values($data['abbonamenti'] ?? []));

        Notification::make()->success()->title('Impostazioni salvate')->send();
    }

    protected function getHeaderActions(): array
    {
        return [
            Action::make('save')
                ->label('Salva')
                ->action('save'),
        ];
    }
}
