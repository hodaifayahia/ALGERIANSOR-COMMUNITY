<?php

use App\Filament\Shared\Pages\Projects\ProjectWorkspace;
use App\Filament\Shared\Pages\Talents\MyTalentProfile;
use App\Filament\Shared\Resources\Announcements\Pages\CreateAnnouncement;
use App\Filament\Teacher\Pages\Community\Feed as TeacherFeed;
use App\Models\Announcement;
use App\Models\Post;
use App\Models\Project;
use App\Models\TalentProfile;
use App\Settings\ProjectSettings;
use App\Support\Community\CommunityAccess;
use Filament\Facades\Filament;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Notification;
use Illuminate\Support\Facades\Storage;
use Livewire\Features\SupportTesting\Testable;
use Livewire\Livewire;
use Tests\Feature\Campus\Support\CampusWorld;
use Tests\Feature\Community\Support\CommunityWorld;
use Tests\Feature\Outreach\Support\OutreachWorld;
use Tests\Feature\Projects\Support\ProjectWorld;

use function Pest\Laravel\actingAs;

/*
 * Member uploads through their real Filament forms (posts, announcements, projects, talent portfolios): a file of a
 * type outside the field's list (an executable, a PHP script renamed .pdf) and a file over the field's size limit are
 * refused by validation and nothing is stored.
 */

beforeEach(function (): void {
    Storage::fake('local');
});

/**
 * The refused files: [file, what the error message must mention].
 *
 * @return array<string, array{0: Closure(int): UploadedFile, 1: Closure(int): string}>
 */
function memberUploadRefusals(): array
{
    return [
        'executable' => [
            fn (int $maxKb): UploadedFile => UploadedFile::fake()->create('setup.exe', 10, 'application/x-msdownload'),
            fn (int $maxKb): string => 'application/pdf',
        ],
        'php script renamed .pdf' => [
            fn (int $maxKb): UploadedFile => UploadedFile::fake()->create('report.pdf', 10, 'application/x-php'),
            fn (int $maxKb): string => 'application/pdf',
        ],
        'oversized pdf' => [
            fn (int $maxKb): UploadedFile => UploadedFile::fake()->create('big.pdf', $maxKb + 1, 'application/pdf'),
            fn (int $maxKb): string => (string) $maxKb,
        ],
    ];
}

/**
 * The first validation message of the field (form or mounted action).
 */
function memberUploadError(Testable $component, string $field): string
{
    foreach ($component->errors()->messages() as $key => $messages) {
        if ($key === $field || str_ends_with((string) $key, '.'.$field)) {
            return (string) ($messages[0] ?? '');
        }
    }

    return '';
}

it('refuses disallowed or oversized post attachments', function (Closure $file, Closure $mentions): void {
    $world = CommunityWorld::create();
    $maxKb = (int) config('asr.community.attachment_max_kb');
    Filament::setCurrentPanel('teacher');
    actingAs($world->owner['a']);
    app(CommunityAccess::class)->forget();

    $page = Livewire::test(TeacherFeed::class)
        ->callAction('createPost', data: [
            'space' => $world->open['a']->uuid,
            'type' => 'resource',
            'title' => 'ملف مرفوض',
            'attachments' => [$file($maxKb)],
        ])
        ->assertHasActionErrors(['attachments']);

    expect(memberUploadError($page, 'attachments'))->toContain($mentions($maxKb))
        ->and(Post::query()->where('title', 'ملف مرفوض')->exists())->toBeFalse();
    Storage::disk('local')->assertDirectoryEmpty('/');
})->with(memberUploadRefusals());

it('refuses disallowed or oversized announcement attachments', function (Closure $file, Closure $mentions): void {
    $world = CampusWorld::create();
    $maxKb = (int) config('asr.announcements.attachment_max_kb');
    Filament::setCurrentPanel('teacher');
    actingAs($world->teacher['a']);

    $page = Livewire::test(CreateAnnouncement::class)
        ->fillForm([
            'title' => 'إعلان بمرفق مرفوض',
            'body' => '<p>نص</p>',
            'space_id' => $world->space['a']->id,
            'attachments' => [$file($maxKb)],
        ])
        ->call('create')
        ->assertHasFormErrors(['attachments']);

    expect(memberUploadError($page, 'attachments'))->toContain($mentions($maxKb))
        ->and(Announcement::query()->where('title', 'إعلان بمرفق مرفوض')->exists())->toBeFalse();
    Storage::disk('local')->assertDirectoryEmpty('/');
})->with(memberUploadRefusals());

it('refuses disallowed or oversized project attachments', function (Closure $file, Closure $mentions): void {
    Notification::fake();
    $world = ProjectWorld::create();
    $maxKb = ProjectSettings::attachmentMaxKb();
    Filament::setCurrentPanel('student');
    actingAs($world->lead['a']);
    $originalTitle = $world->draft['a']->title;

    $page = Livewire::test(ProjectWorkspace::class, ['project' => $world->draft['a']])
        ->fillForm(['title' => 'عنوان لن يحفظ', 'attachments' => [$file($maxKb)]])
        ->call('save')
        ->assertHasFormErrors(['attachments']);

    expect(memberUploadError($page, 'attachments'))->toContain($mentions($maxKb))
        ->and(Project::withoutGlobalScopes()->find($world->draft['a']->id)->title)->toBe($originalTitle)
        ->and(Project::withoutGlobalScopes()->find($world->draft['a']->id)->getMedia(Project::ATTACHMENTS_COLLECTION))->toBeEmpty();
    Storage::disk('local')->assertDirectoryEmpty('/');
})->with(memberUploadRefusals());

it('refuses disallowed or oversized talent portfolio files', function (Closure $file, Closure $mentions): void {
    $world = OutreachWorld::create();
    $maxKb = (int) config('asr.talents.portfolio_max_kb');
    Filament::setCurrentPanel('student');
    $student = $world->outsider['a'];
    actingAs($student);

    $page = Livewire::test(MyTalentProfile::class)
        ->fillForm([
            'headline' => 'مطوّرة تطبيقات ويب',
            'bio' => 'أحب بناء أدوات تخدم الجمعيات.',
            'categories' => ['programming'],
            'skills' => ['Laravel'],
            'links' => [],
            'is_open_to_opportunities' => true,
            'visibility' => 'institution',
            'portfolio' => [$file($maxKb)],
        ])
        ->call('save')
        ->assertHasFormErrors(['portfolio']);

    expect(memberUploadError($page, 'portfolio'))->toContain($mentions($maxKb))
        ->and(TalentProfile::withoutGlobalScopes()->where('user_id', $student->getKey())->exists())->toBeFalse();
    Storage::disk('local')->assertDirectoryEmpty('/');
})->with(memberUploadRefusals());
