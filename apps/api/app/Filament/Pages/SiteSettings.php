<?php

namespace App\Filament\Pages;

use App\Models\Setting;
use BackedEnum;
use Filament\Actions\Action;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Pages\Page;
use Filament\Schemas\Components\Actions;
use Filament\Schemas\Components\EmbeddedSchema;
use Filament\Schemas\Components\Form;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs;
use Filament\Schemas\Components\Tabs\Tab;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Facades\DB;

/**
 * Contact channels, social links and the homepage statistics: the settings
 * the API serves at /api/v1/settings. Saving one revalidates the site.
 *
 * @property-read Schema $form
 */
class SiteSettings extends Page
{
    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedCog6Tooth;

    protected static string|\UnitEnum|null $navigationGroup = 'Administration';

    protected static ?int $navigationSort = 1;

    protected static ?string $navigationLabel = 'Site settings';

    protected static ?string $title = 'Site settings';

    protected static ?string $slug = 'settings';

    /** @var array<string, mixed>|null */
    public ?array $data = [];

    public static function canAccess(): bool
    {
        return auth()->user()?->can('settings.view') ?? false;
    }

    public function mount(): void
    {
        $this->form->fill([
            'contact' => Setting::get('contact', []),
            'socials' => Setting::get('socials', []),
            'club_stats' => Setting::get('club_stats', []),
        ]);
    }

    public function form(Schema $schema): Schema
    {
        return $schema
            ->statePath('data')
            ->disabled(fn () => ! auth()->user()?->can('settings.edit'))
            ->components([
                Tabs::make()->persistTabInQueryString()->columnSpanFull()->tabs([
                    Tab::make('Contact')->icon(Heroicon::OutlinedEnvelope)->schema([
                        Section::make('How people reach the club')
                            ->description('Shown in the footer, on the Contact page and in every form\'s reply.')
                            ->statePath('contact')
                            ->columns(2)
                            ->schema([
                                TextInput::make('general')->label('General email')->email()->required(),
                                TextInput::make('phone')->label('Phone')->tel()->required()->maxLength(30),
                                TextInput::make('partnerships')->label('Partnerships email')->email(),
                                TextInput::make('media')->label('Media email')->email(),
                                TextInput::make('players')->label('Trials and joining email')->email(),
                                TextInput::make('whatsapp')->label('WhatsApp number')->tel()->maxLength(30)
                                    ->helperText('International format, e.g. +256 7xx xxx xxx.'),
                                TextInput::make('address')->label('Address')->required()->maxLength(200)->columnSpanFull(),
                            ]),
                    ]),

                    Tab::make('Social media')->icon(Heroicon::OutlinedShare)->schema([
                        Repeater::make('socials')
                            ->hiddenLabel()
                            ->schema([
                                Select::make('label')
                                    ->label('Network')
                                    ->options(array_combine(
                                        $n = ['Instagram', 'Facebook', 'TikTok', 'YouTube', 'X', 'LinkedIn', 'WhatsApp'],
                                        $n,
                                    ))
                                    ->required()
                                    ->native(false),
                                TextInput::make('handle')->label('Name or handle')->required()->maxLength(80),
                                TextInput::make('href')->label('Link')->url()->maxLength(255)
                                    ->helperText('Leave empty to hide the link until the account exists.'),
                            ])
                            ->columns(3)
                            ->reorderable()
                            ->itemLabel(fn (array $state) => $state['label'] ?? null)
                            ->addActionLabel('Add a network'),
                    ]),

                    Tab::make('Homepage figures')->icon(Heroicon::OutlinedChartBar)->schema([
                        Repeater::make('club_stats')
                            ->hiddenLabel()
                            ->helperText('Only publish figures the club can stand behind.')
                            ->schema([
                                TextInput::make('value')->integer()->required(),
                                TextInput::make('suffix')->placeholder('e.g. +')->maxLength(3),
                                TextInput::make('label')->required()->maxLength(40),
                                Select::make('format')
                                    ->options(['number' => 'Number (1,000)', 'plain' => 'Plain (2024)'])
                                    ->default('number')
                                    ->native(false),
                            ])
                            ->columns(4)
                            ->reorderable()
                            ->maxItems(4)
                            ->itemLabel(fn (array $state) => $state['label'] ?? null)
                            ->addActionLabel('Add a figure'),
                    ]),
                ]),
            ]);
    }

    public function content(Schema $schema): Schema
    {
        return $schema->components([
            Form::make([EmbeddedSchema::make('form')])
                ->id('form')
                ->livewireSubmitHandler('save')
                ->footer([
                    Actions::make([
                        Action::make('save')->label('Save settings')->submit('save')->keyBindings(['mod+s'])
                            ->visible(fn () => auth()->user()?->can('settings.edit')),
                    ])->sticky(),
                ]),
        ]);
    }

    public function save(): void
    {
        abort_unless(auth()->user()?->can('settings.edit'), 403);

        $data = $this->form->getState();

        DB::transaction(function () use ($data) {
            Setting::put('contact', array_filter($data['contact'] ?? [], fn ($v) => filled($v)), 'contact');
            Setting::put('socials', array_values($data['socials'] ?? []), 'contact');
            Setting::put('club_stats', array_values($data['club_stats'] ?? []), 'homepage');
        });

        Notification::make()->title('Settings saved')->body('The website updates within a minute.')->success()->send();
    }
}
