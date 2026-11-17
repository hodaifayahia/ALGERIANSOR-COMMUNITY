<?php

namespace App\Filament\Admin\Pages\Settings;

use App\Enums\ReviewCriterion;
use App\Settings\ProjectSettings;
use BackedEnum;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;

/**
 * Project settings (Phase 7 contract §8.2): team size cap, rubric weights (0 = criterion not scored), voting toggle and
 * attachment size. Platform-level: national administrators only (`View:ManageProjectSettings`).
 * Owner: p7-srfp (core stub).
 */
class ManageProjectSettings extends AsrSettingsPage
{
    protected static string $settings = ProjectSettings::class;

    protected static ?string $slug = 'settings/projects';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedLightBulb;

    protected static ?int $navigationSort = 80;

    protected static function pageKey(): string
    {
        return 'projects';
    }

    public function form(Schema $schema): Schema
    {
        $weights = [];

        foreach (ReviewCriterion::cases() as $criterion) {
            $weights[] = TextInput::make('rubric_weights.'.$criterion->value)
                ->label($criterion->getLabel())
                ->integer()
                ->required()
                ->minValue(0)
                ->maxValue(100);
        }

        return $schema->components([
            Section::make()
                ->key('projects', isInheritable: false)
                ->columnSpanFull()
                ->schema([
                    TextInput::make('max_team_size')
                        ->label(__('settings.projects.fields.max_team_size.label'))
                        ->helperText(__('settings.projects.fields.max_team_size.helper'))
                        ->integer()
                        ->required()
                        ->minValue(2)
                        ->maxValue(10),
                    Toggle::make('voting_enabled')
                        ->label(__('settings.projects.fields.voting_enabled.label'))
                        ->helperText(__('settings.projects.fields.voting_enabled.helper')),
                    TextInput::make('attachment_max_kb')
                        ->label(__('settings.projects.fields.attachment_max_kb.label'))
                        ->helperText(__('settings.projects.fields.attachment_max_kb.helper'))
                        ->integer()
                        ->required()
                        ->minValue(512)
                        ->maxValue(20480),
                ]),
            Section::make(__('settings.projects.sections.rubric'))
                ->description(__('settings.projects.fields.rubric_weights.helper'))
                ->key('rubric', isInheritable: false)
                ->columnSpanFull()
                ->columns(['default' => 1, 'sm' => 2, 'lg' => 3])
                ->schema($weights),
        ]);
    }

    /**
     * @param  array<string, mixed>  $data
     * @return array<string, mixed>
     */
    protected function mutateFormDataBeforeSave(array $data): array
    {
        $data = parent::mutateFormDataBeforeSave($data);
        $defaults = ProjectSettings::defaults();
        $submitted = is_array($data['rubric_weights'] ?? null) ? $data['rubric_weights'] : [];
        $weights = [];

        foreach (ReviewCriterion::cases() as $criterion) {
            $weights[$criterion->value] = min(100, max(0, (int) ($submitted[$criterion->value] ?? 0)));
        }

        $data['max_team_size'] = min(10, max(2, (int) ($data['max_team_size'] ?? $defaults['max_team_size'])));
        $data['rubric_weights'] = array_sum($weights) > 0 ? $weights : $defaults['rubric_weights'];
        $data['voting_enabled'] = (bool) ($data['voting_enabled'] ?? true);
        $data['attachment_max_kb'] = (int) ($data['attachment_max_kb'] ?? $defaults['attachment_max_kb']);

        return $data;
    }
}
