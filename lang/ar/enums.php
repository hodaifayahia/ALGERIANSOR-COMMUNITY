<?php

return [

    'role' => [
        'admin' => 'مدير المنصة',
        'institution_admin' => 'مدير المؤسسة الجامعية',
        'teacher' => 'أستاذ',
        'student' => 'طالب',
        'partner' => 'شريك',
        'media_cell' => 'خلية الإعلام والاتصال',
    ],

    'member_type' => [
        'student' => 'طالب',
        'teacher' => 'أستاذ',
        'staff' => 'موظف',
        'alumni' => 'خرّيج',
    ],

    'organization_type' => [
        'company' => 'شركة',
        'startup' => 'مؤسسة ناشئة',
        'association' => 'جمعية',
        'ngo' => 'منظمة غير حكومية',
        'cooperative' => 'تعاونية',
        'foundation' => 'مؤسسة خيرية',
        'public_institution' => 'هيئة عمومية',
        'media' => 'وسيلة إعلام',
        'training' => 'هيئة تكوين',
        'other' => 'أخرى',
    ],

    'partner_tier' => [
        'strategic' => 'شريك استراتيجي',
        'supporting' => 'شريك داعم',
        'media' => 'شريك إعلامي',
    ],

    'partner_application_status' => [
        'pending' => 'قيد المراجعة',
        'approved' => 'مقبول',
        'rejected' => 'مرفوض',
    ],

    'partnership_interest' => [
        'host_volunteers' => 'استقبال متطوعين',
        'publish_opportunities' => 'نشر فرص تدريب أو تطوع',
        'sponsor' => 'رعاية فعاليات أو تحديات',
        'expertise' => 'تقديم الخبرة والإرشاد',
        'media_coverage' => 'التغطية الإعلامية',
        'other' => 'أخرى',
    ],

    'organization_member_role' => [
        'owner' => 'المسؤول عن الحساب',
        'member' => 'عضو',
    ],

    'academic_level' => [
        'l1' => 'السنة الأولى ليسانس',
        'l2' => 'السنة الثانية ليسانس',
        'l3' => 'السنة الثالثة ليسانس',
        'm1' => 'السنة الأولى ماستر',
        'm2' => 'السنة الثانية ماستر',
        'phd' => 'دكتوراه',
    ],

    'academic_cycle' => [
        'licence' => 'ليسانس',
        'master' => 'ماستر',
        'doctorate' => 'دكتوراه',
    ],

    'account_status' => [
        'pending' => 'قيد المراجعة',
        'active' => 'نشط',
        'suspended' => 'موقوف',
        'rejected' => 'مرفوض',
    ],

    'locale' => [
        'ar' => 'العربية',
        'fr' => 'الفرنسية',
        'en' => 'الإنجليزية',
    ],

    'profile_visibility' => [
        'public' => 'عام',
        'platform' => 'أعضاء المنصة فقط',
        'private' => 'خاص',
    ],

    'profile_visibility_description' => [
        'public' => 'يظهر ملفك في الدليل العام للمواهب، ويمكن لأي زائر الاطلاع عليه.',
        'platform' => 'لا يطّلع على ملفك إلا الأعضاء المسجّلون في المنصة.',
        'private' => 'ملفك محجوب عن الجميع باستثناء إدارة البرنامج.',
    ],

    /*
    | الموقع العام (المرحلة 3).
    */
    'public_page_key' => [
        'home' => 'الصفحة الرئيسية',
        'about' => 'من نحن',
        'app' => 'التطبيق',
        'for_students' => 'للطلبة',
        'for_teachers' => 'للأساتذة',
        'for_partners' => 'للشركاء',
        'impact' => 'الأثر',
        'media_kit' => 'الملف الإعلامي',
        'contact' => 'اتصل بنا',
    ],

    'legal_page_key' => [
        'privacy' => 'سياسة الخصوصية',
        'terms' => 'شروط الاستخدام',
        'cookies' => 'سياسة ملفات تعريف الارتباط',
    ],

    'section_type' => [
        'hero' => 'الواجهة الرئيسية',
        'who_we_are' => 'من نحن',
        'partnership' => 'الشراكة',
        'feature_tour' => 'جولة في خدمات المنصة',
        'audiences' => 'الفئات المستهدفة',
        'how_it_works' => 'كيف تعمل المنصة',
        'live_impact' => 'الأثر المباشر',
        'featured_now' => 'مختارات الآن',
        'app_showcase' => 'عرض التطبيق',
        'final_cta' => 'دعوة ختامية إلى المشاركة',
        'values_block' => 'القيم',
        'pillars' => 'الركائز',
        'page_hero' => 'ترويسة الصفحة',
        'use_cases' => 'أمثلة الاستخدام',
        'benefits' => 'المزايا',
        'rich_text' => 'نص حر',
        'testimonials' => 'الشهادات',
        'partners' => 'الشركاء',
        'team' => 'الفريق',
        'media_mentions' => 'في وسائل الإعلام',
        'faq' => 'الأسئلة الشائعة',
        'story_timeline' => 'قصتنا ومسيرتنا',
        'mission_vision_values' => 'الرسالة والرؤية والقيم',
        'asr_concept' => 'مفهوم البرنامج',
        'agreement' => 'اتفاقية الشراكة',
        'app_download' => 'تنزيل التطبيق',
        'install_guide' => 'دليل التثبيت',
        'app_requirements' => 'متطلبات التشغيل',
        'app_permissions' => 'أذونات التطبيق',
        'app_releases' => 'سجل الإصدارات',
        'app_troubleshooting' => 'حل المشكلات',
        'impact_reports' => 'تقارير الأثر',
        'brand_assets' => 'الشعارات وعناصر الهوية',
        'brand_colors' => 'ألوان الهوية البصرية',
        'official_descriptions' => 'النصوص التعريفية الرسمية',
        'press_photos' => 'صور صحفية',
        'fact_sheet' => 'البطاقة التعريفية',
        'contact_form' => 'نموذج الاتصال',
        'contact_details' => 'معلومات الاتصال',
        'news_social' => 'الأخبار ومواقع التواصل',
        'newsletter_signup' => 'الاشتراك في النشرة الإخبارية',
        'partner_application_form' => 'طلب الشراكة',
    ],

    'section_empty_behaviour' => [
        'hide' => 'إخفاء القسم',
        'empty_state' => 'عرض رسالة توضيحية',
    ],

    'section_source' => [
        'live' => 'بيانات حية',
        'showcase' => 'محتوى تجريبي',
        'static' => 'محتوى ثابت',
        'empty' => 'بلا بيانات',
    ],

    'faq_category' => [
        'general' => 'عامة',
        'students' => 'الطلبة',
        'teachers' => 'الأساتذة',
        'partners' => 'الشركاء',
        'app' => 'التطبيق',
        'privacy' => 'الخصوصية',
    ],

    'testimonial_audience' => [
        'student' => 'طالب',
        'teacher' => 'أستاذ',
        'partner' => 'شريك',
        'alumni' => 'خرّيج',
    ],

    'testimonial_status' => [
        'pending' => 'قيد المراجعة',
        'approved' => 'مقبولة',
        'rejected' => 'مرفوضة',
        'archived' => 'مؤرشفة',
    ],

    'team_group' => [
        'community' => 'فريق ALGERIANSOR COMMUNITY',
        'university' => 'منسقو جامعة غرداية',
    ],

    'media_mention_kind' => [
        'press' => 'صحافة مكتوبة',
        'online' => 'صحافة إلكترونية',
        'tv' => 'تلفزيون',
        'radio' => 'إذاعة',
        'podcast' => 'بودكاست',
    ],

    'agreement_status' => [
        'proposed' => 'مقترحة',
        'under_negotiation' => 'قيد التفاوض',
        'signed' => 'موقَّعة',
        'active' => 'سارية المفعول',
        'expired' => 'منتهية الصلاحية',
        'terminated' => 'مفسوخة',
    ],

    'agreement_type' => [
        'framework' => 'اتفاقية إطار',
        'partnership' => 'اتفاقية شراكة',
        'mou' => 'مذكرة تفاهم',
    ],

    'app_release_status' => [
        'draft' => 'مسودة',
        'published' => 'منشور',
        'withdrawn' => 'مسحوب',
    ],

    'contact_category' => [
        'student' => 'سؤال طالب',
        'teacher' => 'سؤال أستاذ',
        'partnership' => 'شراكة',
        'press' => 'صحافة وإعلام',
        'technical' => 'مشكلة تقنية',
    ],

    'contact_message_status' => [
        'new' => 'جديدة',
        'in_progress' => 'قيد المعالجة',
        'answered' => 'تمّ الرد عليها',
        'closed' => 'مغلقة',
        'spam' => 'رسالة مزعجة',
    ],

    'newsletter_subscription_status' => [
        'pending' => 'بانتظار التأكيد',
        'confirmed' => 'مؤكَّد',
    ],

    'public_metric' => [
        'members' => 'الأعضاء',
        'students' => 'الطلبة',
        'teachers' => 'الأساتذة',
        'staff' => 'الموظفون',
        'verified_hours' => 'ساعات التطوع الموثَّقة',
        'initiatives_completed' => 'المبادرات المنجزة',
        'beneficiaries' => 'المستفيدون',
        'partners' => 'الشركاء',
        'projects_incubated' => 'المشاريع المحتضنة',
        'app_downloads' => 'تنزيلات التطبيق',
    ],

    'public_chart' => [
        'hours_per_month' => 'الساعات الموثَّقة شهريًا',
        'members_by_faculty' => 'الأعضاء حسب الكلية',
        'initiatives_per_sdg' => 'المبادرات حسب أهداف التنمية المستدامة',
    ],

    'conversion_event_type' => [
        'page_view' => 'مشاهدة صفحة',
        'hero_impression' => 'ظهور الواجهة الرئيسية',
        'cta_join' => 'نقرة على «انضم»',
        'cta_download_app' => 'نقرة على «نزّل التطبيق»',
        'cta_become_partner' => 'نقرة على «كن شريكًا»',
        'cta_contact' => 'نقرة على «اتصل بنا»',
        'cta_newsletter' => 'نقرة على «النشرة الإخبارية»',
        'apk_download' => 'تنزيل ملف التطبيق',
        'sign_up' => 'إنشاء حساب',
        'newsletter_subscribed' => 'اشتراك في النشرة الإخبارية',
        'newsletter_confirmed' => 'تأكيد الاشتراك في النشرة الإخبارية',
        'contact_submitted' => 'إرسال رسالة عبر نموذج الاتصال',
        'partner_application_submitted' => 'إرسال طلب شراكة',
        'app_login' => 'تسجيل الدخول من التطبيق',
    ],

    'hero_experiment_mode' => [
        'single' => 'نسخة واحدة',
        'split' => 'اختبار مقارن بين نسختين',
    ],

    'space_kind' => [
        'community' => 'فضاء',
        'club' => 'نادٍ',
    ],

    'space_access' => [
        'open' => 'مفتوح',
        'request' => 'بطلب انضمام',
        'invite' => 'بدعوة فقط',
    ],

    'space_role' => [
        'owner' => 'مسؤول الفضاء',
        'moderator' => 'منسّق',
        'member' => 'عضو',
    ],

    'space_member_status' => [
        'pending' => 'بانتظار الموافقة',
        'invited' => 'مدعوّ',
        'active' => 'عضو نشط',
        'banned' => 'محظور',
    ],

    'club_office' => [
        'president' => 'الرئيس',
        'secretary' => 'الكاتب العام',
        'treasurer' => 'أمين المال',
    ],

    'post_type' => [
        'discussion' => 'نقاش',
        'question' => 'سؤال',
        'reflection' => 'تأمّل',
        'resource' => 'مورد',
        'poll' => 'استطلاع',
    ],

    'reaction_type' => [
        'like' => 'إعجاب',
        'insightful' => 'مفيد',
        'support' => 'دعم',
        'celebrate' => 'تهنئة',
    ],

    'report_reason' => [
        'spam' => 'محتوى مزعج أو إعلاني',
        'harassment' => 'تحرّش أو تنمّر',
        'hate' => 'خطاب كراهية',
        'misinformation' => 'معلومات مضلّلة',
        'inappropriate' => 'محتوى غير لائق',
        'other' => 'سبب آخر',
    ],

    'report_status' => [
        'open' => 'بانتظار المراجعة',
        'dismissed' => 'رُفض دون إجراء',
        'actioned' => 'عولج',
    ],

    'feed_tab' => [
        'latest' => 'الأحدث',
        'popular' => 'الأكثر تفاعلًا هذا الأسبوع',
        'spaces' => 'فضاءاتي',
        'saved' => 'المحفوظات',
    ],

    'mute_duration' => [
        '1d' => 'يوم واحد',
        '7d' => 'أسبوع واحد',
        '30d' => 'شهر واحد',
    ],

    'conversation_type' => [
        'direct' => 'محادثة ثنائية',
        'group' => 'مجموعة',
    ],

    'notification_category' => [
        'announcements' => 'الإعلانات',
        'community' => 'المجتمع',
        'events' => 'الفعاليات',
        'volunteering' => 'التطوع',
        'projects' => 'المشاريع والاحتضان',
        'recognition' => 'التقدير والشهادات',
        'administration' => 'مهام الإدارة',
        'account' => 'الحساب والأمان',
    ],

    'announcement_priority' => [
        'normal' => 'عادي',
        'important' => 'مهم',
        'urgent' => 'عاجل',
    ],

    'announcement_audience' => [
        'all' => 'الجميع',
        'role' => 'حسب الدور',
        'faculty' => 'حسب الكلية',
        'department' => 'حسب القسم',
        'level' => 'حسب المستوى',
        'space' => 'فضاء محدد',
    ],

    'event_format' => [
        'on_site' => 'حضوري',
        'online' => 'عن بُعد',
        'hybrid' => 'مختلط',
    ],

    'event_type' => [
        'workshop' => 'ورشة عمل',
        'field_action' => 'عمل ميداني',
        'conference' => 'ندوة أو مؤتمر',
        'campaign' => 'حملة',
        'other' => 'أخرى',
    ],

    'event_status' => [
        'draft' => 'مسودة',
        'published' => 'منشورة',
        'cancelled' => 'ملغاة',
    ],

    'registration_status' => [
        'registered' => 'مسجّل',
        'waitlisted' => 'في قائمة الانتظار',
        'cancelled' => 'ملغى',
    ],

    'initiative_status' => [
        'draft' => 'مسودة',
        'open' => 'التسجيل مفتوح',
        'closed' => 'التسجيل مغلق',
        'completed' => 'منتهية',
    ],

    'volunteer_status' => [
        'active' => 'متطوع نشط',
        'withdrawn' => 'انسحب',
        'removed' => 'أُبعد',
    ],

    'hours_status' => [
        'pending' => 'بانتظار الاعتماد',
        'approved' => 'معتمدة',
        'rejected' => 'مرفوضة',
    ],

    'project_status' => [
        'draft' => 'مسودة',
        'submitted' => 'مُرسَل',
        'under_review' => 'قيد التقييم',
        'needs_changes' => 'يحتاج إلى تعديلات',
        'accepted' => 'مقبول',
        'in_progress' => 'قيد الإنجاز',
        'completed' => 'منجَز',
        'rejected' => 'مرفوض',
    ],

    'project_category' => [
        'environment' => 'البيئة',
        'education' => 'التعليم',
        'health' => 'الصحة',
        'culture' => 'الثقافة والتراث',
        'digital' => 'الرقمنة',
        'solidarity' => 'التضامن الاجتماعي',
        'csr_accounting' => 'محاسبة المسؤولية الاجتماعية',
        'other' => 'أخرى',
    ],

    'project_member_role' => [
        'lead' => 'قائد الفريق',
        'member' => 'عضو',
    ],

    'review_criterion' => [
        'relevance' => 'الملاءمة',
        'feasibility' => 'قابلية التنفيذ',
        'impact' => 'الأثر',
        'innovation' => 'الابتكار',
        'sustainability' => 'الاستدامة',
    ],

    'review_recommendation' => [
        'accept' => 'القبول',
        'revise' => 'المراجعة والتعديل',
        'reject' => 'الرفض',
    ],

    'mfi_stage' => [
        'idea' => 'الفكرة',
        'validation' => 'التحقق',
        'prototype' => 'النموذج الأولي',
        'pitch' => 'العرض أمام لجنة التحكيم',
        'launch' => 'الإطلاق',
    ],

    'stage_submission_status' => [
        'pending' => 'بانتظار المراجعة',
        'approved' => 'معتمدة',
        'returned' => 'أُعيدت للتعديل',
    ],

    'pitch_day_status' => [
        'draft' => 'مسودة',
        'scoring' => 'التحكيم جارٍ',
        'closed' => 'مُغلق',
    ],

    'pitch_criterion' => [
        'problem' => 'وضوح المشكلة',
        'solution' => 'الحل',
        'market' => 'السوق',
        'team' => 'الفريق',
        'presentation' => 'جودة العرض',
    ],

    'talent_visibility' => [
        'private' => 'أنا فقط',
        'institution' => 'أعضاء مؤسستي',
        'partners' => 'مؤسستي والشركاء',
        'public' => 'للعموم',
    ],

    'talent_category' => [
        'programming' => 'البرمجة',
        'design' => 'التصميم',
        'media' => 'الإعلام والتصوير',
        'writing' => 'الكتابة والتحرير',
        'languages' => 'اللغات والترجمة',
        'arts' => 'الفنون',
        'sports' => 'الرياضة',
        'entrepreneurship' => 'ريادة الأعمال',
        'research' => 'البحث العلمي',
        'community_service' => 'العمل المجتمعي',
        'other' => 'مجالات أخرى',
    ],

    'news_category' => [
        'announcement' => 'إعلان',
        'event_recap' => 'حصاد فعالية',
        'partnership' => 'شراكة',
        'achievement' => 'إنجاز',
        'press' => 'في الصحافة',
        'other' => 'أخرى',
    ],

    'newsletter_issue_status' => [
        'draft' => 'مسودة',
        'sending' => 'قيد الإرسال',
        'sent' => 'أُرسلت',
        'failed' => 'فشل الإرسال',
    ],

    'point_source' => [
        'event_attended' => 'حضور فعالية',
        'volunteer_hours' => 'ساعات تطوع معتمدة',
        'project_accepted' => 'مشروع مقبول',
        'best_answer' => 'أفضل إجابة',
        'manual' => 'تعديل يدوي',
    ],

    'badge_metric' => [
        'total_points' => 'مجموع النقاط',
        'events_attended' => 'الفعاليات المحضورة',
        'volunteer_hours' => 'ساعات التطوع',
        'projects_accepted' => 'المشاريع المقبولة',
        'best_answers' => 'أفضل الإجابات',
    ],

    'certificate_type' => [
        'event_attendance' => 'حضور فعالية',
        'volunteer_hours' => 'ساعات تطوع',
        'project_accepted' => 'مشروع مقبول',
        'manual' => 'شهادة تقدير',
    ],

    'certificate_status' => [
        'valid' => 'صالحة',
        'revoked' => 'ملغاة',
        'not_found' => 'غير موجودة',
    ],

    'leaderboard_period' => [
        'all' => 'كل الأوقات',
        'month' => 'هذا الشهر',
    ],

    'calendar_entry_kind' => [
        'organised_event' => 'فعالية أنظّمها',
        'registered_event' => 'فعالية مسجّل فيها',
        'initiative_session' => 'حصة تطوعية',
    ],

    'device_platform' => [
        'android' => 'أندرويد',
        'ios' => 'آيفون (iOS)',
        'web' => 'متصفح الويب',
    ],

    'search_type' => [
        'spaces' => 'الفضاءات والنوادي',
        'posts' => 'المنشورات',
        'events' => 'الفعاليات',
        'initiatives' => 'المبادرات التطوعية',
        'projects' => 'المشاريع',
        'news' => 'الأخبار',
        'talents' => 'المواهب',
        'announcements' => 'الإعلانات',
    ],

    'help_guide' => [
        'student' => 'الطالب',
        'teacher' => 'الأستاذ',
        'admin' => 'مدير المنصة',
        'institution_admin' => 'مدير المؤسسة الجامعية',
        'partner' => 'الشريك',
        'getting_started' => 'البدء',
        'community' => 'المجتمع',
        'messages_announcements' => 'الرسائل والإعلانات',
        'notifications' => 'الإشعارات',
        'events_volunteering' => 'الفعاليات والتطوع',
        'projects_incubator' => 'المشاريع والحاضنة',
        'talents' => 'المواهب',
        'recognition' => 'التقدير والشهادات',
        'news_newsletter' => 'الأخبار والنشرة',
        'mobile_app' => 'تطبيق أندرويد',
        'privacy' => 'الخصوصية',
    ],

];
