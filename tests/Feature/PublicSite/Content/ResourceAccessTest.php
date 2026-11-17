<?php

use App\Enums\Role;
use App\Filament\Admin\Resources\FaqItems\FaqItemResource;
use App\Filament\Admin\Resources\FaqItems\Pages\CreateFaqItem;
use App\Filament\Admin\Resources\FaqItems\Pages\ListFaqItems;
use App\Filament\Admin\Resources\MediaMentions\MediaMentionResource;
use App\Filament\Admin\Resources\MediaMentions\Pages\CreateMediaMention;
use App\Filament\Admin\Resources\MediaMentions\Pages\ListMediaMentions;
use App\Filament\Admin\Resources\SiteImages\Pages\ListSiteImages;
use App\Filament\Admin\Resources\SiteImages\SiteImageResource;
use App\Filament\Admin\Resources\TeamMembers\Pages\CreateTeamMember;
use App\Filament\Admin\Resources\TeamMembers\Pages\ListTeamMembers;
use App\Filament\Admin\Resources\TeamMembers\TeamMemberResource;
use App\Filament\Admin\Resources\Testimonials\Pages\CreateTestimonial;
use App\Filament\Admin\Resources\Testimonials\Pages\ListTestimonials;
use App\Filament\Admin\Resources\Testimonials\TestimonialResource;
use App\Filament\Navigation\NavigationGroup;
use App\Models\FaqItem;
use App\Models\MediaMention;
use App\Models\TeamMember;
use App\Models\Testimonial;
use App\Models\User;
use Filament\Actions\Testing\TestAction;
use Livewire\Livewire;
use Tests\Feature\PublicSite\Content\Support\ContentFixtures;

/*
 * Access to the content library resources (contract §9.1, §9.5, §13.1 T3): national administrators and the media
 * cell manage them; teachers, students, partners and institution administrators are refused.
 */

dataset('content resources', [
    'site images' => [SiteImageResource::class, ListSiteImages::class, null, 30],
    'faq' => [FaqItemResource::class, ListFaqItems::class, CreateFaqItem::class, 40],
    'testimonials' => [TestimonialResource::class, ListTestimonials::class, CreateTestimonial::class, 50],
    'team' => [TeamMemberResource::class, ListTeamMembers::class, CreateTeamMember::class, 60],
    'media mentions' => [MediaMentionResource::class, ListMediaMentions::class, CreateMediaMention::class, 70],
]);

it('sits in the Website navigation group in the contract order', function (string $resource, string $list, ?string $create, int $sort): void {
    expect($resource::getNavigationGroup())->toBe(NavigationGroup::Website)
        ->and($resource::getNavigationSort())->toBe($sort);
})->with('content resources');

it('opens the list and create pages for national administrators', function (string $resource, string $list, ?string $create): void {
    ContentFixtures::signInAdmin();

    $this->get($resource::getUrl('index', panel: 'admin'))->assertOk();
    Livewire::test($list)->assertSuccessful();

    if ($create !== null) {
        $this->get($resource::getUrl('create', panel: 'admin'))->assertOk();
    }
})->with('content resources');

it('opens the list and create pages for the media cell', function (string $resource, string $list, ?string $create): void {
    ContentFixtures::signIn(createUser(Role::MediaCell));

    $this->get($resource::getUrl('index', panel: 'admin'))->assertOk();

    if ($create !== null) {
        Livewire::test($create)->assertSuccessful();
    }
})->with('content resources');

it('refuses the resources to other roles', function (string $resource, string $list, ?string $create, int $sort, Role $role): void {
    ContentFixtures::signIn(createUser($role));

    expect($this->get($resource::getUrl('index', panel: 'admin'))->status())->not->toBe(200);
    Livewire::test($list)->assertForbidden();

    if ($create !== null) {
        Livewire::test($create)->assertForbidden();
    }
})->with('content resources')->with([
    'teacher' => [Role::Teacher],
    'student' => [Role::Student],
    'partner' => [Role::Partner],
    'institution admin' => [Role::InstitutionAdmin],
]);

it('lets the media cell edit and delete content records', function (): void {
    $member = ContentFixtures::signIn(createUser(Role::MediaCell));

    $faq = FaqItem::factory()->create();
    $mention = MediaMention::factory()->create();
    $teamMember = TeamMember::factory()->create();
    $testimonial = Testimonial::factory()->create();

    expect($member->can('update', $faq))->toBeTrue()
        ->and($member->can('update', $mention))->toBeTrue()
        ->and($member->can('update', $teamMember))->toBeTrue()
        ->and($member->can('update', $testimonial))->toBeTrue()
        ->and($member->can('forceDelete', $testimonial))->toBeFalse();

    Livewire::test(ListFaqItems::class)->callAction(TestAction::make('delete')->table($faq));
    Livewire::test(ListMediaMentions::class)->callAction(TestAction::make('delete')->table($mention));

    expect(FaqItem::query()->count())->toBe(0)
        ->and(MediaMention::query()->count())->toBe(0);
});

it('never shows the permanent deletion of testimonials to the media cell', function (): void {
    ContentFixtures::signIn(createUser(Role::MediaCell));
    $testimonial = Testimonial::factory()->create();
    $testimonial->delete();

    Livewire::test(ListTestimonials::class)
        ->filterTable('trashed', true)
        ->assertActionVisible(TestAction::make('restore')->table($testimonial))
        ->assertActionHidden(TestAction::make('forceDelete')->table($testimonial));
});

it('has no record-level access for a signed-out visitor', function (): void {
    expect(User::query()->count())->toBe(0);

    $this->get(FaqItemResource::getUrl('index', panel: 'admin'))->assertRedirect();
});
