<?php

namespace App\Filament\Admin\Resources\ContactMessages;

use App\Enums\ContactMessageStatus;
use App\Filament\Admin\Resources\ContactMessages\Pages\ListContactMessages;
use App\Filament\Admin\Resources\ContactMessages\Pages\ViewContactMessage;
use App\Filament\Admin\Resources\ContactMessages\Schemas\ContactMessageInfolist;
use App\Filament\Admin\Resources\ContactMessages\Tables\ContactMessagesTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\ContactMessage;
use App\Models\User;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use Illuminate\Contracts\Support\Htmlable;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\SoftDeletingScope;
use UnitEnum;

/**
 * The contact inbox (Phase 3 contract §8.1, §9.2): messages of the public contact form, newest first, with their
 * handling (status, assignee, internal note), a `mailto:` reply link, delete, restore and erase. Messages are
 * platform-level personal data: national administrators only by default (ContactMessagePolicy); institution
 * administrators and the media cell hold no contact permission. Retention: `asr:purge-public-data`.
 */
class ContactMessageResource extends Resource
{
    protected static ?string $model = ContactMessage::class;

    protected static ?string $slug = 'contact-messages';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|BackedEnum|null $activeNavigationIcon = Heroicon::Envelope;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Communication;

    protected static ?int $navigationSort = 10;

    protected static ?string $recordTitleAttribute = 'subject';

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('models.contact_message.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.contact_message.plural');
    }

    public static function getRecordTitle(?Model $record): string|Htmlable|null
    {
        return $record instanceof ContactMessage ? $record->subject : parent::getRecordTitle($record);
    }

    /**
     * Number of new messages, for the members who may read the inbox.
     */
    public static function getNavigationBadge(): ?string
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User || ! $user->can('viewAny', ContactMessage::class)) {
            return null;
        }

        $count = ContactMessage::query()->where('status', ContactMessageStatus::New->value)->count();

        return $count > 0 ? (string) $count : null;
    }

    public static function getNavigationBadgeColor(): string|array|null
    {
        return 'info';
    }

    public static function getNavigationBadgeTooltip(): string|Htmlable|null
    {
        return __('engagement.admin.contact_messages.navigation_badge');
    }

    public static function infolist(Schema $schema): Schema
    {
        return ContactMessageInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return ContactMessagesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListContactMessages::route('/'),
            'view' => ViewContactMessage::route('/{record}'),
        ];
    }

    /**
     * Deleted messages stay reachable for restoring or erasing them (TrashedFilter, record page).
     *
     * @return Builder<Model>
     */
    public static function getRecordRouteBindingEloquentQuery(): Builder
    {
        return parent::getRecordRouteBindingEloquentQuery()
            ->withoutGlobalScopes([SoftDeletingScope::class]);
    }
}
