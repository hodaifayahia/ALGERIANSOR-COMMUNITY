<?php

namespace App\Livewire;

use App\Filament\Shared\Pages\Messaging\Messages;
use App\Models\User;
use App\Support\Messaging\ConversationQuery;
use Filament\Facades\Filament;
use Illuminate\Contracts\View\View;
use Livewire\Component;

/**
 * Topbar unread-messages indicator (Phase 9 contract §7.6.3): an icon button linking to the messages page of the
 * current panel, with the number of conversations holding unread messages, refreshed every 30 seconds. Rendered
 * (through the `USER_MENU_BEFORE` render hook) only for members who can use the messages page of that panel; access is
 * checked again on every poll, so a member who loses access sees nothing.
 */
class MessagesIndicator extends Component
{
    public function render(ConversationQuery $conversations): View
    {
        $user = Filament::auth()->user();
        $visible = $user instanceof User && Messages::canAccess();
        $count = 0;

        if ($visible) {
            $conversations->forgetUnread($user);
            $count = $conversations->unreadConversationCount($user);
        }

        return view('livewire.messages-indicator', [
            'visible' => $visible,
            'count' => $count,
            'url' => $visible ? Messages::getUrl() : null,
        ]);
    }
}
