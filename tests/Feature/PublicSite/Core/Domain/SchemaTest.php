<?php

use Illuminate\Support\Facades\Schema;

/*
 * Phase 3 tables (contract §2.2): columns, indexes, and no institution column (platform-level, ADR P3-L).
 */

/**
 * Index column lists of a table, unique ones prefixed with "unique:".
 *
 * @return list<string>
 */
function phase3Indexes(string $table): array
{
    return array_map(
        fn (array $index): string => ($index['unique'] && ! $index['primary'] ? 'unique:' : '').implode(',', $index['columns']),
        array_values(array_filter(Schema::getIndexes($table), fn (array $index): bool => ! $index['primary'])),
    );
}

test('the Phase 3 tables have the columns of the contract', function (string $table, array $columns): void {
    expect(Schema::hasTable($table))->toBeTrue()
        ->and(Schema::getColumnListing($table))->toEqualCanonicalizing($columns);
})->with([
    'public_pages' => ['public_pages', ['id', 'uuid', 'key', 'meta_title', 'meta_description', 'is_indexable', 'updated_by', 'created_at', 'updated_at']],
    'page_sections' => ['page_sections', ['id', 'uuid', 'public_page_id', 'type', 'anchor', 'sort_order', 'is_visible', 'heading', 'intro', 'seo_summary', 'content', 'options', 'empty_behaviour', 'updated_by', 'created_at', 'updated_at']],
    'site_images' => ['site_images', ['id', 'uuid', 'key', 'alt', 'updated_by', 'created_at', 'updated_at']],
    'faq_items' => ['faq_items', ['id', 'uuid', 'category', 'question', 'answer', 'sort_order', 'is_published', 'created_at', 'updated_at']],
    'testimonials' => ['testimonials', ['id', 'uuid', 'audience', 'author_name', 'author_role', 'context', 'quote', 'user_id', 'organization_id', 'video_url', 'status', 'consent_given_at', 'consent_photo', 'consent_video', 'consent_note', 'consent_recorded_by', 'approved_by', 'approved_at', 'rejection_reason', 'is_featured', 'sort_order', 'created_at', 'updated_at', 'deleted_at']],
    'team_members' => ['team_members', ['id', 'uuid', 'group', 'name_ar', 'name_latin', 'role', 'bio', 'linkedin_url', 'photo_consent_at', 'sort_order', 'is_published', 'created_at', 'updated_at']],
    'media_mentions' => ['media_mentions', ['id', 'uuid', 'kind', 'outlet', 'title', 'language', 'url', 'published_on', 'is_published', 'sort_order', 'created_at', 'updated_at']],
    'app_releases' => ['app_releases', ['id', 'uuid', 'version_name', 'version_code', 'min_android', 'size_bytes', 'sha256', 'changelog', 'status', 'published_at', 'download_count', 'created_by', 'created_at', 'updated_at']],
    'contact_messages' => ['contact_messages', ['id', 'uuid', 'category', 'name', 'email', 'phone', 'organization', 'subject', 'message', 'locale', 'status', 'user_id', 'assigned_to', 'handled_at', 'admin_note', 'consent_version', 'consented_at', 'created_at', 'updated_at', 'deleted_at']],
    'newsletter_subscribers' => ['newsletter_subscribers', ['id', 'uuid', 'email', 'locale', 'status', 'source', 'consent_version', 'consented_at', 'confirmation_sent_at', 'confirmed_at', 'user_id', 'created_at', 'updated_at']],
    'conversion_events' => ['conversion_events', ['id', 'event', 'page', 'locale', 'variant', 'placement', 'visitor_id', 'device', 'referrer_host', 'utm_source', 'utm_medium', 'utm_campaign', 'created_at']],
]);

test('the Phase 3 tables are indexed as the contract says', function (string $table, array $indexes): void {
    expect(phase3Indexes($table))->toEqualCanonicalizing($indexes);
})->with([
    'public_pages' => ['public_pages', ['unique:uuid', 'unique:key', 'updated_by']],
    'page_sections' => ['page_sections', ['unique:uuid', 'type', 'updated_by', 'public_page_id,is_visible,sort_order', 'unique:public_page_id,anchor']],
    'site_images' => ['site_images', ['unique:uuid', 'unique:key', 'updated_by']],
    'faq_items' => ['faq_items', ['unique:uuid', 'is_published,category,sort_order']],
    'testimonials' => ['testimonials', ['unique:uuid', 'user_id', 'organization_id', 'consent_recorded_by', 'approved_by', 'status,audience,sort_order']],
    'team_members' => ['team_members', ['unique:uuid', 'is_published,group,sort_order']],
    'media_mentions' => ['media_mentions', ['unique:uuid', 'is_published,published_on']],
    'app_releases' => ['app_releases', ['unique:uuid', 'unique:version_code', 'created_by', 'status,version_code']],
    'contact_messages' => ['contact_messages', ['unique:uuid', 'category', 'user_id', 'assigned_to', 'status,created_at']],
    'newsletter_subscribers' => ['newsletter_subscribers', ['unique:uuid', 'unique:email', 'status', 'user_id']],
    'conversion_events' => ['conversion_events', ['visitor_id', 'created_at', 'event,created_at', 'variant,event']],
]);

test('public content is platform-level: no Phase 3 table has an institution column', function (): void {
    foreach (['public_pages', 'page_sections', 'site_images', 'faq_items', 'testimonials', 'team_members', 'media_mentions', 'app_releases', 'contact_messages', 'newsletter_subscribers', 'conversion_events'] as $table) {
        expect(Schema::hasColumn($table, 'institution_id'))->toBeFalse($table);
    }
});

test('conversion events store no user, IP address or user agent (P3-H, P3-Q)', function (): void {
    foreach (['user_id', 'ip', 'ip_address', 'user_agent', 'updated_at'] as $column) {
        expect(Schema::hasColumn('conversion_events', $column))->toBeFalse($column);
    }

    foreach (['ip', 'ip_address', 'user_agent'] as $column) {
        expect(Schema::hasColumn('contact_messages', $column))->toBeFalse()
            ->and(Schema::hasColumn('newsletter_subscribers', $column))->toBeFalse();
    }
});

test('the organizations table gets no Phase 3 column', function (): void {
    expect(Schema::getColumnListing('organizations'))->toEqualCanonicalizing([
        'id', 'uuid', 'slug', 'name', 'short_name', 'description', 'type', 'tier', 'website', 'email', 'phone', 'city',
        'social_links', 'is_active', 'is_public', 'sort_order', 'partnership_started_at', 'created_at', 'updated_at', 'deleted_at',
    ]);
});
