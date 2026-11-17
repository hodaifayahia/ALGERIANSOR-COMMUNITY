<?php

/*
 * Public engagement (Phase 3 contract §8, T5): contact form, newsletter double opt-in, their e-mails and admin
 * notifications, the contact messages and newsletter subscribers resources, and the labels of the engagement
 * section forms. Public copy comes from the owner-approved landing copy.
 */

return [

    'errors' => [
        'rate_limited' => 'محاولات كثيرة متتالية. أعيدوا المحاولة بعد قليل.',
    ],

    'contact' => [
        'success' => 'وصلت رسالتك، وسنرد عليك على بريدك الإلكتروني.',
        'validation' => [
            'consent' => 'يلزم أن توافق على معالجة البيانات لإرسال الرسالة.',
        ],
    ],

    'newsletter' => [
        'success' => 'تحقّق من بريدك: أرسلنا إليك رابطًا لتأكيد اشتراكك، ولن نرسل إليك أي نشرة قبل تأكيده.',
        'validation' => [
            'email' => 'اكتب بريدًا إلكترونيًا صالحًا.',
            'consent' => 'يلزم أن توافق على معالجة بريدك لإتمام الاشتراك.',
        ],
        'mail' => [
            'subject' => 'أكِّد اشتراكك في نشرة برنامج المسؤولية الاجتماعية الجزائرية',
            'greeting' => 'مرحبًا،',
            'intro' => 'تلقّينا طلبًا لاشتراك هذا البريد في النشرة الإخبارية لبرنامج المسؤولية الاجتماعية الجزائرية بجامعة غرداية.',
            'action_intro' => 'لتأكيد اشتراكك، اضغط على الزر أدناه:',
            'button' => 'أكِّد اشتراكي',
            'expiry' => 'ينتهي هذا الرابط بعد مهلة عدد ساعاتها :hours.',
            'ignore' => 'إن لم تطلب هذا الاشتراك فتجاهل هذه الرسالة: لن يُسجَّل بريدك في أي قائمة، وسيُحذف تلقائيًا.',
            'why' => 'وصلتك هذه الرسالة لأن بريدك أُدخل في نموذج الاشتراك على موقع المنصة.',
            'unsubscribe' => 'يمكنك سحب موافقتك في أي وقت عبر الرابط أدناه، فيُمحى بريدك فورًا ولو لم تؤكِّد اشتراكك.',
            'unsubscribe_link' => 'إلغاء الاشتراك ومحو بريدي',
            'signature' => 'فريق برنامج المسؤولية الاجتماعية الجزائرية',
        ],
    ],

    'notifications' => [
        'new_contact' => [
            'title' => 'رسالة تواصل جديدة',
            'body' => 'كتب :name في موضوع «:category».',
            'action' => 'فتح الرسالة',
        ],
    ],

    'admin' => [
        'common' => [
            'not_set' => 'غير محدَّد',
            'more_actions' => 'إجراءات أخرى',
            'status' => 'الحالة',
        ],

        'contact_messages' => [
            'navigation_badge' => 'رسائل جديدة',
            'search_placeholder' => 'ابحث بالاسم أو البريد الإلكتروني أو عنوان الرسالة',
            'empty_state' => [
                'heading' => 'لا توجد رسائل تواصل',
                'description' => 'تظهر هنا الرسائل المرسَلة عبر نموذج التواصل في الموقع العام.',
            ],
            'sections' => [
                'message' => 'الرسالة',
                'sender' => 'المرسِل',
                'handling' => 'المعالجة',
                'consent' => 'الموافقة',
            ],
            'fields' => [
                'name' => 'الاسم',
                'received_at' => 'تاريخ الاستلام',
                'account' => 'حساب العضو',
                'guest' => 'أُرسلت دون تسجيل الدخول',
                'locale' => 'لغة النموذج',
            ],
            'actions' => [
                'reply' => 'الرد عبر البريد الإلكتروني',
                'reply_subject' => 'رد: :subject',
                'mark_in_progress' => 'وضعها قيد المعالجة',
                'mark_answered' => 'وضعها كمُجابة',
                'mark_closed' => 'إغلاقها',
                'mark_spam' => 'وضعها كرسالة مزعجة',
                'status_changed' => 'حُدِّثت الحالة.',
                'assign_to_me' => 'إسنادها إليّ',
                'assigned' => 'أُسندت الرسالة إليك.',
                'note' => 'ملاحظة داخلية',
                'note_help' => 'لا يراها إلا المديرون، ولا تُرسَل إلى المرسِل أبدًا.',
                'note_saved' => 'حُفظت الملاحظة.',
            ],
        ],

        'newsletter_subscribers' => [
            'search_placeholder' => 'ابحث بالبريد الإلكتروني',
            'empty_state' => [
                'heading' => 'لا يوجد مشتركون',
                'description' => 'تظهر هنا العناوين المشتركة عبر نموذج النشرة الإخبارية في الموقع العام.',
            ],
            'sections' => [
                'subscription' => 'الاشتراك',
                'consent' => 'الموافقة',
            ],
            'fields' => [
                'account' => 'حساب العضو',
                'locale' => 'لغة النشرة',
                'subscribed_at' => 'تاريخ الاشتراك',
            ],
            'export' => [
                'label' => 'تصدير المؤكَّدين (CSV)',
                'modal_heading' => 'تصدير المشتركين المؤكَّدين',
                'modal_description' => 'لا يضم الملف إلا العناوين المؤكَّدة (البريد الإلكتروني واللغة وتاريخ التأكيد وإصدار الموافقة) مع رابط إلغاء الاشتراك الخاص بكل مشترك: أدرِج هذا الرابط في كل رسالة ترسلها إليه. احفظ الملف على جهاز محمي واحذفه بعد استعماله.',
                'submit' => 'تنزيل',
                'filename' => 'newsletter-subscribers',
            ],
        ],
    ],

    'section_forms' => [
        'eyebrow' => 'العنوان التمهيدي',
        'newsletter_heading' => 'عنوان النشرة الإخبارية',
        'newsletter_intro' => 'مقدمة النشرة الإخبارية',
        'social_heading' => 'عنوان شبكات التواصل',
        'social_intro' => 'مقدمة شبكات التواصل',
        'news_limit' => 'عدد الأخبار',
        'show_latest_video' => 'عرض أحدث فيديو',
        'show_latest_video_help' => 'الفيديو المحدَّد في ملف الشركة، ولا يُحمَّل من يوتيوب إلا بعد الضغط عليه.',
        'map_heading' => 'عنوان الخريطة',
        'press' => 'جهة الاتصال الصحفية',
        'press_help' => 'يعرض البريد الإلكتروني المخصَّص للصحافة بدل البريد العام، ودون الخريطة.',
        'categories' => 'المواضيع المعروضة',
        'categories_help' => 'اتركه فارغًا لعرض كل المواضيع.',
        'source' => 'موضع النموذج (للإحصاءات)',
        'source_help' => 'حروف لاتينية صغيرة وأرقام وشرطات سفلية فقط، مثل: about_page.',
    ],

];
