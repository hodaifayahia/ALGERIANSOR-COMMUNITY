<?php

/*
| Newsletter sending (Phase 8, ADR P8-G): the admin resource of issues and the issue e-mail.
*/

return [

    'placeholder' => [
        'heading' => 'إرسال النشرة قيد الإعداد',
        'description' => 'ستتوفر هذه الصفحة قريبًا.',
    ],

    'form' => [
        'sections' => [
            'compose' => 'تحرير الرسالة',
            'log' => 'سجل الإرسال',
            'content' => 'المحتوى',
        ],
        'locale_help' => 'تُرسل الرسالة إلى المشتركين المؤكَّدين بهذه اللغة فقط.',
        'sent_by' => 'أرسلها',
    ],

    'actions' => [
        'send_test' => 'أرسل نسخة تجريبية إليّ',
        'send_test_done' => 'أُرسلت النسخة التجريبية إلى :email.',
        'send_now' => 'أرسل الآن',
        'send_now_heading' => 'إرسال الرسالة إلى المشتركين',
        'send_now_confirm' => 'ستُرسل هذه الرسالة مرة واحدة إلى :count من المشتركين المؤكَّدين باللغة :locale، ولا يمكن التراجع عن ذلك.',
        'send_started' => 'بدأ الإرسال إلى :count من المشتركين.',
    ],

    'mail' => [
        'unsubscribe_line' => 'تصلك هذه الرسالة لأنك اشتركت في النشرة الإخبارية.',
        'unsubscribe_link' => 'إلغاء الاشتراك',
        'test_notice' => 'هذه نسخة تجريبية لم تُرسل إلى المشتركين.',
        'test_subject' => '[تجريبي] :subject',
    ],

    'errors' => [
        'already_sent' => 'أُرسلت هذه الرسالة من قبل.',
        'no_recipients' => 'لا يوجد مشتركون مؤكَّدون بهذه اللغة.',
        'rate_limited' => 'بلغت الحد المسموح من عمليات الإرسال، حاول لاحقًا.',
        'not_allowed' => 'لا يمكنك إرسال هذه الرسالة.',
    ],

];
