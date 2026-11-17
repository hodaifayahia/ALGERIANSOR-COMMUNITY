<?php

return [
    'empty' => 'لا توجد إعلانات حاليًا.',
    'empty_description' => 'ستظهر هنا الإعلانات الموجّهة إليك من الجامعة ومؤسستك والفضاءات التي تنتمي إليها.',
    'list_heading' => 'الإعلانات الجارية',
    'select_prompt' => 'اختر إعلانًا من القائمة لقراءته.',
    'unread' => 'جديد',
    'needs_ack' => 'بانتظار تأكيد اطّلاعك',
    'ack_help' => 'يطلب صاحب الإعلان تأكيد اطّلاعك عليه.',
    'acknowledged_on' => 'أكّدتَ الاطّلاع بتاريخ :date',
    'published_on' => 'نُشر بتاريخ :date',
    'expires_on' => 'ينتهي بتاريخ :date',
    'national' => 'إعلان وطني',
    'attachments' => 'المرفقات',
    'badge_tooltip' => 'إعلانات بانتظار تأكيد اطّلاعك',
    'list_separator' => '، ',

    'actions' => [
        'acknowledge' => 'اطّلعت عليه',
        'back' => 'العودة إلى القائمة',
        'view_all' => 'كل الإعلانات',
    ],

    'flash' => [
        'acknowledged' => 'شكرًا لك، سُجّل تأكيد اطّلاعك.',
        'not_available' => 'هذا الإعلان لم يعد متاحًا.',
    ],

    'widget' => [
        'heading' => 'آخر الإعلانات',
    ],

    'status' => [
        'scheduled' => 'مجدول',
        'active' => 'جارٍ',
        'expired' => 'منتهٍ',
    ],

    'admin' => [
        'empty' => 'لا توجد إعلانات بعد.',
        'national' => 'وطني (كل المؤسسات)',
        'sections' => [
            'content' => 'محتوى الإعلان',
            'audience' => 'الفئة المستهدفة',
            'schedule' => 'النشر والانتهاء',
            'attachments' => 'المرفقات',
        ],
        'fields' => [
            'national' => 'كل المؤسسات (إعلان وطني)',
            'institution_help' => 'اترك الحقل فارغًا لإعلان وطني يصل إلى كل المؤسسات. لا يمكن تغيير المؤسسة بعد الإنشاء.',
            'priority_help' => 'تُرسل الإعلانات العاجلة بالبريد الإلكتروني إلى الجميع مهما كانت تفضيلاتهم.',
            'requires_acknowledgement_help' => 'يُطلب من كل مستهدف الضغط على «اطّلعت عليه»، وتتابع الردود في تقرير الاطّلاع.',
            'audience_locked' => 'أُرسل الإعلان، فلم يعد بالإمكان تغيير الفئة المستهدفة.',
            'teacher_audience_help' => 'تُوجَّه إعلاناتك إلى أعضاء أحد الفضاءات التي تشرف عليها.',
            'publish_at_help' => 'اتركه فارغًا للنشر فورًا؛ يُرسل الإعلان إلى المستهدفين خلال دقائق.',
            'expires_at_help' => 'بعد هذا التاريخ يختفي الإعلان من صفحات الأعضاء. اتركه فارغًا ليبقى ظاهرًا.',
            'attachments_help' => 'الحد الأقصى: :count ملفات (PDF أو Word أو PowerPoint أو Excel أو صور)، بحجم :size م.ب لكل ملف.',
            'target' => 'التحديد',
            'author' => 'الكاتب',
            'not_sent' => 'لم يُرسل بعد',
        ],
        'columns' => [
            'status' => 'الحالة',
            'immediately' => 'فوري',
            'acknowledged' => 'تأكيد الاطّلاع',
            'acknowledged_of' => ':count من :total',
        ],
        'report' => [
            'heading' => 'تقرير الاطّلاع',
            'summary' => 'عدد المستهدفين: :audience · قرؤوه: :read · أكّدوا الاطّلاع: :acknowledged',
            'read' => 'قرأه',
            'not_read' => 'لم يقرأه بعد',
            'not_acknowledged' => 'لم يؤكّد بعد',
            'filter_not_acknowledged' => 'لم يؤكّدوا الاطّلاع',
            'empty' => 'لا يوجد أعضاء في الفئة المستهدفة.',
        ],
    ],

    'validation' => [
        'invalid_target' => 'الاختيار غير صالح لهذا الإعلان.',
        'space_not_moderated' => 'اختر فضاءً تشرف عليه.',
        'expires_after' => 'يجب أن يكون تاريخ الانتهاء لاحقًا لتاريخ النشر.',
    ],

    'notifications' => [
        'published' => [
            'title' => 'إعلان جديد: :title',
            'title_urgent' => 'إعلان عاجل: :title',
            'action' => 'قراءة الإعلان',
        ],
    ],
];
