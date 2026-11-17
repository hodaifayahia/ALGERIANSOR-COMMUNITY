<?php

return [

    'name' => 'منصة المسؤولية الاجتماعية الجزائرية',
    'short_name' => 'ASR',
    'tagline' => 'تعلَّمها، عِشها، أثبِتها',
    'program' => 'برنامج المسؤولية الاجتماعية الجزائرية',
    'university' => 'جامعة غرداية',
    'community' => 'ALGERIANSOR COMMUNITY',
    'partnership' => 'بشراكة بين جامعة غرداية ومجتمع ALGERIANSOR',

    /*
    | Labels of the permissions in the role editor (Filament Shield localization key).
    | Keys are permission names in snake case: "Approve:User" → approve_user.
    */
    'permission_labels' => [
        'view' => 'عرض التفاصيل',
        'view_any' => 'عرض القائمة',
        'create' => 'إنشاء',
        'update' => 'تعديل',
        'delete' => 'حذف',
        'restore' => 'استعادة',
        'force_delete' => 'حذف نهائي',
        'delete_any' => 'حذف جماعي',
        'restore_any' => 'استعادة جماعية',
        'force_delete_any' => 'حذف نهائي جماعي',
        'reorder' => 'إعادة الترتيب',
        'replicate' => 'نسخ',
        'approve_user' => 'اعتماد الحسابات قيد المراجعة',
        'impersonate_user' => 'الدخول بهوية عضو (للدعم الفني)',
        'access_admin_panel' => 'الدخول إلى لوحة الإدارة',
        'graduate_user' => 'تسجيل تخرّج الطلبة (الخرّيجون)',
        'access_all_institutions' => 'جميع المؤسسات الجامعية (صلاحية وطنية)',
        'approve_partner_application' => 'قبول طلبات الشراكة أو رفضها',
        'view_manage_general_settings' => 'الإعدادات العامة',
        'view_manage_branding_settings' => 'إعدادات الهوية البصرية',
        'view_manage_registration_settings' => 'إعدادات التسجيل',
        'view_manage_feature_settings' => 'تفعيل الوحدات',
        'view_manage_company_profile_settings' => 'ملف الشركة',
        'view_manage_public_site_settings' => 'إعدادات الموقع العام',
        'view_conversion_funnel' => 'تقرير مسار التحويل',
        'view_insights' => 'مؤشرات لوحة الإدارة',
        'view_reports' => 'التقارير والتصدير',
        'approve_testimonial' => 'قبول الشهادات أو رفضها',
        'view_consent_testimonial' => 'الاطّلاع على وثائق موافقة أصحاب الشهادات وتنزيلها',
        'export_newsletter_subscriber' => 'تصدير قائمة المشتركين في النشرة الإخبارية',
        'resolve_content_report' => 'معالجة بلاغات المجتمع',
        'moderate_post' => 'الإشراف على منشورات المجتمع وتعليقاته',
        'view_manage_community_settings' => 'إعدادات المجتمع',
        'view_manage_messaging_settings' => 'إعدادات الرسائل',
        'view_manage_project_settings' => 'إعدادات المشاريع',
        'view_any_talent_profile' => 'تصفّح دليل المواهب',
        'update_talent_profile' => 'إخفاء الملفات المهارية أو إظهارها',
        'send_newsletter_issue' => 'إرسال رسائل النشرة',
        'award_badge' => 'منح الشارات وسحبها يدويًا',
        'revoke_certificate' => 'إلغاء الشهادات',
    ],

    /*
    | Messages shown when the panel access checks redirect a member.
    */
    'access' => [
        'suspended' => 'تم تعليق حسابك، لذا لا يمكنك الدخول إلى المنصة حاليًا. للاستفسار، تواصل مع إدارة البرنامج.',
        'rejected' => 'لم تتم الموافقة على طلب انضمامك إلى المنصة. للاستفسار، تواصل مع إدارة البرنامج.',
        'unavailable' => 'لم يعد هذا الحساب متاحًا. إن كنت تعتقد أن في الأمر خطأً، فتواصل مع إدارة البرنامج.',
        'wrong_panel' => 'هذه المساحة غير متاحة لحسابك، لذا أعدناك إلى مساحتك.',
        'two_factor_required' => 'يجب على مديري المنصة تفعيل التحقق بخطوتين قبل استخدام لوحة الإدارة.',
        'onboarding_required' => 'أكمِل إعداد حسابك أولًا لتصل إلى بقية أقسام المنصة.',
        'no_institution' => 'حسابك غير مرتبط بأي مؤسسة جامعية، لذا تواصل مع إدارة البرنامج.',
        'organization_inactive' => 'الجهة الشريكة المرتبطة بحسابك غير مفعّلة حاليًا. للاستفسار، تواصل مع إدارة المنصة.',
        'institution_locked' => 'لهذه الكلية أقسام أو أعضاء، لذا لا يمكن نقلها إلى مؤسسة جامعية أخرى.',
        'department_institution_locked' => 'لا يمكن نقل قسم إلى مؤسسة جامعية أخرى، لذا يُنشأ القسم مباشرة في تلك المؤسسة.',
        'department_faculty_locked' => 'لهذا القسم أعضاء، لذا لا يمكن نقله إلى كلية أخرى.',
        'invitation_invalid' => 'رابط الدعوة هذا لم يعد صالحًا (استُعمل من قبل أو انتهت صلاحيته أو استُبدل برابط أحدث). اطلب دعوة جديدة من إدارة المنصة، أو استعمل «نسيت كلمة المرور» إن كنت قد عيّنت كلمة مرورك.',
        'other_institution' => 'يخص هذا الإجراء مؤسسة جامعية غير مؤسستك.',
    ],

    /*
    | Shield's role editor: the system roles (App\Enums\Role) keep their name and guard.
    */
    'roles' => [
        'system_role_locked' => 'هذا الدور من أدوار النظام، لذا لا يمكن تغيير عنوانه ولا اسم حارسه.',
    ],

];
