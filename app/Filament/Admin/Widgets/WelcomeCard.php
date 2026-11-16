<?php

namespace App\Filament\Admin\Widgets;

use App\Filament\Shared\Pages\Security;
use App\Models\User;
use Filament\Facades\Filament;
use Filament\Support\Components\Attributes\Unexposed;
use Filament\Widgets\Widget;

/**
 * Greeting for admin-panel members who do not manage accounts (the media and communication cell):
 * what their space will offer and where to keep their account in order.
 */
class WelcomeCard extends Widget
{
    protected static ?int $sort = 0;

    protected static ?bool $isLazyLoaded = false;

    protected int|string|array $columnSpan = 'full';

    /**
     * @var view-string
     */
    protected string $view = 'filament.admin.widgets.welcome-card';

    #[Unexposed]
    public static function canView(): bool
    {
        $user = Filament::auth()->user();

        return $user instanceof User && ! $user->can('viewAny', User::class);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $user = Filament::auth()->user();

        return [
            'user' => $user,
            'isMediaCell' => $user instanceof User && $user->isMediaCell(),
            'profileUrl' => Filament::getProfileUrl(),
            'securityUrl' => Security::getUrl(),
        ];
    }
}
