# تعديلات صفحة الطلب الخاص في jomacake.com

الملف اللي نعدّل عليه (ملف عوض):
`/home/jomawqgx/public_html/jomacake/special-order/index.php`

كل سكربت **يجرّب أول** (`--dry-run`)، و**يسوي نسخة احتياطية** قبل التعديل، و**يرجّع الأصلي** لحاله لو فحص PHP فشل.

## اللي انطبق (20 ديسمبر 2026)

| # | التعديل | السكربت | النسخة الاحتياطية (قبل التعديل) |
|---|---|---|---|
| 1 | المحادثة الأولى: سؤال الكتابة ثم "حابة أولّد لك الصورة؟" بدون تكرار | `joma-first-chat-patch.php` | `index.php.before-first-chat-20261220-091442` |
| 2 | خانة كتابة رفيعة و + جنبها، إرسال من الكيبورد، فقاعة التفكير | `joma-chat-look-patch.php` | `index.php.before-chat-look-20261220-123309` |
| 3 | ألوان صفحتنا (خلفية #FCF5F7) لمحتوى الطلب الخاص | `joma-colors-patch.php` | `index.php.before-colors-20261220-124203` |
| 4 | زر AR في كل الخطوات، ويفتح AR مباشرة لو الجوال يدعم | `joma-ar-patch.php` | `index.php.before-ar-20261220-125947` |
| 5 | تكملة الألوان: التبويبات وخطوة الشكل (كانت بيج) | `joma-colors2-patch.php` | `index.php.before-colors2-20261220-131404` |

النسخة الأصلية قبل كل التعديلات: `index.php.bak-20261220`

## الرجوع (لا تشغلين أي أمر هنا إلا لو الصفحة خربت)

كل أمر يرجّع الملف لِما **قبل** التعديل المكتوب جنبه، يعني يلغي هذا التعديل **واللي بعده**.

```
cd /home/jomawqgx/public_html/jomacake/special-order
```

- إلغاء تكملة الألوان بس:
  `cp index.php.before-colors2-20261220-131404 index.php`
- إلغاء تكملة الألوان وزر AR:
  `cp index.php.before-ar-20261220-125947 index.php`
- إلغاء الألوان كلها وزر AR:
  `cp index.php.before-colors-20261220-124203 index.php`
- إلغاء الألوان وزر AR وخانة الكتابة:
  `cp index.php.before-chat-look-20261220-123309 index.php`
- إلغاء التعديلات كلها (1 إلى 5):
  `cp index.php.before-first-chat-20261220-091442 index.php`
- الرجوع للأصلي تمامًا:
  `cp index.php.bak-20261220 index.php`

بعد أي رجوع، تقدرين تعيدين أي تعديل بتشغيل سكربته بالترتيب (1 ثم 2 ثم 3 ثم 4 ثم 5):
`php /home/jomawqgx/apps/jomacake-ar/scripts/<اسم السكربت>`

## ملاحظة لعوض
التعديلات انعملت على `index.php` الحالي مباشرة. لو بتعدّل على الملف، عدّل على النسخة الحالية، مو على نسخة قديمة، عشان ما تنمسح.
