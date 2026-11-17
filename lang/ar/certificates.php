<?php

/*
| Certificates and their public verification (Phase 8 contract §8, ADR P8-K). Owner: p8-talents.
*/

return [

    'placeholder' => [
        'heading' => 'الشهادات قيد الإعداد',
        'description' => 'ستتوفر هذه الصفحة قريبًا.',
    ],

    'titles' => [
        'event_attendance' => 'شهادة حضور: :subject',
        'volunteer_hours' => 'شهادة تطوع: :subject',
        'project_accepted' => 'شهادة مشروع: :subject',
        'manual' => 'شهادة تقدير',
    ],

    'mine' => [
        'empty' => 'لا توجد لديك شهادات بعد',
        'empty_help' => 'تصدر الشهادات بعد حضور الفعاليات واعتماد ساعات التطوع وقبول المشاريع.',
        'issued_on' => 'تاريخ الإصدار: :date',
        'print' => 'طباعة',
        'copy_link' => 'نسخ رابط التحقق',
        'copied' => 'نُسخ الرابط',
    ],

    'print' => [
        'language' => 'لغة الشهادة',
        'print' => 'طباعة',
        'heading' => 'شهادة',
        'awarded_to' => 'تُمنح هذه الشهادة إلى',
        'sentences' => [
            'event_attendance' => 'تقديرًا لحضوره ومشاركته الفاعلة.',
            'volunteer_hours' => 'تقديرًا لعطائه التطوعي وخدمته للمجتمع.',
            'project_accepted' => 'تقديرًا لمساهمته في مشروع ذي أثر اجتماعي.',
            'manual' => 'عرفانًا بجهوده وإسهامه في المسؤولية الاجتماعية.',
        ],
        'hours' => 'عدد ساعات التطوع: :hours',
        'issued_on' => 'صدرت بتاريخ :date',
        'verify_hint' => 'للتحقق من صحة هذه الشهادة امسح الرمز أو زر الرابط:',
        'qr_label' => 'رمز QR للتحقق من الشهادة',
        'revoked' => 'شهادة ملغاة',
    ],

    'verify' => [
        'title' => 'تحقّق من الشهادة',
        'intro' => 'أدخل رمز الشهادة المطبوع عليها للتأكد من صحتها.',
        'code_label' => 'رمز الشهادة',
        'submit' => 'تحقّق',
        'holder' => 'صاحب الشهادة',
        'certificate_title' => 'عنوان الشهادة',
        'statuses' => [
            'valid' => 'هذه الشهادة صالحة.',
            'revoked' => 'أُلغيت هذه الشهادة.',
            'not_found' => 'لم نعثر على شهادة بهذا الرمز.',
        ],
    ],

    'admin' => [
        'sections' => [
            'details' => 'بيانات الشهادة',
            'verification' => 'التحقق',
        ],
        'columns' => [
            'holder' => 'صاحب الشهادة',
            'issued_at' => 'تاريخ الإصدار',
            'issued_by' => 'أصدرها',
            'hours' => 'ساعات التطوع',
            'revoked_at' => 'تاريخ الإلغاء',
            'verify_url' => 'رابط التحقق',
        ],
        'fields' => [
            'event_id' => 'الفعالية',
            'initiative_id' => 'المبادرة',
            'project_id' => 'المشروع',
            'holder' => 'العضو',
            'title' => 'عنوان الشهادة',
            'reason' => 'سبب الإلغاء',
        ],
        'actions' => [
            'issueForEvent' => 'شهادات فعالية',
            'issueForEvent_help' => 'تصدر شهادة حضور لكل من سُجّل حضوره في الفعالية، ولا تتكرر لمن نالها سابقًا.',
            'issueForInitiative' => 'شهادات مبادرة',
            'issueForInitiative_help' => 'تصدر شهادة تطوع لكل متطوع له ساعات معتمدة، وتذكر مجموع ساعاته.',
            'issueForProject' => 'شهادات مشروع',
            'issueForProject_help' => 'تصدر شهادة لكل عضو في فريق مشروع مقبول.',
            'issueManual' => 'شهادة لعضو',
            'revoke' => 'إلغاء',
            'revoke_heading' => 'إلغاء الشهادة',
            'revoke_description' => 'تبقى الشهادة قابلة للتحقق وتظهر «ملغاة»، ولا يُعرض السبب للعموم.',
            'print' => 'طباعة',
            'verify' => 'صفحة التحقق',
        ],
        'notifications' => [
            'issued' => '{0} لم تصدر أي شهادة جديدة.|{1} صدرت شهادة واحدة.|{2} صدرت شهادتان.|[3,10] صدرت :count شهادات.|[11,*] صدرت :count شهادة.',
            'issued_one' => 'صدرت الشهادة.',
            'revoked' => 'أُلغيت الشهادة.',
        ],
    ],

    'notifications' => [
        'issued' => [
            'title' => 'صدرت لك شهادة جديدة',
            'action' => 'عرض شهاداتي',
        ],
    ],

    'errors' => [
        'not_eligible' => 'لا يستوفي هذا العضو شروط الحصول على الشهادة.',
        'already_revoked' => 'هذه الشهادة ملغاة بالفعل.',
        'reason_required' => 'يجب ذكر سبب الإلغاء.',
        'title_required' => 'يجب كتابة عنوان الشهادة بالعربية.',
        'other_institution' => 'لا يمكنك إصدار شهادات لنشاط مؤسسة أخرى.',
        'project_not_showcased' => 'لا تصدر الشهادات إلا لمشروع مقبول.',
    ],

];
