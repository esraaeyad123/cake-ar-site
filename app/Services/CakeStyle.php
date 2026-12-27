<?php

namespace App\Services;

/**
 * أسلوب جوماكيك (قاعدة مكتوبة بس): الكيك كريمة، والرسم والكتابة يدوي بالكيس (مو طباعة ولا فوندان)،
 * والرسمة معدولة مع القاعدة، وزاوية التصوير مثل صور جوماكيك.
 * ما نرسل صور أمثلة: نماذج الصور كانت تنسخ رسوماتها (مثل رسمة الزوجين) في كل كيكة.
 */
class CakeStyle
{
    /**
     * زاوية التصوير مثل صور جوماكيك: من فوق ومن قدّام شوي يسار، وسطح الكيكة والرسمة واضحة، والملصق قدّام
     */
    public static function camera(): string
    {
        return 'CAMERA: photograph it exactly like JOMACAKE\'s own product photos: a HIGH angle from the front, looking down at the cake at about 45 to 60 degrees, '
            .'slightly from the front-left, so the whole top surface and its design are clearly visible and the side is seen below it. '
            .'The square board is visible under the cake with the JOMACAKE label on its front-left edge, nearest to the camera. '
            .'The cake is centred and fills most of the frame, soft natural light, plain light background. ';
    }

    /**
     * الشكل المختار هو جسم الكيكة، وتصميم الصورة يتشكّل عليه (فستان على مخروط = المخروط تنورة والصدر فوقه)،
     * مو رسمة مسطحة على الشكل
     */
    public static function adapt(): string
    {
        return 'SHAPE ADAPTATION: the chosen shape is the cake\'s body. Turn the reference design into a cake BUILT FROM that body, '
            .'never a flat picture drawn or printed on it. For example: a wedding-dress reference on a cone = the cone becomes the dress skirt, '
            .'its folds and ruffles wrapping around the cone from top to bottom, with a small dress bodice as a topper on the tip; '
            .'a character or animal on a round cake = the round cake is the body with the character\'s features piped and sculpted around and on it. '
            .'Small toppers on top are allowed, but the main silhouette, size and proportions stay the chosen shape. ';
    }

    /**
     * ما يكتب كلام على الكيكة إلا إذا الزبون طلب صراحة (كان يكتب وصف الطلب والمقاسات على الكيكة)
     */
    public static function writing(): string
    {
        return 'WRITING: put text on the cake ONLY when the customer explicitly asks to write specific words (for example "اكتبي …", "write …", or words in quotes), '
            .'or when the writing is already visible on the customer\'s reference cake photo. Never write the customer\'s description, requests, '
            .'instructions, sizes, inches, layer or tier counts, flavours, fillings or any other order details on the cake. '
            .'If no writing is requested, the cake has NO writing at all. ';
    }

    public static function rule(): string
    {
        return 'JOMACAKE HOUSE STYLE (very important): this must look like a real handmade JOMACAKE cake that the bakery can actually make. '
            .'The cake is covered in buttercream with a soft, slightly uneven hand-spread spatula texture (not fondant, not glossy, not perfectly smooth). '
            .'Every drawing, figure, face, logo and piece of writing is hand-piped and spread with buttercream: simple flat colour areas spread with a small spatula, '
            .'outlined with thin piped lines, in a charming naive hand-drawn style with limited detail; people are drawn simply, often with blank faces. '
            .'Writing is piped by hand in cursive or rounded lettering. Borders, shells, rosettes and roses, when used, are piped buttercream. '
            .'NEVER an edible printed photo, never airbrushed or photo-realistic artwork, never printed logos or fondant cut-outs. '
            .'ONE EXCEPTION, photo toppers: a real person\'s photo printed and cut out around the body, standing up on top of the cake on a stick (like the JOMACAKE photo toppers), '
            .'ONLY when the customer asks for it (توبر، صورة واقفة، صورة مطبوعة، topper) or their reference cake photo shows one. Otherwise a person from the customer\'s photo '
            .'is drawn in buttercream in the house style, keeping their recognisable features (hair, beard, glasses, clothes and colours). '
            .self::adapt()
            .self::writing()
            .'NOTHING EXTRA: do NOT add any drawing, figure, person, character, scene, text or decoration that the customer did not ask for '
            .'and that is not in the customer\'s reference photos. '
            .'ORIENTATION: the top design and writing must be upright and straight, readable from the front of the board (the side with the JOMACAKE label), '
            .'aligned parallel to the board\'s front edge, never rotated or diagonal. '
            .self::camera();
    }
}
