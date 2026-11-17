<?php

namespace App\Filament\Admin\Resources\Newsletter;

use App\Filament\Admin\Resources\Newsletter\Pages\CreateNewsletterIssue;
use App\Filament\Admin\Resources\Newsletter\Pages\EditNewsletterIssue;
use App\Filament\Admin\Resources\Newsletter\Pages\ListNewsletterIssues;
use App\Filament\Admin\Resources\Newsletter\Pages\ViewNewsletterIssue;
use App\Filament\Admin\Resources\Newsletter\Schemas\NewsletterIssueForm;
use App\Filament\Admin\Resources\Newsletter\Schemas\NewsletterIssueInfolist;
use App\Filament\Admin\Resources\Newsletter\Tables\NewsletterIssuesTable;
use App\Filament\Navigation\NavigationGroup;
use App\Models\NewsletterIssue;
use BackedEnum;
use Filament\Resources\Resource;
use Filament\Schemas\Schema;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Table;
use UnitEnum;

/**
 * Newsletter issues (Phase 8 contract §8.2, ADR P8-G): drafts, test send, send log and the one real send. Authorised
 * by NewsletterIssuePolicy (administrators only, never the media cell: Law 18-07).
 */
class NewsletterIssueResource extends Resource
{
    protected static ?string $model = NewsletterIssue::class;

    protected static ?string $slug = 'newsletter-issues';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedEnvelope;

    protected static string|UnitEnum|null $navigationGroup = NavigationGroup::Communication;

    protected static ?int $navigationSort = 40;

    protected static bool $isGloballySearchable = false;

    protected static bool $hasTitleCaseModelLabel = false;

    public static function getModelLabel(): string
    {
        return __('models.newsletter_issue.singular');
    }

    public static function getPluralModelLabel(): string
    {
        return __('models.newsletter_issue.plural');
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.resources.newsletter_issues');
    }

    public static function form(Schema $schema): Schema
    {
        return NewsletterIssueForm::configure($schema);
    }

    public static function infolist(Schema $schema): Schema
    {
        return NewsletterIssueInfolist::configure($schema);
    }

    public static function table(Table $table): Table
    {
        return NewsletterIssuesTable::configure($table);
    }

    public static function getPages(): array
    {
        return [
            'index' => ListNewsletterIssues::route('/'),
            'create' => CreateNewsletterIssue::route('/create'),
            'view' => ViewNewsletterIssue::route('/{record}'),
            'edit' => EditNewsletterIssue::route('/{record}/edit'),
        ];
    }
}
