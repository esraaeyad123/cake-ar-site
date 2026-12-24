-- =====================================================================
-- اقتراح لعوض: رسوم حشوة الكعك الجاهز بنفس سعر حشوة الكعكة الخاصة
-- قاعدة البيانات: jomawqgx_jomacaketest_db
--
-- الفكرة: ما نحتاج جدول جديد ولا ننسخ أسعار.
-- أسعار الحشوات موجودة من قبل في cakes_pricings (type = 'stuffing') حسب الحجم،
-- والمنتج الجاهز عنده حجم (product_attributes.size_id) وحشوات (cake_product_stuffings).
-- فالسلة تقدر تاخذ رسوم الحشوة للجاهز من نفس الجدول:
--     سعر الجاهز = سعر الحجم + الطبقات + الأدوار + رسوم الحشوة (من cakes_pricings)
--
-- كل الأوامر هنا قراءة بس (SELECT / SHOW). ما فيها أي تعديل على البيانات.
-- =====================================================================


-- 1) أعمدة جدول ربط الحشوات بالمنتج الجاهز (للتأكد من اسم عمود الحشوة)
--    (جدول النكهات اسم عموده flovar_id، فممكن عمود الحشوة اسمه مختلف بعد)
SHOW COLUMNS FROM cake_product_stuffings;


-- 2) رسوم الحشوات في الكعكة الخاصة لكل حجم (المرجع اللي نبي الجاهز ياخذ منه)
SELECT s.name AS size,
       st.id AS stuffing_id,
       st.title_ar AS stuffing,
       p.price AS fee
FROM cakes_pricings p
JOIN sizes s ON s.id = p.size_id
JOIN items st ON st.id = p.stuffing_id
WHERE p.type = 'stuffing'
ORDER BY p.size_id, st.id;


-- 3) الاقتراح: رسوم كل حشوة لكل حجم في منتج جاهز (مثال 312)
--    لو عمود الحشوة في الخطوة 1 اسمه مو stuffing_id، غيّره في سطر JOIN cake_product_stuffings
SELECT cp.id AS product_id,
       cp.name_ar AS product,
       s.name AS size,
       a.price AS size_price,
       st.title_ar AS stuffing,
       COALESCE(p.price, 0) AS stuffing_fee,
       a.price + COALESCE(p.price, 0) AS price_with_stuffing
FROM cakes_products cp
JOIN product_attributes a ON a.cake_product_id = cp.id AND a.is_active = 1
JOIN sizes s ON s.id = a.size_id
JOIN cake_product_stuffings ps ON ps.cake_product_id = cp.id
JOIN items st ON st.id = ps.stuffing_id
LEFT JOIN cakes_pricings p
       ON p.type = 'stuffing'
      AND p.size_id = a.size_id
      AND p.stuffing_id = st.id
WHERE cp.id = 312
ORDER BY a.size_id, st.id;


-- 4) نفس الاقتراح لكل المنتجات الجاهزة: كم منتج وحشوة بيتأثرون
SELECT COUNT(DISTINCT cp.id) AS products,
       COUNT(*) AS product_size_stuffing_rows,
       SUM(COALESCE(p.price, 0) > 0) AS rows_with_fee
FROM cakes_products cp
JOIN product_attributes a ON a.cake_product_id = cp.id AND a.is_active = 1
JOIN cake_product_stuffings ps ON ps.cake_product_id = cp.id
LEFT JOIN cakes_pricings p
       ON p.type = 'stuffing'
      AND p.size_id = a.size_id
      AND p.stuffing_id = ps.stuffing_id
WHERE cp.deleted_at IS NULL;


-- ---------------------------------------------------------------------
-- المتوقع لمنتج 312 (من دليل التسعير، 23 ديسمبر 2026):
--   الحشوة                      4 انش  6 انش  8 انش  10 انش
--   ويب كريم ساده (44)            0      0      0      0
--   نوتيلا (312)                 10     10     15     15
--   زبدة الفستق (313)            10     10     15     15
--   فراولة (322 / 329)           10     10     15     15
--   توت (330)                    10     10     15     15
--
-- المطلوب من عوض بعد الموافقة (في الكود، مو في البيانات):
--   - السلة للكعك الجاهز تضيف رسوم الحشوة من cakes_pricings حسب size_id و stuffing_id
--     (app/Models/Cart.php حسب دليل التسعير)
--   - رابط المنتج يرجّع رسوم الحشوة مع كل حشوة (حقل price)، والصفحة الجديدة
--     تعرضها على الكرت لحالها (سكربت joma-ready-look15 منطبق وجاهز)
-- ---------------------------------------------------------------------
