<?php

return [

    'user' => [
        'singular' => 'مستخدم',
        'plural' => 'المستخدمين',
    ],

    'user_profile' => [
        'singular' => 'ملف شخصي',
        'plural' => 'الملفات الشخصية',
    ],

    'faculty' => [
        'singular' => 'كلية',
        'plural' => 'الكليات',
    ],

    'department' => [
        'singular' => 'قسم',
        'plural' => 'الأقسام',
    ],

    'cause' => [
        'singular' => 'قضية',
        'plural' => 'القضايا',
    ],

    'role' => [
        'singular' => 'دور',
        'plural' => 'الأدوار',
    ],

    'permission' => [
        'singular' => 'صلاحية',
        'plural' => 'الصلاحيات',
    ],

    'activity' => [
        'singular' => 'نشاط',
        'plural' => 'سجل النشاط',
    ],

    'institution' => [
        'singular' => 'مؤسسة جامعية',
        'plural' => 'المؤسسات الجامعية',
    ],

    'organization' => [
        'singular' => 'جهة شريكة',
        'plural' => 'الجهات الشريكة',
    ],

    'partner_application' => [
        'singular' => 'طلب شراكة',
        'plural' => 'طلبات الشراكة',
    ],

    /*
    | Shared field labels of the Phase 1 models (forms, tables, validation messages).
    */
    'attributes' => [
        'name' => 'الاسم الكامل (بالحروف اللاتينية)',
        'name_ar' => 'الاسم الكامل (بالعربية)',
        'display_name' => 'الاسم',
        'email' => 'البريد الإلكتروني',
        'email_verified_at' => 'تاريخ تأكيد البريد الإلكتروني',
        'password' => 'كلمة المرور',
        'status' => 'حالة الحساب',
        'status_reason' => 'سبب تغيير الحالة',
        'status_changed_at' => 'تاريخ تغيير الحالة',
        'approved_at' => 'تاريخ الاعتماد',
        'approved_by' => 'اعتمده',
        'locale' => 'لغة الواجهة',
        'last_login_at' => 'آخر دخول',
        'onboarded_at' => 'تاريخ إتمام الإعداد الأولي',
        'privacy_consent_at' => 'تاريخ الموافقة على سياسة الخصوصية',
        'terms_accepted_at' => 'تاريخ قبول شروط الاستخدام',
        'consent_version' => 'نسخة الموافقة',
        'role' => 'الدور',
        'roles' => 'الأدوار',
        'permissions' => 'الصلاحيات',
        'avatar' => 'الصورة الشخصية',
        'member_type' => 'صفة العضو',
        'level' => 'المستوى الدراسي',
        'student_id' => 'رقم التسجيل الجامعي',
        'employee_id' => 'الرقم الوظيفي',
        'faculty' => 'الكلية',
        'department' => 'القسم',
        'phone' => 'رقم الهاتف',
        'bio' => 'نبذة تعريفية',
        'skills' => 'المهارات',
        'visibility' => 'ظهور الملف الشخصي',
        'causes' => 'القضايا',
        'code' => 'الرمز',
        'slug' => 'المعرّف في الرابط',
        'short_name' => 'الاسم المختصر',
        'description' => 'الوصف',
        'sort_order' => 'الترتيب',
        'is_active' => 'مفعّل',
        'sdg_number' => 'رقم هدف التنمية المستدامة',
        'color' => 'اللون',
        'icon' => 'الأيقونة',
        'members_count' => 'عدد الأعضاء',
        'created_at' => 'تاريخ الإنشاء',
        'updated_at' => 'تاريخ آخر تعديل',
        'deleted_at' => 'تاريخ الحذف',
        // Phase 2: institutions, partner organisations, partner applications and alumni.
        'institution' => 'المؤسسة الجامعية',
        'website' => 'الموقع الإلكتروني',
        'city' => 'المدينة',
        'logo' => 'الشعار',
        'email_domains' => 'نطاقات البريد الإلكتروني',
        'restrict_email_domains' => 'حصر التسجيل في هذه النطاقات',
        'registration_open' => 'التسجيل مفتوح',
        'teachers_require_approval' => 'اشتراط اعتماد حسابات الأساتذة',
        'staff_require_approval' => 'اشتراط اعتماد حسابات الموظفين',
        'users_count' => 'عدد الأعضاء',
        'faculties_count' => 'عدد الكليات',
        'type' => 'النوع',
        'tier' => 'مستوى الشراكة',
        'social_links' => 'حسابات التواصل الاجتماعي',
        'is_public' => 'معروضة في الموقع العام',
        'partnership_started_at' => 'تاريخ بدء الشراكة',
        'organization' => 'الجهة الشريكة',
        'organization_name' => 'اسم الجهة',
        'organization_type' => 'نوع الجهة',
        'contact_name' => 'اسم الشخص المسؤول عن التواصل',
        'contact_name_ar' => 'اسم الشخص المسؤول عن التواصل (بالعربية)',
        'contact_role' => 'صفة الشخص المسؤول عن التواصل',
        'contact_email' => 'بريد التواصل الإلكتروني',
        'contact_phone' => 'هاتف التواصل',
        'interests' => 'أوجه المساهمة المقترحة',
        'message' => 'الرسالة',
        'reviewed_by' => 'راجعه',
        'reviewed_at' => 'تاريخ المراجعة',
        'decision_note' => 'سبب القرار',
        'contact_anonymised_at' => 'تاريخ إخفاء بيانات التواصل',
        'graduation_year' => 'سنة التخرّج',
        'graduated_at' => 'تاريخ تسجيل التخرّج',
        'graduated_by' => 'سجّل التخرّج',
    ],

];
