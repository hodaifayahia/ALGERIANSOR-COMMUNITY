<?php

return [

    /*
    | Community module (Phase 4) — shared strings owned by the core. Feature strings live in spaces.php, posts.php,
    | comments.php, moderation.php and community-admin.php.
    */

    'nav' => [
        'feed' => 'مجتمعي',
        'spaces' => 'الفضاءات والنوادي',
        'space' => 'الفضاء',
        'post' => 'المنشور',
    ],

    'access_help' => [
        'open' => 'يمكن لأي عضو من مؤسستك الانضمام مباشرة وقراءة المنشورات.',
        'request' => 'يُرسَل طلب الانضمام إلى مسؤول الفضاء أو منسّقيه للموافقة عليه.',
        'invite' => 'لا يظهر هذا الفضاء إلا لأعضائه ومن تلقّى دعوة للانضمام إليه.',
    ],

    'common' => [
        'members_count' => 'الأعضاء: :count',
        'reading_minutes' => 'مدة القراءة بالدقائق: :minutes',
        'empty_heading' => 'لا شيء هنا بعد',
        'empty_description' => 'سيظهر المحتوى هنا فور توفّره.',
        'edited' => 'معدَّل',
        'deleted_member' => 'عضو محذوف',
    ],

    'errors' => [
        'banned_words' => 'يحتوي النص على عبارات غير مقبولة في المجتمع. يُرجى تعديله ثم إعادة المحاولة.',
        'too_long' => 'النص طويل جدًا. الحد الأقصى لعدد الأحرف: :max.',
        'rate_limited' => 'لقد أجريت هذه العملية مرات كثيرة في وقت قصير. يُرجى المحاولة بعد قليل.',
        'muted' => 'تمّ كتم مشاركتك في هذا الفضاء مؤقتًا، فلا يمكنك النشر أو التعليق حاليًا.',
        'banned' => 'لم يعد بإمكانك المشاركة في هذا الفضاء.',
        'comments_closed' => 'التعليقات مغلقة على هذا المنشور.',
        'poll_closed' => 'انتهى التصويت على هذا الاستطلاع.',
        'not_member' => 'انضمّ إلى الفضاء أولًا للمشاركة فيه.',
        'already_reported' => 'سبق أن أبلغت عن هذا المحتوى، وبلاغك قيد المراجعة.',
        'not_allowed' => 'لا يمكنك القيام بهذا الإجراء.',
    ],

    'notifications' => [
        'mentioned' => [
            'title' => 'أشار إليك :name',
            'body_post' => 'في المنشور «:title» ضمن فضاء :space.',
            'body_comment' => 'في تعليق على المنشور «:title» ضمن فضاء :space.',
            'action' => 'عرض',
        ],
    ],

];
