<?php

namespace Database\Seeders;

use App\Enums\ConversationType;
use App\Enums\Role;
use App\Models\Conversation;
use App\Models\ConversationParticipant;
use App\Models\Institution;
use App\Models\Message;
use App\Models\User;
use App\Models\UserProfile;
use App\Support\Institutions\CurrentInstitution;
use Carbon\CarbonImmutable;
use Illuminate\Database\Seeder;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Spatie\Activitylog\Support\ActivityLogStatus;

/**
 * Arabic demo messaging (Phases 5-6 contract §12; DemoUserSeeder::ENVIRONMENTS only): a 1:1 conversation between
 * student@ and teacher@ (8 messages, one PDF attachment) and the group «فريق حملة التشجير» (teacher@ and four students,
 * 12 messages, one edited, one deleted for everyone), both with unread messages for student@; teacher@ gets an open
 * inbox. Models only (no services, so no notifications), unrestricted, activity log off. Deterministic and idempotent:
 * skips when the group exists or when the demo accounts are missing (DemoUserSeeder runs first).
 */
class DemoMessagingSeeder extends Seeder
{
    public const string GROUP_TITLE = 'فريق حملة التشجير';

    /**
     * The 1:1 conversation: [author (teacher|student), text]. The second message carries the PDF.
     *
     * @var list<array{0: string, 1: string}>
     */
    public const array DIRECT = [
        ['student', 'السلام عليكم أستاذ، هل يمكنني الانضمام إلى مبادرة تشجير الحرم الجامعي؟'],
        ['teacher', 'وعليكم السلام، بكل سرور. أرسلت لك دليل المتطوع، اطّلع عليه قبل الحصة الأولى.'],
        ['student', 'شكرًا جزيلًا، سأقرؤه الليلة.'],
        ['student', 'هل نحتاج إلى إحضار أدوات خاصة؟'],
        ['teacher', 'القفازات والقبعات متوفرة، أحضر قارورة ماء فقط.'],
        ['student', 'حسنًا، وما موعد اللقاء؟'],
        ['teacher', 'السبت على الساعة الثامنة صباحًا أمام المكتبة المركزية.'],
        ['teacher', 'لا تنسَ تسجيل ساعاتك التطوعية في المنصة بعد الحصة.'],
    ];

    /**
     * The group: [author (teacher|s0..s3), text]. Message 4 is edited, message 7 deleted for everyone.
     *
     * @var list<array{0: string, 1: string}>
     */
    public const array GROUP = [
        ['teacher', 'مرحبًا بالجميع في فريق حملة التشجير، هنا ننسّق كل ما يخص الحملة.'],
        ['s0', 'شكرًا أستاذ، متحمسون جدًا!'],
        ['s1', 'كم عدد الشتلات المتوفرة حتى الآن؟'],
        ['teacher', 'مئة وعشرون شتلة من النخيل والزيتون، تبرعت بها محافظة الغابات.'],
        ['s2', 'أقترح أن نقسّم الفريق إلى مجموعتين: الحفر والسقي.'],
        ['teacher', 'فكرة ممتازة، ليختر كل واحد منكم المجموعة التي تناسبه.'],
        ['s3', 'رسالة أُرسلت بالخطأ'],
        ['s1', 'هل سنحتاج إلى شاحنة لنقل الشتلات؟'],
        ['teacher', 'نعم، وفّرت الجامعة شاحنة صغيرة يوم الجمعة مساءً.'],
        ['s0', 'سأحضر لافتة الحملة من مكتب النادي.'],
        ['teacher', 'أحسنتم، نلتقي السبت على الساعة الثامنة.'],
        ['s2', 'إن شاء الله، سنكون في الموعد.'],
    ];

    private const int EDITED_INDEX = 4;

    private const string EDITED_BODY = 'أقترح أن نقسّم الفريق إلى ثلاث مجموعات: الحفر والغرس والسقي.';

    private const int DELETED_INDEX = 6;

    public function run(): void
    {
        if (! app()->environment(DemoUserSeeder::ENVIRONMENTS)) {
            $this->command?->warn('DemoMessagingSeeder skipped: demo content is only seeded in the '.implode(', ', DemoUserSeeder::ENVIRONMENTS).' environments.');

            return;
        }

        $activityLog = app(ActivityLogStatus::class);
        $wasLogging = ! $activityLog->disabled();
        $activityLog->disable();

        try {
            $seeded = CurrentInstitution::instance()->runUnrestricted(fn (): bool => DB::transaction(fn (): bool => $this->seed()));
        } finally {
            if ($wasLogging) {
                $activityLog->enable();
            }
        }

        if ($seeded) {
            $this->command?->info(sprintf('Seeded 2 demo conversations and %d messages.', count(self::DIRECT) + count(self::GROUP)));
        }
    }

    protected function seed(): bool
    {
        $institutionId = Institution::primaryId();

        if (Conversation::withoutInstitutionScope()->where('institution_id', $institutionId)->where('title', self::GROUP_TITLE)->exists()) {
            $this->command?->info('The demo conversations already exist: skipping DemoMessagingSeeder.');

            return false;
        }

        $named = User::query()->whereIn('email', DemoUserSeeder::NAMED_ACCOUNTS)->get()->keyBy('email');
        $teacher = $named->get(DemoUserSeeder::NAMED_ACCOUNTS['teacher']);
        $student = $named->get(DemoUserSeeder::NAMED_ACCOUNTS['student']);
        $students = User::query()
            ->where('institution_id', $institutionId)
            ->active()
            ->role(Role::Student->value)
            ->whereNotIn('email', DemoUserSeeder::NAMED_ACCOUNTS)
            ->orderBy('id')
            ->limit(3)
            ->get()
            ->values();

        if (! $teacher instanceof User || ! $student instanceof User || $students->count() < 3) {
            $this->command?->warn('DemoMessagingSeeder skipped: run DemoUserSeeder first (demo teachers and students are missing).');

            return false;
        }

        UserProfile::query()->where('user_id', $teacher->id)->update(['open_inbox' => true]);

        $start = CarbonImmutable::now()->startOfHour()->subDays(3);

        $direct = $this->conversation($institutionId, ConversationType::Direct, null, $student, [$teacher], Conversation::directKey($student, $teacher));
        $people = ['teacher' => $teacher, 'student' => $student];
        $directMessages = $this->messages($direct, self::DIRECT, $people, $start);

        $directMessages[1]->addMediaFromString("%PDF-1.4\n%دليل المتطوع\n1 0 obj\n<<>>\nendobj\ntrailer\n<<>>\n%%EOF")
            ->usingFileName('dalil-al-mutatawwi.pdf')
            ->usingName('دليل المتطوع')
            ->toMediaCollection(Message::ATTACHMENTS_COLLECTION);

        // student@ is the s3 slot of the group, so they have unread messages there too.
        $groupPeople = ['teacher' => $teacher, 's0' => $students[0], 's1' => $students[1], 's2' => $students[2], 's3' => $student];
        $group = $this->conversation($institutionId, ConversationType::Group, self::GROUP_TITLE, $teacher, [$students[0], $students[1], $students[2], $student]);
        $groupMessages = $this->messages($group, self::GROUP, $groupPeople, $start->addDay());

        $groupMessages[self::EDITED_INDEX]->forceFill([
            'body' => self::EDITED_BODY,
            'edited_at' => $groupMessages[self::EDITED_INDEX]->created_at?->addMinutes(3),
        ])->save();
        $groupMessages[self::DELETED_INDEX]->forceFill(['body' => null])->save();
        $groupMessages[self::DELETED_INDEX]->delete();

        // Read positions: student@ read the first half of each conversation; everyone else read everything.
        foreach ([[$direct, $directMessages], [$group, $groupMessages]] as [$conversation, $messages]) {
            ConversationParticipant::query()->where('conversation_id', $conversation->id)->update(['last_read_message_id' => end($messages)->id]);
            ConversationParticipant::query()
                ->where('conversation_id', $conversation->id)
                ->where('user_id', $student->id)
                ->update(['last_read_message_id' => $messages[intdiv(count($messages), 2) - 1]->id]);
        }

        return true;
    }

    /**
     * @param  list<User>  $members
     */
    private function conversation(int $institutionId, ConversationType $type, ?string $title, User $owner, array $members, ?string $directKey = null): Conversation
    {
        $conversation = Conversation::query()->create([
            'institution_id' => $institutionId,
            'type' => $type,
            'title' => $title,
            'created_by' => $owner->id,
            'direct_key' => $directKey,
        ]);

        foreach ([$owner, ...$members] as $index => $user) {
            ConversationParticipant::query()->create([
                'conversation_id' => $conversation->id,
                'user_id' => $user->id,
                'is_admin' => $type === ConversationType::Group && $index === 0,
                'joined_at' => now()->subDays(4),
            ]);
        }

        return $conversation;
    }

    /**
     * @param  list<array{0: string, 1: string}>  $lines
     * @param  array<string, User>  $people
     * @return list<Message>
     */
    private function messages(Conversation $conversation, array $lines, array $people, CarbonImmutable $start): array
    {
        $messages = [];

        foreach ($lines as $index => [$author, $text]) {
            $at = Carbon::instance($start->addMinutes(17 * $index));
            $message = new Message([
                'institution_id' => $conversation->institution_id,
                'conversation_id' => $conversation->id,
                'user_id' => $people[$author]->id,
                'body' => $text,
            ]);
            $message->created_at = $at;
            $message->updated_at = $at;
            $message->save();
            $messages[] = $message;
        }

        $conversation->forceFill(['last_message_at' => end($messages)->created_at])->save();

        return $messages;
    }
}
