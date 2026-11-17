<?php

/*
 * Admin form labels and help texts of the narrative section types (Phase 3 contract §11.1, owner: T2):
 * hero, who we are, partnership, feature tour, audiences, how it works, live impact, featured now, app showcase,
 * final call to action, values block, pillars, page header, use cases, benefits and free text.
 */

return [

    'common' => [
        'eyebrow' => 'العنوان التمهيدي (سطر قصير فوق العنوان)',
        'key' => 'المعرّف',
        'key_help' => 'حروف لاتينية صغيرة وأرقام وشرطات سفلية، دون تكرار في القائمة، مثل: sign_up.',
        'title' => 'العنوان',
        'text' => 'النص',
        'label' => 'التسمية',
        'cta' => 'نص الزر',
        'cta_href' => 'رابط الزر',
        'more_href' => 'رابط «اعرف المزيد»',
        'primary_cta' => 'نص الزر الرئيسي',
        'primary_href' => 'رابط الزر الرئيسي',
        'secondary_cta' => 'نص الزر الثاني',
        'secondary_href' => 'رابط الزر الثاني',
        'feature_flag' => 'الوحدة المرتبطة',
        'feature_flag_help' => 'ما دامت هذه الوحدة غير متاحة، يظهر العنصر بعبارة «قريبًا» ودون رابط.',
        'limit' => 'عدد العناصر المعروضة',
        'company_profile_help' => 'تُحرَّر نصوص المؤسسة في هذا القسم من صفحة الملف التعريفي للمؤسسة.',
    ],

    'modules' => [
        'community' => 'المجتمع',
        'events' => 'الفعاليات',
        'initiatives' => 'المبادرات',
        'projects' => 'مشاريع المستقبل',
        'incubator' => 'الحاضنة',
        'talents' => 'المواهب',
        'academy' => 'أكاديمية ASR',
        'messaging' => 'الرسائل',
        'gamification' => 'الشارات والشهادات',
        'partners' => 'الشركاء',
        'news' => 'الأخبار',
        'agreements' => 'الاتفاقيات',
        'announcements' => 'الإعلانات',
    ],

    'screens' => [
        'feed' => 'آخر المنشورات',
        'qr_ticket' => 'تذكرة برمز QR',
        'hours_logging' => 'تسجيل الساعات',
        'chat' => 'المحادثة',
        'badges' => 'الشارات',
    ],

    'hero' => [
        'variants' => 'صيغ العنوان الرئيسي',
        'variant_a' => 'الصيغة أ (الافتراضية)',
        'variant_b' => 'الصيغة ب (اختبار العنوان)',
        'variants_help' => 'لا تظهر الصيغة ب إلا عند تفعيل اختبار العنوان في إعدادات الموقع العام.',
        'headline' => 'العنوان الرئيسي',
        'explanation' => 'الشرح',
        'primary_cta' => 'نص زر الانضمام',
        'promise' => 'الوعد',
        'primary_cta_signed_in' => 'نص الزر للأعضاء المسجّلين دخولهم',
        'secondary_cta' => 'نص زر التطبيق',
        'secondary_cta_prerelease' => 'نص زر التطبيق قبل إطلاقه',
        'video_label' => 'وصف فيديو الخلفية',
        'images_alt' => 'وصف الصور الميدانية',
        'show_counters' => 'عرض العدّادات الحية',
        'counter_metrics' => 'العدّادات المعروضة (أربعة على الأكثر)',
        'mockup_screens' => 'شاشات التطبيق المعروضة في الهواتف (ثلاث على الأكثر)',
        'media' => 'الصور والفيديو',
        'media_help' => 'إن لم تُرفع صورة غلاف، تظهر الصورة الافتراضية. يُعرض الفيديو دون صوت، وفقط مع اتصال سريع وإذا سمح الزائر بالحركة.',
    ],

    'who_we_are' => [
        'mission_label' => 'تسمية الرسالة',
        'vision_label' => 'تسمية الرؤية',
        'values_heading' => 'عنوان القيم',
        'story_heading' => 'عنوان القصة',
        'about_link' => 'نص رابط صفحة «من نحن»',
    ],

    'partnership' => [
        'diagram_label' => 'وصف مخطط الشراكة',
        'parties' => 'الأطراف',
        'party' => [
            'faculty' => 'الكلية (الجامعة)',
            'algeriansor' => 'ALGERIANSOR COMMUNITY',
            'students' => 'الطلبة',
        ],
        'party_help' => 'يُؤخذ اسم الكلية من الكلية الرائدة المختارة في صفحة الملف التعريفي للمؤسسة متى حُدِّدت.',
        'name' => 'الاسم',
        'role' => 'الدور',
        'detail' => 'التفاصيل',
        'agreement_label' => 'تسمية حالة الاتفاقية',
        'agreement_link' => 'نص رابط الاتفاقية',
        'show_agreement_badge' => 'عرض حالة الاتفاقية',
    ],

    'feature_tour' => [
        'tablist_label' => 'وصف قائمة التبويبات',
        'tabs' => 'التبويبات',
        'href' => 'رابط التبويب',
        'bullets' => 'النقاط الرئيسية',
        'tab_keys' => 'التبويبات المعروضة في هذه الصفحة',
        'tab_keys_help' => 'اتركها فارغة لعرض كل التبويبات بترتيب القائمة.',
    ],

    'audiences' => [
        'cards' => 'البطاقات',
        'value' => 'الفائدة لهذه الفئة',
    ],

    'how_it_works' => [
        'steps' => 'الخطوات',
        'video_heading' => 'عنوان الفيديو',
        'show_video' => 'عرض الفيديو التعريفي',
        'show_video_help' => 'يُضبط رابط الفيديو في صفحة الملف التعريفي للمؤسسة، ولا يُحمَّل شيء من يوتيوب قبل نقر الزائر.',
    ],

    'live_impact' => [
        'metrics_help' => 'لا يظهر الرقم الذي لا تتوفر له بيانات أو يقل عن حد النشر.',
        'charts' => 'الرسوم البيانية المعروضة',
        'show_report_link' => 'عرض رابط صفحة الأثر',
    ],

    'featured_now' => [
        'show_events' => 'عرض الفعاليات القادمة',
        'show_opportunities' => 'عرض الفرص المفتوحة',
        'show_story' => 'عرض أحدث قصة أثر',
    ],

    'app_showcase' => [
        'screens' => 'الشاشات',
        'screen' => 'الشاشة',
        'advantages_heading' => 'عنوان المزايا',
        'advantages' => 'المزايا',
        'prerelease' => 'قبل الإطلاق',
        'prerelease_badge' => 'الشارة',
        'prerelease_heading' => 'العنوان',
        'prerelease_text' => 'النص',
        'prerelease_cta' => 'نص الزر (الاشتراك في النشرة الإخبارية)',
    ],

    'final_cta' => [
        'text' => 'النص',
        'join' => 'نص الزر الرئيسي',
        'primary_href' => 'رابط الزر الرئيسي',
        'secondary_label' => 'نص الزر الثاني',
        'secondary_href' => 'رابط الزر الثاني',
        'secondary_help' => 'إن لم يُحدَّد زر ثانٍ، يظهر زرّا التطبيق والتواصل.',
        'download' => 'نص زر التطبيق',
        'download_prerelease' => 'نص زر التطبيق قبل إطلاقه',
        'contact' => 'نص زر التواصل',
    ],

    'values_block' => [
        'help' => 'يعرض هذا القسم الآية والحديث من ملف القيم المعتمد، ولا يُحرَّر هنا إلا عنوانه.',
    ],

    'pillars' => [
        'items' => 'الركائز',
        'code' => 'الرمز المختصر',
        'name' => 'الاسم',
        'value' => 'الوصف',
        'href' => 'الرابط',
    ],

    'page_hero' => [
        'image' => 'الصورة التوضيحية',
        'note' => 'ملاحظة تحت الأزرار',
    ],

    'use_cases' => [
        'items' => 'الأمثلة',
        'cause' => 'القضية المرتبطة',
        'image' => 'الصورة التوضيحية',
    ],

    'benefits' => [
        'items' => 'المكاسب',
    ],

    'rich_text' => [
        'body' => 'النص',
        'body_help' => 'تنسيق Markdown محدود: فقرات، و**غامق**، و*مائل*، وقوائم، وروابط. تُحذف شيفرات HTML.',
    ],

];
