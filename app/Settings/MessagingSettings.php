<?php

namespace App\Settings;

/**
 * Messaging settings (group `messaging`, Phases 5-6 contract §3), edited by national administrators on
 * ManageMessagingSettings: the maximum size of one message attachment and whether students may message other
 * students they share a space, an event or an initiative with (MessagingAccess).
 */
class MessagingSettings extends AsrSettings
{
    public int $attachment_max_kb;

    public bool $students_can_message_students;

    public static function group(): string
    {
        return 'messaging';
    }

    /**
     * @return array{attachment_max_kb: int, students_can_message_students: bool}
     */
    public static function defaults(): array
    {
        return [
            'attachment_max_kb' => 5120,
            'students_can_message_students' => true,
        ];
    }

    /**
     * Maximum size of one attachment in kilobytes (512–20480).
     */
    public static function attachmentMaxKb(): int
    {
        return min(20480, max(512, (int) static::valueOrDefault('attachment_max_kb')));
    }

    public static function studentsCanMessageStudents(): bool
    {
        return (bool) static::valueOrDefault('students_can_message_students');
    }
}
