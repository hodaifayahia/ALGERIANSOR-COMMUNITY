<?php

/*
 * Admin dashboard insights and the Reports page (Phase 9 contract §6.2, §8.1-8.2, §11). Owner: p9-insights.
 */
return [
    'kpis' => [
        'heading' => 'مؤشرات النشاط',
        'description' => 'أرقام المؤسسة المعروضة خلال الأشهر الأخيرة.',
        'members' => 'الأعضاء النشطون',
        'posts_30d' => 'منشورات آخر 30 يومًا',
        'events_held_30d' => 'فعاليات أُقيمت خلال 30 يومًا',
        'attendance_30d' => 'حضور مسجّل خلال 30 يومًا',
        'volunteer_hours' => 'ساعات التطوع المعتمدة',
        'projects_active' => 'المشاريع الجارية',
        'certificates' => 'الشهادات الصادرة',
    ],
    'trends' => [
        'heading' => 'تطوّر النشاط',
        'description' => 'الاتجاهات الشهرية خلال الاثني عشر شهرًا الأخيرة.',
        'posts' => 'المنشورات',
        'check_ins' => 'تسجيلات الحضور',
        'volunteer_hours' => 'ساعات التطوع المعتمدة',
        'new_members' => 'الأعضاء الجدد',
        'month' => 'الشهر',
    ],
    'reports' => [
        'description' => 'صدّر بيانات المؤسسة المعروضة في ملفات CSV أو Excel، وستصلك الملفات في الإشعارات عند جاهزيتها.',
        'none' => 'لا تتوفر لديك صلاحية أي تصدير حاليًا.',
        'members' => [
            'title' => 'الأعضاء',
            'description' => 'قائمة الأعضاء وحالة حساباتهم وانتماءاتهم الأكاديمية.',
        ],
        'attendance' => [
            'title' => 'حضور الفعاليات',
            'description' => 'التسجيلات في الفعاليات ومواعيد تسجيل الحضور.',
        ],
        'volunteer_hours' => [
            'title' => 'ساعات التطوع',
            'description' => 'الساعات المصرّح بها في كل مبادرة وحالة اعتمادها.',
        ],
        'projects' => [
            'title' => 'المشاريع',
            'description' => 'مشاريع الطلبة وحالاتها وفرقها.',
        ],
        'certificates' => [
            'title' => 'الشهادات',
            'description' => 'الشهادات الصادرة ورموز التحقق منها وحالة إلغائها.',
        ],
        'records' => [
            'attendance' => 'تسجيلات الحضور',
            'volunteer_hours' => 'ساعات التطوع',
            'projects' => 'المشاريع',
            'certificates' => 'الشهادات',
        ],
    ],
];
