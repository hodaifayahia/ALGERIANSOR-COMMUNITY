<?php

namespace App\Filament\Shared\Pages\Search;

use App\Enums\SearchType;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Support\Search\GlobalSearch;
use App\Support\Search\SearchTerm;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Livewire\Attributes\Url;

/**
 * The database search of every panel (Phase 9 contract §8.1, ADR P9-A/B/C): a grouped preview of every available type
 * and a paginated single-type view, over exactly what the member may see in this panel. The term, the type and the
 * page live in the URL; the term is never stored or logged.
 */
class GlobalSearchPage extends Page
{
    use CampusPage;

    protected static ?string $slug = 'search';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedMagnifyingGlass;

    protected static ?int $navigationSort = 2;

    protected string $view = 'filament.search.global-search';

    #[Url]
    public string $q = '';

    #[Url]
    public ?string $type = null;

    #[Url]
    public int $page = 1;

    /**
     * Any member of the four panels for whom at least one type is available.
     */
    public static function canAccess(): bool
    {
        $user = static::campusUser();
        $panelId = Filament::getCurrentPanel()?->getId();

        if ($user === null || $panelId === null || ! static::inPanel('admin', 'teacher', 'student', 'partner')) {
            return false;
        }

        return app(GlobalSearch::class)->availableTypes($user, $panelId) !== [];
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.search');
    }

    public function getTitle(): string
    {
        return __('search.title');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);

        $this->normalise();
    }

    public function updatedQ(): void
    {
        $this->page = 1;
    }

    public function selectType(?string $type = null): void
    {
        $this->type = $type;
        $this->page = 1;
        $this->normalise();
    }

    public function gotoPage(int $page, string $pageName = 'page'): void
    {
        $this->page = max(1, $page);
    }

    public function previousPage(string $pageName = 'page'): void
    {
        $this->gotoPage($this->page - 1);
    }

    public function nextPage(string $pageName = 'page'): void
    {
        $this->gotoPage($this->page + 1);
    }

    /**
     * @return array<string, mixed>
     */
    protected function getViewData(): array
    {
        $this->normalise();

        $member = $this->getMember();
        $panelId = $this->panelId();
        $search = app(GlobalSearch::class);
        $term = SearchTerm::from($this->q);
        $selected = $this->type === null ? null : SearchType::from($this->type);

        return [
            'types' => $search->availableTypes($member, $panelId),
            'term' => $term,
            'selected' => $selected,
            'tooShort' => $term === null && trim($this->q) !== '',
            'minLength' => SearchTerm::minLength(),
            'preview' => $term !== null && $selected === null ? $search->preview($member, $panelId, $term) : [],
            'paginator' => $term !== null && $selected !== null ? $search->paginate($member, $panelId, $selected, $term, $this->page) : null,
        ];
    }

    /**
     * Unknown or unavailable types fall back to the preview, pages below 1 to the first one.
     */
    private function normalise(): void
    {
        $type = $this->type === null ? null : SearchType::tryFrom($this->type);

        if ($type === null || ! app(GlobalSearch::class)->isAvailable($this->getMember(), $this->panelId(), $type)) {
            $this->type = null;
        }

        $this->page = max(1, $this->page);
    }

    private function panelId(): string
    {
        return (string) Filament::getCurrentPanel()?->getId();
    }
}
