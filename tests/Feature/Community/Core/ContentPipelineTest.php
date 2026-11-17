<?php

use App\Rules\NoBannedWords;
use App\Rules\RichTextMaxLength;
use App\Settings\CommunitySettings;
use App\Support\Community\BannedWordFilter;
use App\Support\Community\CommunityContent;
use App\Support\Community\ContentSanitizer;
use App\Support\Community\MentionParser;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\ValidationException;
use Tests\Feature\Community\Support\CommunityWorld;

/*
 * The write pipeline of community text (Phase 4 contract §7): strict sanitizer, banned words, mentions.
 */

it('keeps only the allowed formatting', function (): void {
    $html = app(ContentSanitizer::class)->sanitize(
        '<h2>عنوان</h2><p><strong>غامق</strong> <em>مائل</em> <u>تسطير</u> <s>شطب</s></p><ul><li>أ</li></ul><ol><li>ب</li></ol>'
        .'<blockquote>اقتباس</blockquote><pre><code>code</code></pre><hr><h3>فرعي</h3>',
    );

    expect($html)->toContain('<h2>عنوان</h2>', '<strong>غامق</strong>', '<em>مائل</em>', '<u>تسطير</u>', '<s>شطب</s>',
        '<ul><li>أ</li></ul>', '<ol><li>ب</li></ol>', '<blockquote>اقتباس</blockquote>', '<pre><code>code</code></pre>', '<hr', '<h3>فرعي</h3>');

    expect(app(ContentSanitizer::class)->sanitize('<div><p>نص <font color="red">ملصوق</font></p></div><custom>مجهول</custom>'))
        ->toBe('<p>نص ملصوق</p>');
});

it('removes XSS vectors', function (string $input, array $forbidden): void {
    $html = app(ContentSanitizer::class)->sanitize($input);

    foreach ($forbidden as $needle) {
        expect(mb_strtolower($html))->not->toContain($needle);
    }
})->with([
    'script' => ['<p>نص</p><script>alert(1)</script>', ['<script', 'alert(1)']],
    'event handler' => ['<p onclick="alert(1)" onmouseover="x()">نص</p>', ['onclick', 'onmouseover', 'alert']],
    'javascript link' => ['<a href="javascript:alert(1)">رابط</a>', ['javascript:', 'alert']],
    'data link' => ['<a href="data:text/html;base64,PHNjcmlwdD4=">رابط</a>', ['data:']],
    'style' => ['<style>body{display:none}</style><p style="color:red">نص</p>', ['<style', 'style=', 'display:none']],
    'iframe' => ['<iframe src="https://evil.example"></iframe>', ['<iframe', 'evil.example']],
    'img' => ['<img src="x" onerror="alert(1)">', ['<img', 'onerror']],
    'svg' => ['<svg onload="alert(1)"><circle/></svg>', ['<svg', 'onload']],
    'relative link' => ['<a href="/admin/users">رابط</a>', ['href="/admin']],
    'forged span attributes' => ['<span data-type="mention" style="x" class="y" onclick="z">@x</span>', ['style=', 'class=', 'onclick']],
]);

it('forces safe link attributes', function (): void {
    $html = app(ContentSanitizer::class)->sanitize('<a href="https://example.org" target="_self" rel="opener">رابط</a>');

    expect($html)->toContain('href="https://example.org"', 'rel="nofollow ugc noopener noreferrer"', 'target="_blank"')
        ->not->toContain('_self')
        ->and(app(ContentSanitizer::class)->sanitize('<a href="mailto:a@b.dz">بريد</a>'))->toContain('href="mailto:a');
});

it('turns rich text into plain text and excerpts', function (): void {
    $sanitizer = app(ContentSanitizer::class);

    expect($sanitizer->toPlainText('<p>مرحبا&nbsp;<strong>بكم</strong></p><p>في   المنصة</p>'))->toBe('مرحبا بكم في المنصة')
        ->and($sanitizer->excerpt('<p>'.str_repeat('كلمة ', 100).'</p>', 20))->toEndWith('…')
        ->and(mb_strlen($sanitizer->excerpt('<p>'.str_repeat('كلمة ', 100).'</p>', 20)))->toBeLessThanOrEqual(21)
        ->and($sanitizer->sanitize(''))->toBe('');
});

it('drops script and style content from plain text and excerpts', function (): void {
    $sanitizer = app(ContentSanitizer::class);

    expect($sanitizer->excerpt('<p>نص</p><script>alert(1)</script><style>p{color:red}</style><p>آخر</p>'))->toBe('نص آخر');
});

it('normalises Arabic and French text', function (): void {
    $filter = app(BannedWordFilter::class);

    expect($filter->normalize('مُعَلِّمــة'))->toBe('معلمه')
        ->and($filter->normalize('إسلام أمل آمال'))->toBe('اسلام امل امال')
        ->and($filter->normalize('مستشفى'))->toBe('مستشفي')
        ->and($filter->normalize('ÉLÈVE Ça'))->toBe('eleve ca')
        ->and($filter->normalize('رااااائع'))->toBe($filter->normalize('رائع'));
});

it('finds banned words in their Arabic and French forms', function (string $text): void {
    expect(app(BannedWordFilter::class)->containsBannedWord($text))->toBeTrue();
})->with([
    'plain' => ['أنت حقًا قحبة'],
    'harakat' => ['يا قَحْبَة'],
    'tatweel' => ['قحــبة'],
    'ta marbuta as ha' => ['قحبه'],
    'proclitic and article' => ['والقحبة'],
    'proclitic' => ['فقحبة'],
    'stretched letters' => ['قحبببة'],
    'phrase' => ['هذا ابن   الكلب'],
    'french accent' => ['quel enculé'],
    'french without accent' => ['quel ENCULE'],
    'french phrase' => ['nique ta mère'],
]);

it('never matches a banned word inside another word or a neutral text', function (string $text): void {
    expect(app(BannedWordFilter::class)->containsBannedWord($text))->toBeFalse();
})->with([
    'substring fr' => ['la computation du connardisme'],
    'substring ar' => ['مقحبةات'],
    'neutral' => ['شاركنا في حملة تنظيف الحي، كانت تجربة رائعة'],
    'empty' => [''],
]);

it('reads the lists from the settings', function (): void {
    $settings = app(CommunitySettings::class);
    $settings->banned_words_fr = ['tartempion'];
    $settings->save();

    expect(app(BannedWordFilter::class)->containsBannedWord('Tartempion !'))->toBeTrue()
        ->and(app(BannedWordFilter::class)->containsBannedWord('connard'))->toBeFalse();
});

it('validates banned words and plain length in forms', function (): void {
    $rules = ['body' => [new NoBannedWords, new RichTextMaxLength(10)]];

    expect(Validator::make(['body' => '<p>مرحبا</p>'], $rules)->passes())->toBeTrue()
        ->and(Validator::make(['body' => '<p><strong>'.str_repeat('أ', 10).'</strong></p>'], $rules)->passes())->toBeTrue()
        ->and(Validator::make(['body' => '<p>'.str_repeat('أ', 11).'</p>'], $rules)->errors()->first('body'))->toBe(__('community.errors.too_long', ['max' => 10]))
        ->and(Validator::make(['body' => 'يا قحبة'], $rules)->errors()->first('body'))->toBe(__('community.errors.banned_words'));
});

it('extracts and normalises mentions', function (): void {
    $parser = app(MentionParser::class);
    $html = '<p>مرحبا <span data-type="mention" data-id="u-1" data-label="مزيّف" data-char="@">@مزيّف</span> و'
        .'<span data-type="mention" data-id="u-2" data-label="x">@x</span> و<span data-type="other" data-id="u-3">@y</span></p>';

    expect($parser->extractIds($html))->toBe(['u-1', 'u-2']);

    $normalised = $parser->normalize($html, ['u-1' => 'سارة بن علي']);

    expect($normalised)->toContain('data-id="u-1"', 'data-label="سارة بن علي"', '>@سارة بن علي</span>')
        ->not->toContain('مزيّف', 'u-2', 'u-3', 'data-type="other"')
        ->toContain('@x', '@y');
});

it('prepares content with server-side mentions of members who can read the space', function (): void {
    $world = CommunityWorld::create();
    $space = $world->request['a'];
    $mention = fn ($user, string $label = 'مزيّف'): string => '<span data-type="mention" data-id="'.$user->uuid.'" data-label="'.$label.'">@'.$label.'</span>';

    $prepared = app(CommunityContent::class)->prepare(
        '<p>'.$mention($world->moderator['a']).' '.$mention($world->student['b']).' '.$mention($world->outsider['a']).' '.$mention($world->moderator['a']).'</p><script>x</script>',
        'body',
        1000,
        $space,
    );

    expect($prepared->mentionedUserIds)->toBe([$world->moderator['a']->id])
        ->and($prepared->html)->toContain('data-label="'.e($world->moderator['a']->display_name).'"')
        ->not->toContain('مزيّف', $world->student['b']->uuid, $world->outsider['a']->uuid, '<script')
        ->and($prepared->plainText)->toContain('@'.$world->moderator['a']->display_name);
});

it('keeps at most the configured number of mentioned members', function (): void {
    config(['asr.community.mentions_max' => 2]);
    $world = CommunityWorld::create();
    $space = $world->open['a'];
    $users = [$world->owner['a'], $world->moderator['a'], $world->student['a'], $world->outsider['a']];

    $html = '<p>'.collect($users)->map(fn ($user): string => '<span data-type="mention" data-id="'.$user->uuid.'">@x</span>')->implode(' ').'</p>';
    $prepared = app(CommunityContent::class)->prepare($html, 'body', 1000, $space);

    expect($prepared->mentionedUserIds)->toHaveCount(2)
        ->toBe([$world->owner['a']->id, $world->moderator['a']->id]);
});

it('refuses text that is too long or contains a banned word, on the given field', function (): void {
    $world = CommunityWorld::create();
    $content = app(CommunityContent::class);

    expect(fn () => $content->prepare('<p>'.str_repeat('أ', 21).'</p>', 'data.body', 20, $world->open['a']))
        ->toThrow(ValidationException::class)
        ->and(fn () => $content->prepare('<p>يا قحبة</p>', 'data.body', 2000, $world->open['a']))
        ->toThrow(ValidationException::class, __('community.errors.banned_words'))
        ->and($content->checkPlain('  عنوان  ', 'title', 160))->toBe('عنوان')
        ->and($content->checkPlain('   ', 'title', 160))->toBeNull()
        ->and(fn () => $content->checkPlain(str_repeat('a', 161), 'title', 160))->toThrow(ValidationException::class);
});

it('searches active members of the space for the mention picker', function (): void {
    $world = CommunityWorld::create();
    $provider = app(CommunityContent::class)->mentionProvider($world->open['a']);

    $results = $provider->getSearchResults('');

    expect($results)->toHaveKey($world->student['a']->uuid)
        ->toHaveKey($world->muted['a']->uuid)
        ->not->toHaveKey($world->outsider['a']->uuid)
        ->not->toHaveKey($world->banned['a']->uuid)
        ->not->toHaveKey($world->student['b']->uuid)
        ->and(count($results))->toBeLessThanOrEqual(8)
        ->and($provider->getLabels([$world->student['a']->uuid, $world->student['b']->uuid]))
        ->toBe([$world->student['a']->uuid => $world->student['a']->display_name]);
});
