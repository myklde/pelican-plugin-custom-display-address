<?php

namespace CustomDisplayAddress;

use App\Contracts\Plugins\HasPluginSettings;
use App\Models\User;
use CustomDisplayAddress\Rules\ValidDisplayHostname;
use CustomDisplayAddress\Services\DisplayAddressService;
use CustomDisplayAddress\Support\DisplayHostname;
use Filament\Contracts\Plugin;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Panel;
use Filament\Schemas\Components\Section;

class CustomDisplayAddressPlugin implements HasPluginSettings, Plugin
{
    public function getId(): string
    {
        return 'custom-display-address';
    }

    public function register(Panel $panel): void
    {
        // UI and display extensions are registered in DisplayAddressServiceProvider.
    }

    public function boot(Panel $panel): void {}

    /** @return array<string, mixed> */
    public function getSettingsFormData(): array
    {
        return [
            'default_display_hostname' => app(DisplayAddressService::class)->globalHostname(),
        ];
    }

    /** @return array<int, Section> */
    public function getSettingsForm(): array
    {
        return [
            Section::make('Global Display Address')
                ->description('Default hostname displayed for servers when no node-specific hostname is configured.')
                ->schema([
                    TextInput::make('default_display_hostname')
                        ->label('Default Display Hostname')
                        ->placeholder('dyndns.example.com')
                        ->helperText('Leave empty to fall back to the original allocation address when no node hostname is configured.')
                        ->maxLength(DisplayHostname::MAX_LENGTH)
                        ->rule(new ValidDisplayHostname()),
                ]),
        ];
    }

    /** @param array<mixed, mixed> $data */
    public function saveSettings(array $data): void
    {
        $user = auth()->user();

        abort_unless($user instanceof User, 403);

        app(DisplayAddressService::class)->setGlobal($user, $data['default_display_hostname'] ?? null);

        Notification::make()
            ->title('Settings saved')
            ->success()
            ->send();
    }
}
