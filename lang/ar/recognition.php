<?php

/*
| Recognition: points, badges, leaderboard (Phase 8, owner p8-recognition).
*/

return [

    'placeholder' => [
        'heading' => 'الإنجازات قيد الإعداد',
        'description' => 'ستتوفر هذه الصفحة قريبًا.',
    ],

    'sources' => [
        'event_attended' => 'حضور الفعالية: :subject',
        'volunteer_hours' => 'ساعات تطوع معتمدة: :subject',
        'project_accepted' => 'قبول المشروع: :subject',
        'best_answer' => 'أفضل إجابة',
        'manual' => 'تعديل يدوي: :reason',
    ],

    'reason' => 'السبب',

    'points_value' => 'النقاط: :count',

    'widget' => [
        'heading' => 'إنجازاتي',
        'points' => 'مجموع نقاطي',
        'points_month' => 'هذا الشهر: :count',
        'rank' => 'ترتيبي في المؤسسة',
        'rank_value' => 'المرتبة :rank',
        'not_ranked' => 'غير مصنّف بعد',
        'badges' => 'شاراتي',
        'badges_none' => 'لم تنل أي شارة بعد',
    ],

    'achievements' => [
        'points_all' => 'مجموع النقاط',
        'points_month' => 'نقاط هذا الشهر',
        'rank' => 'الترتيب في المؤسسة',
        'not_ranked' => 'اجمع نقاطك الأولى لتظهر في لوحة الصدارة.',
        'earned_heading' => 'شاراتي',
        'earned_empty' => 'لم تنل أي شارة بعد. شارك في الفعاليات والمبادرات لتنال شاراتك الأولى.',
        'awarded_on' => 'مُنحت في :date',
        'locked_heading' => 'شارات في انتظارك',
        'locked_empty' => 'نلت كل الشارات المتاحة. أحسنت!',
        'progress' => 'التقدّم: :value من :threshold',
        'ledger_heading' => 'آخر النقاط',
        'ledger_empty' => 'لا توجد نقاط بعد.',
    ],

    'leaderboard' => [
        'description' => 'ترتيب طلبة المؤسسة حسب النقاط التي جمعوها.',
        'anonymous' => 'عضو',
        'you' => 'أنت',
        'rank' => 'الترتيب',
        'member' => 'العضو',
        'points' => 'النقاط',
        'institution' => 'المؤسسة',
        'empty' => 'لا يوجد ترتيب لهذه الفترة بعد.',
        'your_rank' => 'ترتيبك: :rank',
        'not_ranked' => 'لست مصنّفًا في هذه الفترة بعد.',
    ],

    'badges' => [
        'sections' => [
            'details' => 'الشارة',
            'texts' => 'الاسم والوصف',
            'rule' => 'قاعدة المنح',
        ],
        'rule_help' => 'تُمنح الشارة تلقائيًا عند بلوغ العتبة. اترك المقياس والعتبة فارغين لشارة تُمنح يدويًا فقط.',
        'key_help' => 'معرّف ثابت بأحرف لاتينية صغيرة وأرقام وشرطة سفلية.',
        'manual_only' => 'يدوية',
        'holders' => 'الحاملون',
        'holders_count' => 'عدد الحاملين',
        'holders_empty' => 'لا يحمل أحد هذه الشارة بعد.',
        'automatic' => 'تلقائيًا',
        'colors' => [
            'primary' => 'الأساسي',
            'success' => 'أخضر',
            'warning' => 'برتقالي',
            'danger' => 'أحمر',
            'info' => 'أزرق',
            'gray' => 'رمادي',
        ],
        'actions' => [
            'award' => 'منح الشارة',
            'revoke' => 'سحب الشارة',
            'revoke_description' => 'ستُسحب الشارة من هذا العضو ويُسجَّل ذلك في سجل النشاط.',
        ],
        'toasts' => [
            'awarded' => 'مُنحت الشارة.',
            'revoked' => 'سُحبت الشارة.',
        ],
    ],

    'points' => [
        'adjust' => 'تعديل النقاط',
        'points_help' => 'عدد موجب للإضافة وسالب للخصم.',
        'adjusted' => 'سُجّل تعديل النقاط.',
        'empty' => 'لا توجد قيود نقاط بعد.',
    ],

    'notifications' => [
        'open' => 'عرض إنجازاتي',
        'badge_earned' => [
            'title' => 'نلت شارة جديدة',
            'body' => 'مبارك! نلت شارة «:badge».',
        ],
    ],

    'errors' => [
        'module_off' => 'نظام النقاط والشارات غير مفعّل.',
        'reason_required' => 'يجب ذكر السبب.',
        'zero_points' => 'يجب أن يختلف عدد النقاط عن الصفر.',
        'already_awarded' => 'يحمل هذا العضو الشارة بالفعل.',
        'not_awarded' => 'لا يحمل هذا العضو هذه الشارة.',
        'other_institution' => 'هذا العضو من مؤسسة أخرى.',
        'invalid_member' => 'اختر عضوًا من القائمة.',
    ],

];
