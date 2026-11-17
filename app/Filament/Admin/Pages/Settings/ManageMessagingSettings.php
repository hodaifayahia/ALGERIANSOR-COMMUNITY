<?php

namespace App\Filament\Admin\Pages\Settings;

use App\Settings\MessagingSettings;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Messaging settings (Phases 5-6 contract §8.2): the maximum attachment size and whether students may message fellow
 * students they share a context with. Platform-level: national administrators only (`View:ManageMessagingSettings`).
 * Owner: p5-messaging (core stub).
 */
class ManageMessagingSettings extends AsrSettingsPage
{
    protected static string $settings = MessagingSettings::class;

    protected static ?string $slug = 'settings/messaging';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChatBubbleOvalLeftEllipsis;

    protected static ?int $navigationSort = 70;

    protected static function pageKey(): string
    {
        return 'messaging';
    }

    public function form(Schema $schema): Schema
    {
        return $schema->components([
            Section::make()
                ->key('messaging', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('attachment_max_kb')
                        ->label(__('settings.messaging.fields.attachment_max_kb.label'))
                        ->helperText(__('settings.messaging.fields.attachment_max_kb.helper'))
                        ->integer()
                        ->required()
                        ->minValue(512)
                        ->maxValue(20480),
                    Toggle::make('students_can_message_students')
                        ->label(__('settings.messaging.fields.students_can_message_students.label'))
                        ->helperText(__('settings.messaging.fields.students_can_message_students.helper')),
                ]),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = parent::mutateFormDataBeforeSave($data);

        $data['attachment_max_kb'] = (int) ($data['attachment_max_kb'] ?? 5120);
        $data['students_can_message_students'] = (bool) ($data['students_can_message_students'] ?? true);

        return $data;
    }
}
