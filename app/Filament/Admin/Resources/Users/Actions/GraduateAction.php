<?php

namespace App\Filament\Admin\Resources\Users\Actions;

use App\Actions\Members\GraduateMember;
use App\Actions\Members\GraduationRefused;
use App\Models\User;
use App\Support\Alumni\GraduationYear;
use Filament\Actions\Action;
use Filament\Facades\Filament;
use Filament\Forms\Components\Select;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\EditRecord;
use Filament\Support\Icons\Heroicon;
use LogicException;

/**
 * Graduate one student (alumni status, history kept; ADR-045). Offered on the users table and the member pages when
 * UserPolicy::graduate allows it (member type student, not deleted, an account the actor manages); the modal asks for
 * the graduation year. GraduateMember re-checks eligibility and authorization.
 *
 * On the edit page, the page reloads afterwards so the form never saves the former member type back.
 */
class GraduateAction extends Action
{
    public static function getDefaultName(): ?string
    {
        return 'graduate';
    }

    protected function setUp(): void
    {
        parent::setUp();

        $this->label(__('alumni.actions.graduate.label'))
            ->icon(Heroicon::OutlinedAcademicCap)
            ->color('primary')
            ->modalIcon(Heroicon::OutlinedAcademicCap)
            ->modalHeading(fn (User $record): string => __('alumni.actions.graduate.modal_heading', ['name' => $record->display_name]))
            ->modalDescription(__('alumni.actions.graduate.modal_description'))
            ->modalSubmitActionLabel(__('alumni.actions.graduate.submit'))
            ->schema([
                self::graduationYearField(),
            ])
            ->authorize('graduate')
            ->action(function (User $record, array $data): void {
                try {
                    app(GraduateMember::class)->handle($record, (int) $data['graduation_year'], self::actor());
                } catch (GraduationRefused $exception) {
                    Notification::make()
                        ->danger()
                        ->title(__('alumni.actions.graduate.refused'))
                        ->body($exception->getMessage())
                        ->send();

                    $this->cancel();
                }
            })
            ->successNotificationTitle(__('alumni.actions.graduate.success'))
            ->successRedirectUrl(fn (User $record, mixed $livewire): ?string => self::editPageUrl($record, $livewire));
    }

    /**
     * Graduation year select shared by the single and bulk actions: the default class and the ten years before it.
     */
    public static function graduationYearField(): Select
    {
        return Select::make('graduation_year')
            ->label(__('models.attributes.graduation_year'))
            ->helperText(__('alumni.actions.graduate.year_help'))
            ->options(fn (): array => GraduationYear::options())
            ->default(fn (): int => GraduationYear::default())
            ->selectablePlaceholder(false)
            ->required();
    }

    /**
     * The edit page's own URL, to reload its form after the member type changed; null elsewhere (no redirect).
     */
    public static function editPageUrl(User $record, mixed $livewire): ?string
    {
        return $livewire instanceof EditRecord
            ? $livewire::getResource()::getUrl('edit', ['record' => $record])
            : null;
    }

    public static function actor(): User
    {
        $user = Filament::auth()->user();

        if (! $user instanceof User) {
            throw new LogicException('Graduation actions need an authenticated member.');
        }

        return $user;
    }
}
