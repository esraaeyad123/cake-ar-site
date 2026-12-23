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
| 6 | أيقونات الملخص (الأدوار والحجم) وردي بدل الأسود | `joma-summary-icons-patch.php` | `index.php.before-summary-icons-20261220-132058` |
| 7 | خانة تاريخ الاستلام بعرض الكرت (كانت تطلع برا) | `joma-date-box-patch.php` | `index.php.before-date-box-20261220-132918` |
| 8 | المحادثة قبل أول صورة بالذكاء الاصطناعي: يفهم الكتابة بأي صيغة، والنقاط بس وقت التفكير | `joma-ai-first-chat-patch.php` | `index.php.before-ai-first-20261220-153918` |
| 9 | تنقل حر بين الأقسام (النكهة والحشوة قبل الصورة)، والصورة تنطلب وقت الإرسال | `joma-free-tabs-patch.php` | `index.php.before-free-tabs-20261220-154635` |
| 10 | قسم الشكل: شريط المواصفات ظاهر ومسطّح، وكروت الأشكال بإطار وردي | `joma-shape-step-patch.php` | `index.php.before-shape-step-20261221-042502` |
| 11 | قسم الوصف: شلنا الجملة الثابتة تحت خانة الكتابة (تطلع بس كتنبيه لو ما فيه صورة) | `joma-photo-hint-patch.php` | (يطبعها السكربت: `index.php.before-photo-hint-…`) |
| 12 | صف تاريخ الاستلام في الملخص: أيقونة تقويم وردية بدل "17"، والضغط على الصف يفتح التقويم | `joma-date-row-patch.php` | (يطبعها السكربت: `index.php.before-date-row-…`) |
| 13 | إخفاء مربع تاريخ الاستلام المنفصل تحت الملخص (التاريخ من صف الملخص) | `joma-hide-date-card-patch.php` | (يطبعها السكربت: `index.php.before-hide-date-card-…`) |
| 14 | تصليح صف التاريخ في الآيفون: خانة تاريخ شفافة فوق الصف تفتح التقويم مباشرة | `joma-date-row2-patch.php` | (يطبعها السكربت: `index.php.before-date-row2-…`) |
| 15 | صف الأقسام يطلع دايمًا، ونفس الصورة ما تنحسب مرتين (2/6) | `joma-tabs-photos-patch.php` | (يطبعها السكربت: `index.php.before-tabs-photos-…`) |
| 16 | معرض الصور: الضغط على الصورة اللي قدّام يفتح معرض تسحبين فيه، مع عداد وزر حذف | `joma-gallery-patch.php` | (يطبعها السكربت: `index.php.before-gallery-…`) |
| 17 | المساحة اللي فوق (المجسم أو مربع الصورة) بنفس الطول، فصف الأقسام ما ينط | `joma-top-height-patch.php` | (يطبعها السكربت: `index.php.before-top-height-…`) |
| 18 | تكملة 17: نفس طول المجسم بالضبط في الآيفون (svh بدل vh) | `joma-top-height2-patch.php` | (يطبعها السكربت: `index.php.before-top-height2-…`) |
| 19 | تكملة 18: قاعدة أقوى (كان مربع الصورة 264 بكسل والمجسم 200) | `joma-top-height3-patch.php` | (يطبعها السكربت: `index.php.before-top-height3-…`) |
| 20 | إخفاء الشريط اللي تحت (جوماكيك، حلى، كعكة خاصة، قهوة، هدايا) في صفحة الكعكة الخاصة بس | `joma-hide-bottom-nav-patch.php` | (يطبعها السكربت: `index.php.before-hide-bottom-nav-…`) |
| 21 | تكملة 20: قاعدة أقوى لإخفاء الشريط اللي تحت (nav.bottom-nav) | `joma-hide-bottom-nav2-patch.php` | (يطبعها السكربت: `index.php.before-hide-bottom-nav2-…`) |
| 22 | قسم الوصف: نشيل رسائل المعلومات (مثل "تم توليد الصورة…") وقسم "الصور المرجعية" (الأخطاء تظل تطلع) | `joma-ai-notes-patch.php` | (يطبعها السكربت: `index.php.before-ai-notes-…`) |
| 23 | صفحة المنتج الجديدة (الكيكة الجاهزة): تشغيلها على منتج زيادة (مثل 312) في ملف الإعداد `joma-interactive-mode-v10.json` | `joma-ready-select-patch.php 312` | (يطبعها السكربت: `joma-interactive-mode-v10.json.before-select-312-…`) |
| 24 | صفحة المنتج الجديدة (312 بس): الملخص بالصور، الصورة كاملة وثابتة فوق في الجوال، والضغط عليها يكبّرها | `joma-ready-look-patch.php` | (يطبعها السكربت: `…js.before-ready-look-…` و `index-spa-legacy.html.before-ready-look-…`) |
| 25 | تكملة 24: خط صفحة المنتج نفس خط ar.jomacake.com، وأيقونة المقاس في الملخص بشكل الكيكة الصحيح | `joma-ready-look2-patch.php` | (يطبعها السكربت: `….before-ready-look2-…`) |
| 26 | تكملة 25: في الجوال الصورة الثابتة فوق أصغر، والمواصفات في سطر واحد، وزر المفضلة أصغر (تصميم بس) | `joma-ready-look3-patch.php` | (يطبعها السكربت: `….before-ready-look3-…`) |
| 27 | صفحة المنتج الجديدة (312): الذكاء يصير محادثة مثل ar.jomacake.com (يسأل عن الكتابة، يولّد، وبعدها يعدّل). يحتاج `git pull` قبله | `joma-ready-chat-patch.php` | (يطبعها السكربت: `….before-ready-chat-…`) |
| 28 | تصليح 27: رسائل المحادثة تنرسل كنص عادي (كان يطلع AI_SEND) | `joma-ready-chat2-patch.php` | (يطبعها السكربت: `….before-ready-chat2-…`) |
| 29 | تكملة 26: في الجوال الصورة بعرض الصفحة وبحجمها (مثل صفحة المنتج القديمة)، السابق والتالي داخل الصفحة، بدون المفضلة، والخطوط مثل صفحتنا (تصميم بس) | `joma-ready-look4-patch.php` | (يطبعها السكربت: `….before-ready-look4-…`) |
| 30 | تكملة 29: خط المواصفات تحت الصورة وقيم الملخص أصغر وأخف، وزر المفضلة الفاضي ينشال (تصميم بس) | `joma-ready-look5-patch.php` | (يطبعها السكربت: `….before-ready-look5-…`) |
| 31 | تكملة 30: التبويبات والمواصفات تحت الصورة والرقم التسلسلي بنفس مقاسات ar.jomacake.com (تصميم بس) | `joma-ready-look6-patch.php` | (يطبعها السكربت: `….before-ready-look6-…`) |
| 32 | تكملة 31: زر AR على الصورة يفتح صفحتنا بنفس الشكل والمقاس والطبقات، كلام التبويبات أصغر وبدون بولد، وخانة المحادثة مثل صفحتنا (+ للصور، تكبر مع الكتابة، الإرسال من الكيبورد) | `joma-ready-look7-patch.php` | (يطبعها السكربت: `….before-ready-look7-…`) |
| 33 | تكملة 32: انميشن الكيكة (كيس الكريمة) في المحادثة وقت تجهيز الصورة بدل النقاط | `joma-ready-baking-patch.php` | (يطبعها السكربت: `….before-ready-baking-…`) |
| 34 | تكملة 33: وقت تجهيز الصورة تطلع نافذة الانتظار مثل صفحة الطلب الخاص (انميشن Lottie + عداد ثواني)، وتنشال فقاعة الكيكة الصغيرة. ينسخ `assets/joma-a20-cake-loader.json` | `joma-ready-wait-patch.php` | (يطبعها السكربت: `….before-ready-wait-…`) |
| 35 | ملاحظات المدير: شريط المواصفات بدون كرت، فراغ أقل فوق الصورة، "عدد الأدوار" ينشال لو خيار واحد، و"مشمول بالسعر" ينشال | `joma-ready-look8-patch.php` | (يطبعها السكربت: `….before-ready-look8-…`) |
| 36 | مثل الطلب الخاص: عناوين "شكل الكيكة" و"الحجم" غامقة بدون تكرار، المقاسات صف ينسحب (المقاس، الأشخاص، السعر)، وصندوق "💬 اكتبي للذكاء الاصطناعي" | `joma-ready-look9-patch.php` | (يطبعها السكربت: `….before-ready-look9-…`) |
| 37 | النكهة والحشوة مثل الطلب الخاص: كروت بيضاء، صورة على مربع وردي فاتح، أسماء أغمق، والمختار إطاره وردي (تصميم بس) | `joma-ready-look10-patch.php` | (يطبعها السكربت: `….before-ready-look10-…`) |
| 38 | كروت المقاسات والطبقات أصغر عشان الأربع مقاسات (لين 10 انش) تبان بدون سحب، والأسطوانة تكبر مع المقاس (تصميم بس) | `joma-ready-look11-patch.php` | (يطبعها السكربت: `….before-ready-look11-…`) |

النسخة الأصلية قبل كل التعديلات: `index.php.bak-20261220`

## الرجوع (لا تشغلين أي أمر هنا إلا لو الصفحة خربت)

كل أمر يرجّع الملف لِما **قبل** التعديل المكتوب جنبه، يعني يلغي هذا التعديل **واللي بعده**.

```
cd /home/jomawqgx/public_html/jomacake/special-order
```

- إلغاء قسم الشكل بس:
  `cp index.php.before-shape-step-20261221-042502 index.php`
- إلغاء قسم الشكل والتنقل الحر:
  `cp index.php.before-free-tabs-20261220-154635 index.php`
- إلغاء التنقل الحر بس (قبل تعديل 10):
  `cp index.php.before-free-tabs-20261220-154635 index.php`
- إلغاء التنقل الحر ومحادثة الذكاء الاصطناعي:
  `cp index.php.before-ai-first-20261220-153918 index.php`
- إلغاء محادثة الذكاء الاصطناعي بس (قبل تعديل 9):
  `cp index.php.before-ai-first-20261220-153918 index.php`
- إلغاء المحادثة وخانة التاريخ:
  `cp index.php.before-date-box-20261220-132918 index.php`
- إلغاء خانة التاريخ بس (قبل تعديل 8):
  `cp index.php.before-date-box-20261220-132918 index.php`
- إلغاء خانة التاريخ وأيقونات الملخص:
  `cp index.php.before-summary-icons-20261220-132058 index.php`
- إلغاء 5 إلى 7:
  `cp index.php.before-colors2-20261220-131404 index.php`
- إلغاء 4 إلى 7:
  `cp index.php.before-ar-20261220-125947 index.php`
- إلغاء 3 إلى 7:
  `cp index.php.before-colors-20261220-124203 index.php`
- إلغاء 2 إلى 7:
  `cp index.php.before-chat-look-20261220-123309 index.php`
- إلغاء التعديلات كلها (1 إلى 7):
  `cp index.php.before-first-chat-20261220-091442 index.php`
- الرجوع للأصلي تمامًا:
  `cp index.php.bak-20261220 index.php`

بعد أي رجوع، تقدرين تعيدين أي تعديل بتشغيل سكربته بالترتيب (من 1 لين 7):
`php /home/jomawqgx/apps/jomacake-ar/scripts/<اسم السكربت>`

## ملاحظة لعوض
التعديلات انعملت على `index.php` الحالي مباشرة. لو بتعدّل على الملف، عدّل على النسخة الحالية، مو على نسخة قديمة، عشان ما تنمسح.
