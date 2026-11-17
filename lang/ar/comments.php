<?php

return [

    /*
    | Community — comments, replies and best answers (Phase 4). Owner: p4-comments.
    */

    'heading' => 'التعليقات',
    'count' => 'التعليقات: :count',
    'replies_label' => 'الردود',
    'reactions_label' => 'التفاعلات',
    'best_answer' => 'أفضل إجابة',
    'hidden_badge' => 'مخفي',
    'load_more' => 'عرض تعليقات أقدم',
    'earlier' => 'تعليقات أقدم غير معروضة: :count',
    'hidden_notice' => 'هذا التعليق مخفي عن بقية الأعضاء إلى أن يراجعه منسّقو الفضاء.',

    'composer' => [
        'label' => 'أضف تعليقًا',
    ],

    'fields' => [
        'body' => 'نص التعليق',
        'body_placeholder' => 'اكتب تعليقك… ويمكنك الإشارة إلى عضو بكتابة @',
    ],

    'actions' => [
        'send' => 'نشر التعليق',
        'reply' => 'ردّ',
        'reply_heading' => 'الرد على التعليق',
        'edit' => 'تعديل',
        'edit_heading' => 'تعديل التعليق',
        'save' => 'حفظ التعديلات',
        'delete' => 'حذف',
        'delete_heading' => 'حذف التعليق',
        'delete_description' => 'سيُحذف التعليق مع الردود عليه، ولا يمكن التراجع عن ذلك.',
        'mark_best' => 'اعتماده أفضل إجابة',
        'clear_best' => 'إلغاء اعتماد أفضل إجابة',
        'clear_best_heading' => 'إلغاء اعتماد أفضل إجابة',
        'more' => 'خيارات التعليق',
    ],

    'notifications_ui' => [
        'created' => 'نُشر تعليقك.',
        'replied' => 'نُشر ردّك.',
        'updated' => 'حُفظت التعديلات.',
        'deleted' => 'حُذف التعليق.',
        'best_marked' => 'اعتُمد التعليق أفضل إجابة.',
        'best_cleared' => 'أُلغي اعتماد أفضل إجابة.',
    ],

    'empty' => [
        'heading' => 'لا توجد تعليقات بعد',
        'description' => 'كن أول من يشارك برأيه في هذا المنشور.',
    ],

    'errors' => [
        'empty' => 'اكتب نص التعليق قبل نشره.',
    ],

    'notifications' => [
        'action' => 'عرض',
        'new_comment' => [
            'title' => 'علّق :name على منشورك',
            'body' => 'على المنشور «:title» ضمن فضاء :space.',
        ],
        'new_reply' => [
            'title' => 'ردّ :name على تعليقك',
            'body' => 'في المنشور «:title» ضمن فضاء :space.',
        ],
        'best_answer' => [
            'title' => 'اعتمد :name تعليقك أفضل إجابة',
            'body' => 'على السؤال «:title» ضمن فضاء :space.',
        ],
    ],

];
