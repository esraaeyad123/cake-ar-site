<?php

/*
 * عينة طلب منتجات جوماكيك الجاهزة: المنتجات وأسعارها وخصوماتها من رابط المتجر في جوماكيك
 * (shop?store_id=1&category_id[0]=28). صفحة مستقلة، ما تأثر على المعاينة ولا الطلب الخاص.
 */

return [

    'store_id' => (int) env('SHOP_STORE_ID', 1),

    // الأقسام المعروضة في العينة (لين يجينا رابط الأقسام بأسمائها)
    'category_ids' => [28],

    // الموقع يرجّع لين 60 منتج في الصفحة
    'per_page' => 60,

    'cache_minutes' => 30,

    // تعديل صورة المنتج بالذكاء الاصطناعي: عدد الصور لكل زائر (0 = بدون حد)، والجودة متوسطة
    // (المدير: الكعكة الخاصة أعلى جودة، ومنتجات جوماكيك متوسط)
    'ai_limit' => (int) env('SHOP_AI_LIMIT', 10),
    'image_quality' => env('SHOP_IMAGE_QUALITY', 'medium'),
    // رسائل المحادثة مع الذكاء الاصطناعي لكل زائر (0 = بدون حد)
    'chat_limit' => (int) env('SHOP_CHAT_LIMIT', 60),
    // صفحة المنتج الجديدة في jomacake.com: نسخة من صورة الذكاء تنحفظ في مجلد طلبات جوماكيك
    // (يطلع رابطها /storage/orders/customer_product_attachments/ready/<المنتج>/<رقم>.png وتنرفق مع الطلب)
    'ready_order_dir' => env('JOMA_READY_ORDER_DIR', '/home/jomawqgx/public_html/jomacake/storage/orders/customer_product_attachments/ready'),
];
