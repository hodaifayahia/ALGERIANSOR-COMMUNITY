<?php

namespace App\Filament\Shared\Pages\Certificates;

use App\Enums\Role;
use App\Filament\Shared\Pages\Concerns\CampusPage;
use App\Models\Certificate;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Database\Eloquent\Collection;

/**
 * The member's certificates (Phase 8 contract §8.1, ADR P8-K): title, type, issue date, status, a "print" link (new tab)
 * and the copyable verification link, in the student and teacher panels. Certificates have no module flag.
 */
class MyCertificates extends Page
{
    use CampusPage;

    protected static ?string $slug = 'certificates';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDocumentCheck;

    protected static ?int $navigationSort = 17;

    protected string $view = 'filament.certificates.my-certificates';

    public static function canAccess(): bool
    {
        $user = static::campusUser();

        return $user !== null
            && $user->isActive()
            && static::inPanel('student', 'teacher')
            && in_array($user->primaryRole(), [Role::Student, Role::Teacher], true);
    }

    public static function getNavigationLabel(): string
    {
        return __('navigation.pages.my_certificates');
    }

    public function getTitle(): string
    {
        return __('navigation.pages.my_certificates');
    }

    public function mount(): void
    {
        abort_unless(static::canAccess(), 403);
    }

    /**
     * The member's own certificates, newest first (unscoped: one's own records are never a leak).
     *
     * @return Collection<int, Certificate>
     */
    public function certificates(): Collection
    {
        return Certificate::withoutInstitutionScope()
            ->where('user_id', $this->getMember()->getKey())
            ->orderByDesc('issued_at')
            ->orderByDesc('id')
            ->get();
    }
}
