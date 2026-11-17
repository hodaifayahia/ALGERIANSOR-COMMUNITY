<?php

namespace App\Filament\Admin\Resources\ContactMessages\Schemas;

use App\Enums\Locale;
use App\Models\ContactMessage;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Enums\FontWeight;
use Filament\Support\Icons\Heroicon;

/**
 * Every field of a contact message: the message, the sender, its handling (status, assignee, internal note) and the
 * consent recorded with the form (version and date). The message is shown as plain text, never as HTML.
 */
class ContactMessageInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->columns(['default' => 1, 'lg' => 3])
            ->components([
                Section::make(__('engagement.admin.contact_messages.sections.message'))
                    ->icon(Heroicon::OutlinedChatBubbleLeftEllipsis)
                    ->columnSpan(['lg' => 2])
                    ->schema([
                        TextEntry::make('subject')
                            ->label(__('models.attributes.subject'))
                            ->weight(FontWeight::Medium),
                        TextEntry::make('category')
                            ->label(__('models.attributes.category'))
                            ->badge()
                            ->color('gray'),
                        TextEntry::make('message')
                            ->label(__('models.attributes.message'))
                            ->extraAttributes(['class' => 'whitespace-pre-line']),
                        TextEntry::make('created_at')
                            ->label(__('engagement.admin.contact_messages.fields.received_at'))
                            ->isoDateTime('LLL'),
                        TextEntry::make('locale')
                            ->label(__('engagement.admin.contact_messages.fields.locale'))
                            ->formatStateUsing(fn (mixed $state): string => $state instanceof Locale ? (string) $state->getLabel() : (string) $state),
                    ]),
                Section::make(__('engagement.admin.contact_messages.sections.handling'))
                    ->icon(Heroicon::OutlinedClipboardDocumentCheck)
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        TextEntry::make('status')
                            ->label(__('engagement.admin.common.status'))
                            ->badge(),
                        TextEntry::make('assignee')
                            ->label(__('models.attributes.assigned_to'))
                            ->state(fn (ContactMessage $record): ?string => $record->assignee?->display_name)
                            ->placeholder(__('engagement.admin.common.not_set')),
                        TextEntry::make('handled_at')
                            ->label(__('models.attributes.handled_at'))
                            ->isoDateTime('LLL')
                            ->placeholder(__('engagement.admin.common.not_set')),
                        TextEntry::make('admin_note')
                            ->label(__('models.attributes.admin_note'))
                            ->placeholder(__('engagement.admin.common.not_set'))
                            ->extraAttributes(['class' => 'whitespace-pre-line']),
                    ]),
                Section::make(__('engagement.admin.contact_messages.sections.sender'))
                    ->icon(Heroicon::OutlinedUser)
                    ->columnSpan(['lg' => 2])
                    ->columns(['default' => 1, 'sm' => 2])
                    ->schema([
                        TextEntry::make('name')
                            ->label(__('engagement.admin.contact_messages.fields.name')),
                        TextEntry::make('email')
                            ->label(__('models.attributes.email'))
                            ->copyable()
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('phone')
                            ->label(__('models.attributes.phone'))
                            ->placeholder(__('engagement.admin.common.not_set'))
                            ->extraAttributes(['dir' => 'ltr']),
                        TextEntry::make('organization')
                            ->label(__('models.attributes.organization_name'))
                            ->placeholder(__('engagement.admin.common.not_set')),
                        TextEntry::make('account')
                            ->label(__('engagement.admin.contact_messages.fields.account'))
                            ->state(fn (ContactMessage $record): string => $record->user !== null
                                ? $record->user->display_name.' · '.$record->user->email
                                : __('engagement.admin.contact_messages.fields.guest')),
                    ]),
                Section::make(__('engagement.admin.contact_messages.sections.consent'))
                    ->icon(Heroicon::OutlinedShieldCheck)
                    ->columnSpan(['lg' => 1])
                    ->schema([
                        TextEntry::make('consented_at')
                            ->label(__('models.attributes.consented_at'))
                            ->isoDateTime('LLL'),
                        TextEntry::make('consent_version')
                            ->label(__('models.attributes.consent_version'))
                            ->badge()
                            ->color('gray'),
                    ]),
            ]);
    }
}
