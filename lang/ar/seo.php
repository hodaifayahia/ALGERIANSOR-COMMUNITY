<?php

/*
 * Head metadata of the public site (Phase 3 contract §5): page names used as title fallbacks and in breadcrumbs,
 * titles and descriptions of the legal pages, and the alternative text of Open Graph images.
 */
return [
    'pages' => [
        'home' => 'الرئيسية',
        'about' => 'عن البرنامج',
        'app' => 'تطبيق أندرويد',
        'for_students' => 'للطلبة',
        'for_teachers' => 'للأساتذة',
        'for_partners' => 'للشركاء',
        'impact' => 'الأثر',
        'media_kit' => 'الملف الإعلامي',
        'contact' => 'اتصل بنا',
    ],

    'legal' => [
        'privacy' => [
            'title' => 'سياسة الخصوصية',
            'description' => 'البيانات الشخصية التي تعالجها منصة المسؤولية الاجتماعية الجزائرية، وأغراض معالجتها ومدد الاحتفاظ بها، وحقوقكم بموجب القانون 18-07.',
        ],
        'terms' => [
            'title' => 'شروط الاستخدام',
            'description' => 'القواعد التي تنظّم استعمال منصة المسؤولية الاجتماعية الجزائرية وحسابات أعضائها.',
        ],
        'cookies' => [
            'title' => 'ملفات تعريف الارتباط',
            'description' => 'كل ما تحفظه المنصة في متصفحكم: الغرض منه ومدة بقائه ومتى يتطلب موافقتكم.',
        ],
    ],

    'og' => [
        'alt' => ':title — :site',
    ],
];
