<?php

namespace App\Policies;

use App\Enums\SectionType;
use App\Models\PageSection;
use App\Models\PublicPage;
use App\Models\User;

/**
 * Sections are edited through their page (contract §9.6): reading needs View:PublicPage, every change needs
 * Update:PublicPage. Pinned sections (the hero) are never deleted or hidden; non-repeatable types appear at most once
 * per page.
 */
class PageSectionPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->checkPermissionTo('View:PublicPage');
    }

    public function view(User $user, PageSection $section): bool
    {
        return $user->checkPermissionTo('View:PublicPage');
    }

    public function create(User $user): bool
    {
        return $user->checkPermissionTo('Update:PublicPage');
    }

    /**
     * Adding a section of a type to a page: the type must be allowed there and, unless repeatable, not present yet.
     */
    public function createOfType(User $user, PublicPage $page, SectionType $type): bool
    {
        if (! $this->create($user) || ! $type->isAllowedOn($page->key)) {
            return false;
        }

        return $type->isRepeatable()
            || ! $page->sections()->where('type', $type->value)->exists();
    }

    public function update(User $user, PageSection $section): bool
    {
        return $user->checkPermissionTo('Update:PublicPage');
    }

    public function reorder(User $user): bool
    {
        return $user->checkPermissionTo('Update:PublicPage');
    }

    public function toggleVisibility(User $user, PageSection $section): bool
    {
        return $user->checkPermissionTo('Update:PublicPage') && $section->type->isHideable();
    }

    public function delete(User $user, PageSection $section): bool
    {
        return $user->checkPermissionTo('Update:PublicPage') && ! $section->type->isPinned();
    }

    /**
     * No bulk deletion: a bulk action could remove a pinned section.
     */
    public function deleteAny(User $user): bool
    {
        return false;
    }
}
