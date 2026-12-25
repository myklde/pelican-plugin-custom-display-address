<?php

namespace CustomDisplayAddress\Providers;

use App\Enums\TabPosition;
use App\Filament\Admin\Resources\Nodes\Pages\EditNode;
use App\Filament\Server\Components\SmallStatBlock;
use App\Models\Node;
use App\Models\Server;
use App\Models\User;
use CustomDisplayAddress\Rules\ValidDisplayHostname;
use CustomDisplayAddress\Services\DisplayAddressService;
use CustomDisplayAddress\Support\DisplayHostname;
use Filament\Facades\Filament;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Tabs\Tab;
use Illuminate\Support\ServiceProvider;
use Throwable;

class DisplayAddressServiceProvider extends ServiceProvider
{
    public function boot(): void
    {
        $this->registerAdministratorSettings();
        $this->registerConsoleAddressDisplay();
    }

    private function registerAdministratorSettings(): void
    {
        if (
            ! class_exists(EditNode::class)
            || ! class_exists(Tab::class)
            || ! enum_exists(TabPosition::class)
        ) {
            return;
        }

        EditNode::registerCustomTabs(
            TabPosition::After,
            Tab::make('display_address')
                ->label('Display Address')
                ->icon('tabler-globe')
                ->schema([
                    Section::make('Node Display Address')
                        ->description('Sets the display hostname for all servers assigned to this node. This only changes the address shown in the server console. It does not modify or overwrite the server\'s actual connection address or network configuration.')
                        ->schema([
                            TextInput::make('custom_display_hostname')
                                ->label('Custom Display Hostname')
                                ->placeholder('shown.server.address')
                                ->maxLength(DisplayHostname::MAX_LENGTH)
                                ->rule(new ValidDisplayHostname())
                                ->dehydrated(false)
                                ->formatStateUsing(fn (Node $record): ?string => app(DisplayAddressService::class)->nodeHostname($record))
                                ->helperText('This hostname is displayed to users in their server console. Leave empty to inherit the global default.')
                                ->saveRelationshipsUsing(function (Node $record, TextInput $component): void {
                                    $user = auth()->user();

                                    abort_unless($user instanceof User, 403);

                                    app(DisplayAddressService::class)->setNode($user, $record, $component->getState());
                                })
                                ->saveRelationshipsWhenHidden(),
                        ]),
                ])
        );
    }

    private function registerConsoleAddressDisplay(): void
    {
        if (! class_exists(SmallStatBlock::class)) {
            return;
        }

        SmallStatBlock::configureUsing(function (SmallStatBlock $stat): void {
            try {
                $label = $stat->getLabel();

                if (! is_string($label) || $label !== trans('server/console.labels.address')) {
                    return;
                }

                $server = Filament::getTenant();

                if (! $server instanceof Server) {
                    return;
                }

                $displayAddress = app(DisplayAddressService::class)->displayAddressFor($server);

                if ($displayAddress !== null) {
                    $stat->value($displayAddress);
                }
            } catch (Throwable $exception) {
                report($exception);
            }
        });
    }
}
