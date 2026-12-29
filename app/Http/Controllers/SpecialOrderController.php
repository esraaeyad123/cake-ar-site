<?php

namespace App\Http\Controllers;

use App\Services\AiCakeChat;
use App\Services\CakePricing;
use App\Services\CakeStyle;
use App\Services\SimplePrompt;
use App\Services\SpecialOrderOptions;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

/**
 * عينة تجريبية للطلب الخاص بتصميم المدير: الزبون يختار المواصفات (3D + AR + السعر)،
 * ويقدر يرفع صورة كيكة يحبها فيولّد الذكاء الاصطناعي صورتها بنفس المواصفات اللي اختارها.
 * زر "إرسال للمراجعة" يعرض الملخص فقط ولا يرسل شيئًا لموقع جوماكيك.
 *
 * التوليد ياخذ لين دقيقتين، والاستضافة ممكن تقطع الطلب قبلها. فكل توليد له رقم (job) تحفظ نتيجته
 * في الكاش، والصفحة تسأل عنها (status) إذا انقطع الطلب. والمحاولة ما تنحسب إلا إذا طلعت صورة.
 */
class SpecialOrderController extends Controller
{
    private const DIR = 'ai-cakes';

    private const MAX_REFERENCES = 6;

    // الشكل من فوق، والأشكال اللي لازم ما يطلع عليها (لو صورة الزبون شكلها مختلف)
    private const OUTLINES = [
        'round' => ['perfectly ROUND (a circle when seen from above)', 'NOT heart-shaped, NOT square, NOT oval'],
        'heart' => ['HEART-shaped when seen from above', 'NOT round, NOT square'],
        'star' => ['a FIVE-POINTED STAR when seen from above', 'NOT round, NOT heart-shaped'],
        'wings' => ['a pair of ANGEL WINGS when seen from above: two rounded wing lobes at the back joined in the middle with a small V notch, each wing tapering to a point at the front, with a deep arched gap between the two tips', 'NOT round, NOT heart-shaped, NOT a horseshoe'],
        'oval' => ['an OVAL (an ellipse, longer than it is wide) when seen from above', 'NOT round, NOT heart-shaped, NOT a rectangle'],
        'oval2' => ['TWO stacked OVAL tiers (each an ellipse, longer than it is wide, seen from above), the smaller oval centred on top', 'NOT round tiers, NOT heart-shaped, NOT a single tier'],
        'slice' => ['a single CAKE SLICE (a 60-degree wedge) when seen from above: a pointed tip at the front, two straight cut sides showing the layers, and a curved back edge', 'NOT a whole round cake, NOT a triangle with a flat back, NOT heart-shaped'],
        'book' => ['an OPEN BOOK when seen from above: two slightly domed rectangular pages side by side with a spine groove down the middle', 'NOT a closed book, NOT a plain rectangle, NOT round'],
        'square' => ['SQUARE with straight sides and slightly rounded corners when seen from above', 'NOT round, NOT heart-shaped, NOT a long rectangle'],
        'rectangle' => ['a RECTANGLE (longer than it is deep) with straight sides and slightly rounded corners when seen from above', 'NOT round, NOT square, NOT heart-shaped'],
        'dome' => ['a smooth DOME (half-sphere), round when seen from above', 'NOT a flat-topped cylinder, NOT heart-shaped, with NO ears'],
        'cone' => ['a tall CONE tapering to a point', 'NOT a cylinder, NOT round-topped'],
        'sunset' => ['a HALF-CIRCLE standing upright on its flat edge', 'NOT a full round cake, NOT heart-shaped'],
        'wall' => ['the FRONT HALF of a round tiered cake mounted on a standing board', 'NOT a full free-standing cake, NOT heart-shaped'],
    ];

    private const SHAPES = [
        'round' => 'round',
        'heart' => 'heart-shaped',
        'star' => 'five-pointed star-shaped (with softly rounded points)',
        'wings' => 'angel-wings-shaped: seen from above, two rounded wing lobes at the back joined in the middle, each tapering to a point at the front, with an arched gap between the tips (a flat cake of normal height cut in this outline)',
        'oval' => 'oval (an ellipse seen from above, longer than it is wide)',
        'oval2' => 'two-tier oval: two stacked oval (elliptical) tiers, the smaller oval centred on top',
        'slice' => 'a giant single cake slice: a 60-degree wedge with a pointed tip at the front, two flat cut sides showing the cake layers and filling, and a curved back edge (a flat cake of normal height cut in this outline)',
        'book' => 'open-book-shaped: two slightly domed pages side by side with a spine groove down the middle, page edges visible on the sides (a flat cake of normal height cut in this outline)',
        'square' => 'square (straight sides, slightly rounded corners)',
        'rectangle' => 'rectangular sheet cake (straight sides, slightly rounded corners)',
        'dome' => 'dome-shaped: a smooth half-sphere, round when seen from above, with no ears, face or figure shapes',
        'cone' => 'tall cone-shaped (tapering to a point at the top)',
        'sunset' => 'sunset-shaped: a half-circle (semicircle) cake standing upright on its flat edge, like a setting sun, with the round face to the front',
        'wall' => 'wall cake: the FRONT HALF of a round tiered cake, cut vertically through the middle, with its flat back mounted on a square white cake board that stands upright and leans slightly back like a picture frame',
    ];

    public function show(CakePricing $pricing, SpecialOrderOptions $options)
    {
        return view('special-order', [
            'options' => $options->all(),
            'prices' => $pricing->startingPrices(),
            'layerLimits' => config('cake_ar.layers'),
            'tierPeople' => config('special_order.tier_people'),
            'shapes' => config('cake_ar.shapes'),
            'aiRemaining' => $this->remaining(),
            'hasKey' => filled(config('services.openai.key')),
        ]);
    }

    public function generate(Request $request)
    {
        $data = $this->checked($request, [
            'shape' => ['required', 'in:'.implode(',', array_keys(self::SHAPES))],
            'size' => ['required', 'in:'.implode(',', array_keys(config('cake_ar.layers')))],
            'layers' => ['required', 'integer', 'between:1,4'],
            'style' => ['required', 'in:plain,vintage'],
            'note' => ['nullable', 'string', 'max:500'],
            // صور الزبون (لين 6): الشكل والورد والكتابة... الصفحة تصغّرها قبل الرفع
            'references' => ['required', 'array', 'min:1', 'max:'.self::MAX_REFERENCES],
            'references.*' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:10240'],
            // صورة المجسم 3D بالمواصفات المختارة، تلتقطها الصفحة تلقائيًا عند الضغط على "ولّدي الصورة"
            'shape_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'job' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{8,64}$/'],
        ], [
            'note.max' => __('cake_ar.srv.note_long'),
            'references.required' => __('cake_ar.srv.pick_photo'),
            'references.max' => __('cake_ar.srv.max_refs', ['n' => self::MAX_REFERENCES]),
        ]);

        // الأشكال الخاصة (السن ست) دور واحد بمقاساتها وطبقاتها فقط
        if ($special = config("cake_ar.shapes.{$data['shape']}")) {
            $request->validate([
                'size' => ['in:'.implode(',', $special['sizes'])],
                'layers' => ['in:'.implode(',', (array) $special['layers'])],
            ]);
        }

        if ($this->remaining() === 0) {
            return response()->json(['message' => __('cake_ar.srv.used_all_desc', ['n' => config('special_order.ai_limit')]), 'remaining' => 0], 429);
        }

        if (blank(config('services.openai.key'))) {
            return response()->json(['message' => __('cake_ar.srv.no_key')], 503);
        }

        $job = $data['job'];
        Cache::put($this->jobKey($job), ['status' => 'working', 'owner' => $this->visitor()], now()->addMinutes(15));

        // نكمّل حتى لو انقطع الاتصال مع الصفحة، عشان تقدر تاخذ النتيجة من status
        ignore_user_abort(true);
        // الجودة العالية ممكن تاخذ 4-5 دقايق
        set_time_limit(330);

        $shapeImage = $request->file('shape_image');
        // صورة مجسم فاضية (بيضا) = كأنها ما وصلت: صفحة jomacake.com تصوّر المجسم وهو مخفي
        if ($shapeImage && $this->isBlankImage($shapeImage->getRealPath())) {
            $shapeImage = null;
        }
        // jomacake.com ما ترسل صورة المجسم (المجسم مخفي في خطوة الوصف): نستخدم صورة كرت الشكل بالرمادي، عشان الأدوار تمشي على اختيار الزبون
        $fallbackShape = $shapeImage ? null : $this->fallbackShapeImage($data);
        // سطر في السجل يوضح وش وصل للتوليد (بدون بيانات الزبون): يساعدنا نعرف ليش طلعت الأدوار غلط
        Log::info('special-order generate', [
            'shape' => $data['shape'], 'size' => $data['size'], 'layers' => $data['layers'],
            'shape_image' => $request->hasFile('shape_image') ? ($shapeImage ? 'used' : 'blank') : 'none',
            'fallback' => (bool) $fallbackShape, 'references' => count($request->file('references')),
            'prompt_style' => SimplePrompt::on() ? 'simple' : 'strict',
            'from' => $this->from($request),
        ]);
        try {
            $pending = Http::withToken(config('services.openai.key'))->acceptJson()->timeout(300);
            // الترتيب مهم: الصورة الأولى للشكل، والثانية للزينة
            if ($fallbackShape) {
                $pending->attach('image[]', $fallbackShape, 'shape.png', ['Content-Type' => 'image/png']);
            }
            $images = array_filter([$shapeImage, ...$request->file('references')]);
            foreach ($images as $file) {
                $pending->attach('image[]', file_get_contents($file->getRealPath()), $file->getClientOriginalName(), ['Content-Type' => $file->getMimeType()]);
            }
            $response = $pending
                ->post('https://api.openai.com/v1/images/edits', [
                    'model' => config('services.openai.image_model'),
                    'prompt' => $this->prompt($data, $shapeImage || $fallbackShape, count($request->file('references'))),
                    'size' => '1024x1024',
                    'quality' => config('special_order.image_quality') ?: config('services.openai.image_quality'),
                    'n' => 1,
                ]);
        } catch (ConnectionException) {
            return $this->finish($request, $job, 422, ['message' => __('cake_ar.srv.openai_unreachable')]);
        }

        if ($response->failed()) {
            $code = $response->json('error.code');
            $message = (string) $response->json('error.message');

            return $this->finish($request, $job, 422, ['message' => $code === 'moderation_blocked' || str_contains(strtolower($message), 'safety')
                ? __('cake_ar.srv.refused_image')
                : __('cake_ar.srv.openai_error', ['status' => $response->status(), 'message' => $message])]);
        }

        $image = $response->json('data.0.b64_json');
        if (! $image) {
            return $this->finish($request, $job, 422, ['message' => __('cake_ar.srv.no_image')]);
        }

        // المحاولة تنحسب فقط إذا رجعت صورة
        Cache::increment($this->usedKey());

        $path = self::DIR.'/'.now()->format('Ymd-His').'-'.Str::random(6).'-special.png';
        Storage::disk('public')->put($path, base64_decode($image));
        $this->rememberImage($path);

        return $this->finish($request, $job, 200, ['image' => asset('storage/'.$path)]);
    }

    // نتأكد إن فيه شي في الصورة: لو تقريبًا كلها بيضا أو شفافة نعتبرها فاضية
    private function isBlankImage(string $path): bool
    {
        $image = @imagecreatefromstring((string) file_get_contents($path));
        if (! $image) {
            return true;
        }
        $width = imagesx($image);
        $height = imagesy($image);
        $filled = 0;
        $total = 0;
        for ($x = 0; $x < $width; $x += max(1, intdiv($width, 40))) {
            for ($y = 0; $y < $height; $y += max(1, intdiv($height, 40))) {
                $c = imagecolorsforindex($image, imagecolorat($image, $x, $y));
                $total++;
                if ($c['alpha'] < 100 && ($c['red'] < 235 || $c['green'] < 235 || $c['blue'] < 235)) {
                    $filled++;
                }
            }
        }
        imagedestroy($image);

        return $total === 0 || $filled / $total < 0.02;
    }

    // صورة كرت الشكل (public/images/shapes) بالرمادي، بدل صورة المجسم لما ما توصل
    private function fallbackShapeImage(array $data): ?string
    {
        // الدائري بأدوار له صورة دورين/3 أدوار، والأشكال الثانية (مثل البيضاوي دورين) لها صورتها
        $key = $data['shape'] !== 'round' ? $data['shape'] : (str_starts_with($data['size'], 'tier3') ? 'tier3' : (str_starts_with($data['size'], 'tier2') ? 'tier2' : 'round'));
        $file = public_path("images/shapes/{$key}.webp");
        if (! is_file($file) || ! function_exists('imagecreatefromwebp')) {
            return null;
        }
        $image = @imagecreatefromwebp($file);
        if (! $image) {
            return null;
        }
        imagefilter($image, IMG_FILTER_GRAYSCALE);
        imagefilter($image, IMG_FILTER_BRIGHTNESS, -45);
        imagefilter($image, IMG_FILTER_CONTRAST, -15);
        ob_start();
        imagepng($image);
        imagedestroy($image);

        return ob_get_clean() ?: null;
    }

    /**
     * نتيجة توليد سابق، للصفحة إذا انقطع طلب التوليد قبل ما يرجع
     */
    public function status(Request $request, string $job)
    {
        $result = Cache::get($this->jobKey($job));
        if (! $result || $result['owner'] !== $this->visitor()) {
            return response()->json(['status' => 'missing', 'remaining' => $this->remaining()], 404);
        }

        return response()->json(collect($result)->except('owner')->all() + ['remaining' => $this->remaining()]);
    }

    /**
     * "إرسال للمراجعة": في العينة يجدّد محاولات التوليد (بعد الربط بنظام الطلبات: لما ينطلب فعلًا)
     */
    public function review(Request $request)
    {
        Cache::forget($this->usedKey());
        Cache::forget($this->chatKey());

        return response()->json(['remaining' => $this->remaining()]);
    }

    /**
     * المحادثة بعد أول صورة: موديل نصي يرد على الزبون بالعربي، ويقرر: يسأل سؤال، أو يرفض
     * (لو الطلب يغيّر المواصفات الثابتة)، أو يحوّل الطلب لتعديل بالإنجليزي على آخر صورة.
     * ما يولّد صور بنفسه: الصفحة ترسل التعديل لـ edit بعدين (التوليد ياخذ دقايق)
     */
    public function chat(Request $request)
    {
        $data = $this->checked($request, $this->specRules() + [
            'messages' => ['required', 'array', 'min:1', 'max:80'],
            'messages.*.role' => ['required', 'in:user,assistant'],
            'messages.*.content' => ['required', 'string', 'max:500'],
            'stage' => ['nullable', 'in:first'],
            'writing_state' => ['nullable', 'in:unknown,none,same,text'],
            'writing' => ['nullable', 'string', 'max:120'],
        ], [
            'messages.*.content.max' => __('cake_ar.srv.message_long'),
        ]);
        $this->validateSpecialShape($request, $data);
        // محادثة طويلة: نرسل آخر 20 رسالة بس بدل ما نرفض الطلب
        $data['messages'] = array_values(array_slice($data['messages'], -20));

        if (blank(config('services.openai.key'))) {
            return response()->json(['message' => __('cake_ar.srv.no_key')], 503);
        }

        $limit = (int) config('special_order.chat_limit');
        if ($limit > 0 && (int) Cache::get($this->chatKey(), 0) >= $limit) {
            return response()->json(['message' => __('cake_ar.srv.chat_limit', ['n' => $limit])], 429);
        }

        try {
            $chat = app(AiCakeChat::class);
            // قبل أول صورة: يفهم رد الزبون (يبي صورة ولا يكمّل بدونها)
            $answer = ($data['stage'] ?? null) === 'first'
                ? $chat->firstStep($this->chatSpecs($data), $data['messages'], false, $this->writingState($data))
                : $chat->reply($this->chatSpecs($data), $data['messages']);
        } catch (ConnectionException) {
            return response()->json(['message' => __('cake_ar.srv.openai_unreachable')], 422);
        }

        if (! $answer) {
            return response()->json(['message' => __('cake_ar.srv.chat_failed')], 422);
        }

        Cache::increment($this->chatKey());

        // صفحة jomacake.com ما ترسل حالة الكتابة ولا تقرأها: نحط الكتابة اللي فهمها الذكاء الاصطناعي في الوصف نفسه
        if (($data['stage'] ?? null) === 'first' && ! $request->has('writing_state')) {
            $answer['note'] = $this->noteWithWriting($answer);
        }

        return response()->json($answer);
    }

    private function noteWithWriting(array $answer): string
    {
        $writing = match ($answer['writing_status'] ?? 'unknown') {
            'none' => 'بدون كتابة على الكيكة',
            'same' => 'نفس الكتابة اللي في الصورة',
            'text' => 'الكتابة على الكيكة: "'.$answer['writing'].'"',
            default => '',
        };

        return Str::limit(collect([trim((string) ($answer['note'] ?? '')), $writing])->filter()->implode(' • '), 500, '');
    }

    /**
     * تعديل على صورة طلعت قبل لنفس الزائر، بالمواصفات الثابتة (الشكل، الأدوار، الحجم، البورد)
     */
    public function edit(Request $request)
    {
        $data = $this->checked($request, $this->specRules() + [
            'image' => ['required', 'string', 'regex:/^[A-Za-z0-9-]+-special\.png$/'],
            'instruction' => ['required', 'string', 'max:1000'],
            'references' => ['nullable', 'array', 'max:6'],
            'references.*' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:10240'],
            'previous' => ['nullable', 'array', 'max:40'],
            'previous.*' => ['string', 'max:1000'],
            'job' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{8,64}$/'],
        ]);
        $this->validateSpecialShape($request, $data);
        // تعديلات كثيرة: نرسل آخر 12 بس بدل ما نرفض الطلب
        $data['previous'] = array_values(array_slice($data['previous'] ?? [], -12));

        $path = self::DIR.'/'.$data['image'];
        if (! in_array($path, Cache::get($this->imagesKey(), []), true) || ! Storage::disk('public')->exists($path)) {
            Log::warning('special-order edit image missing', ['known' => in_array($path, Cache::get($this->imagesKey(), []), true), 'from' => $this->from($request)]);

            return response()->json(['message' => __('cake_ar.srv.image_missing')], 422);
        }

        if ($this->remaining() === 0) {
            return response()->json(['message' => __('cake_ar.srv.used_all_design', ['n' => config('special_order.ai_limit')]), 'remaining' => 0], 429);
        }

        if (blank(config('services.openai.key'))) {
            return response()->json(['message' => __('cake_ar.srv.no_key')], 503);
        }

        $job = $data['job'];
        Cache::put($this->jobKey($job), ['status' => 'working', 'owner' => $this->visitor()], now()->addMinutes(15));
        ignore_user_abort(true);
        set_time_limit(330);

        try {
            $pending = Http::withToken(config('services.openai.key'))->acceptJson()->timeout(300)
                ->attach('image[]', Storage::disk('public')->get($path), 'current.png', ['Content-Type' => 'image/png']);
            foreach ($request->file('references', []) as $file) {
                $pending->attach('image[]', file_get_contents($file->getRealPath()), $file->getClientOriginalName(), ['Content-Type' => $file->getMimeType()]);
            }
            $response = $pending->post('https://api.openai.com/v1/images/edits', [
                'model' => config('services.openai.image_model'),
                'prompt' => $this->editPrompt($data, (bool) $request->file('references')),
                'size' => '1024x1024',
                'quality' => config('special_order.image_quality') ?: config('services.openai.image_quality'),
                'n' => 1,
            ]);
        } catch (ConnectionException) {
            return $this->finish($request, $job, 422, ['message' => __('cake_ar.srv.openai_unreachable')]);
        }

        if ($response->failed() || ! ($image = $response->json('data.0.b64_json'))) {
            $code = $response->json('error.code');
            $message = (string) $response->json('error.message');
            Log::warning('special-order AI edit failed', ['code' => $code, 'message' => $message]);

            return $this->finish($request, $job, 422, ['message' => $code === 'moderation_blocked' || str_contains(strtolower($message), 'safety')
            ? __('cake_ar.srv.refused_edit')
            : __('cake_ar.srv.edit_failed')]);
        }

        Cache::increment($this->usedKey());
        $newPath = self::DIR.'/'.now()->format('Ymd-His').'-'.Str::random(6).'-special.png';
        Storage::disk('public')->put($newPath, base64_decode($image));
        $this->rememberImage($newPath);

        return $this->finish($request, $job, 200, ['image' => asset('storage/'.$newPath)]);
    }

    private function specRules(): array
    {
        return [
            'shape' => ['required', 'in:'.implode(',', array_keys(self::SHAPES))],
            'size' => ['required', 'in:'.implode(',', array_keys(config('cake_ar.layers')))],
            'layers' => ['required', 'integer', 'between:1,4'],
            'style' => ['required', 'in:plain,vintage'],
        ];
    }

    // الأشكال الخاصة (السن ست، القبة…) بمقاساتها وطبقاتها فقط
    private function validateSpecialShape(Request $request, array $data): void
    {
        if ($special = config("cake_ar.shapes.{$data['shape']}")) {
            $request->validate([
                'size' => ['in:'.implode(',', $special['sizes'])],
                'layers' => ['in:'.implode(',', (array) $special['layers'])],
            ]);
        }
    }

    /**
     * المواصفات الثابتة بالإنجليزي (للمحادثة والتعديل)
     */
    private function fixedSpecs(array $data): array
    {
        $inches = str_starts_with($data['size'], 'tier')
            ? array_map('intval', explode('-', substr($data['size'], strpos($data['size'], '_') + 1)))
            : [(int) $data['size']];
        $tiers = $data['shape'] === 'wall' ? 2 : count($inches);
        [$outline, $notShapes] = self::OUTLINES[$data['shape']];

        return [
            'outline' => $outline,
            'not' => $notShapes,
            'tiers' => $tiers === 1 ? 'exactly ONE tier' : "exactly {$tiers} tiers",
            'size' => implode('/', $inches).' inches',
            'height' => $data['shape'] === 'cone' || $data['shape'] === 'sunset' ? '' : $this->sizeText($inches, (int) $data['layers'], $data['shape']),
        ];
    }

    private function chatSpecs(array $data): string
    {
        $f = $this->fixedSpecs($data);

        return "shape {$f['outline']}; {$f['tiers']}; size {$f['size']}; {$data['layers']} sponge layers; "
            .($data['style'] === 'vintage' ? 'vintage piped borders' : 'plain style with no vintage piped borders')
            .'; a square JOMACAKE board with its logo label.';
    }

    // المواصفات بجملة قصيرة للتعليمات البسيطة: "cone-shaped, 1 tier, 6 inches, 2 sponge layers"
    private function simpleSpecs(array $data): string
    {
        $f = $this->fixedSpecs($data);
        $tiers = substr_count($f['size'], '/') + 1;

        return self::SHAPES[$data['shape']].', '.($data['shape'] === 'wall' ? '2 tiers (front half only)' : ($tiers === 1 ? '1 tier' : "{$tiers} tiers"))
            .", {$f['size']}, {$data['layers']} sponge layers"
            .($data['style'] === 'vintage' ? ', with vintage piped borders' : '');
    }

    private function simpleBoard(array $data): string
    {
        if ($data['shape'] === 'wall') {
            return 'a square white board standing upright behind it';
        }

        return 'a square '.($data['size'] === '4in' ? 'very light pink' : 'off-white').' cake board';
    }

    private function editPrompt(array $data, bool $withReferences = false): string
    {
        $f = $this->fixedSpecs($data);
        if (SimplePrompt::on()) {
            return SimplePrompt::edit($f['outline'], $this->simpleSpecs($data), $this->simpleBoard($data), $data['instruction'], $data['previous'] ?? [], $withReferences);
        }

        return "HARD RULE (most important): the cake must stay {$f['outline']}, with {$f['tiers']}, {$f['not']}. "
            .'This image is the customer\'s current cake design from JOMACAKE bakery. Apply ONLY these new changes: '.$data['instruction'].' '
            .$this->keepText($data['previous'] ?? [])
            .($withReferences ? 'The other images are reference photos the customer attached to explain this change: take from them only what the change asks for (an element, colour or style), never their cake shape or size. ' : '')
            .'Keep everything else exactly the same: the same cake shape, size and proportions, the same number of tiers and layers, '
            .'the same square board with the JOMACAKE label, the same camera angle, lighting and background. '
            .$f['height']
            .CakeStyle::rule()
            .'A realistic professional bakery photo of ONE cake. No people, no hands. '
            ."Remember: {$f['outline']}, {$f['tiers']}.";
    }

    /**
     * التعديلات السابقة اللي طلعت منها الصورة الحالية، وقاعدة إن أي شي ما انطلب ما يتغير
     */
    private function keepText(array $previous): string
    {
        $previous = array_values(array_filter(array_map('trim', $previous)));
        $list = $previous
            ? 'This image already includes these earlier customer changes, and ALL of them must stay exactly as they are now: '
                .implode(' ', array_map(fn ($p, $i) => ($i + 1).') '.$p, $previous, array_keys($previous))).' '
            : '';

        return $list.'Do not add, remove or move anything that is not mentioned in the new changes: keep the exact NUMBER, position, '
            .'colour, size and facing direction of every element (for example the number of balloons and which way each figure faces). ';
    }

    // وش نعرف عن الكتابة على الكيكة (null = ما ندري لسا)
    private function writingState(array $data): ?string
    {
        return match ($data['writing_state'] ?? 'unknown') {
            'none' => '',
            'same' => '__same__',
            'text' => filled($data['writing'] ?? null) ? $data['writing'] : null,
            default => null,
        };
    }

    private function chatKey(): string
    {
        return 'special_order.ai_chat.'.$this->visitor();
    }

    private function imagesKey(): string
    {
        return 'special_order.ai_images.'.$this->visitor();
    }

    private function rememberImage(string $path): void
    {
        Cache::put($this->imagesKey(), [...array_slice(Cache::get($this->imagesKey(), []), -19), $path], now()->addHours(12));
    }

    private function finish(Request $request, string $job, int $status, array $payload)
    {
        // كم أخذ التوليد وبأي جودة، عشان نعرف وين البطء (storage/logs/laravel.log)
        if (defined('LARAVEL_START')) {
            Log::info('special-order AI image', [
                'ok' => $status === 200,
                'seconds' => round(microtime(true) - LARAVEL_START),
                'quality' => config('special_order.image_quality') ?: config('services.openai.image_quality'),
                'references' => count($request->file('references', [])),
                'action' => $request->route()?->getActionMethod(),
                'from' => $this->from($request),
            ]);
        }

        Cache::put($this->jobKey($job), $payload + [
            'status' => $status === 200 ? 'done' : 'failed',
            'owner' => $this->visitor(),
        ], now()->addMinutes(15));

        return response()->json($payload + ['remaining' => $this->remaining()], $status);
    }

    // الطلب جاي من متصفح (ar.jomacake.com) ولا من سيرفر jomacake.com (الجسر)
    private function from(Request $request): string
    {
        return str_contains((string) $request->userAgent(), 'Mozilla') ? 'browser' : 'server';
    }

    // نفس validate، بس لو رفضنا الطلب نسجّل أي خانة السبب (بدون محتوى الزبون)
    private function checked(Request $request, array $rules, array $messages = []): array
    {
        try {
            return $request->validate($rules, $messages);
        } catch (ValidationException $e) {
            Log::warning('special-order rejected', [
                'action' => $request->route()?->getActionMethod(),
                'fields' => array_keys($e->errors()),
                'from' => $this->from($request),
            ]);

            throw $e;
        }
    }

    private function jobKey(string $job): string
    {
        return "special_order.ai_job.{$job}";
    }

    // العداد في الكاش لكل زائر (مش في الجلسة) حتى ما تضيع الزيادة إذا انحفظت الجلسة من طلب ثاني بنفس الوقت
    private function usedKey(): string
    {
        return 'special_order.ai_used.'.$this->visitor();
    }

    // رقم ثابت للزائر في جلسته، ينكتب مرة وحدة
    private function visitor(): string
    {
        if (! session()->has('special_order.visitor')) {
            session()->put('special_order.visitor', (string) Str::uuid());
        }

        return session('special_order.visitor');
    }

    // null = بدون حد
    private function remaining(): ?int
    {
        $limit = (int) config('special_order.ai_limit');

        return $limit > 0 ? max(0, $limit - (int) Cache::get($this->usedKey(), 0)) : null;
    }

    private function prompt(array $data, bool $withShapeImage, int $references = 1): string
    {
        if (SimplePrompt::on()) {
            return SimplePrompt::generate(self::OUTLINES[$data['shape']][0], $this->simpleSpecs($data), $this->simpleBoard($data), $withShapeImage, $references, $data['note'] ?? null);
        }

        // "tier2_8-6" => [8, 6]، "6in" => [6]
        $inches = str_starts_with($data['size'], 'tier')
            ? array_map('intval', explode('-', substr($data['size'], strpos($data['size'], '_') + 1)))
            : [(int) $data['size']];

        $structure = count($inches) === 1
            ? "a single-tier cake, {$inches[0]} inches (".round($inches[0] * 2.54).' cm) in diameter'
            : count($inches).'-tier stacked cake, tiers from bottom to top: '
                .implode(', ', array_map(fn ($i) => "{$i} inches", $inches));

        if ($data['shape'] === 'wall') {
            $structure = "half of a 2-tier cake: bottom tier {$inches[0]} inches (".round($inches[0] * 2.54)." cm) wide, top tier {$inches[1]} inches";
        }

        $height = match ($data['shape']) {
            'cone' => '',
            'sunset' => 'The half-circle is '."{$inches[0]} inches (".round($inches[0] * 2.54).' cm) wide and about '.($data['layers'] * 4).' cm thick from front to back. ',
            default => $this->sizeText($inches, $data['layers'], $data['shape']),
        };

        $finish = $data['style'] === 'vintage' && config("cake_ar.shapes.{$data['shape']}.vintage", $data['shape'] !== 'cone')
            ? 'Use vintage (Lambeth) style piped cream borders on the top edge and the base. '
            : 'No vintage piped borders. ';

        $shape = self::SHAPES[$data['shape']];
        // خانة "الوصف": تعليمات تصميم. ما ينكتب منها على الكيكة إلا اللي طلب الزبون كتابته صراحة
        $note = filled($data['note'] ?? null)
            ? "Customer description (design instructions; apply them, and write words on the cake ONLY if the customer explicitly asks to write them, exactly as given): {$data['note']}. "
            : '';

        $specs = "Required cake: {$shape}; {$structure}. {$height}";

        // الشكل شرط أول وثابت: لما نطلب نسخ الزينة "بالضبط" كان ينسخ شكل صورة الزبون (قلب بدل دائري)
        [$outline, $notShapes] = self::OUTLINES[$data['shape']];
        $tiers = $data['shape'] === 'wall' ? 2 : count($inches);
        $tierText = $tiers === 1 ? 'exactly ONE tier' : "exactly {$tiers} tiers";
        $rule = "HARD RULE (most important): the cake must be {$outline}, with {$tierText}, {$notShapes}, "
            .'even if the customer\'s reference photos show a different shape or number of tiers. '
            .'Never copy the outline or tier count of the reference photos: adapt their design onto the required shape (see SHAPE ADAPTATION). ';

        $intro = $withShapeImage
            ? 'Image 1 is a grey clay mock-up of this exact required cake: use it ONLY for the shape, outline, number of tiers, proportions and height. '
                .'Its grey colour and smooth surface are NOT part of the design: ignore them completely (keep only its square board shape). '
            : '';
        $intro .= ($references === 1 ? 'The next image is' : "The next {$references} images are").' the customer\'s reference photos: take the frosting colours, '
            .'surface patterns and textures and every decorative element from them (for example cherries, ribbons, piping, flowers, figures and writing), '
            .'combine them if there are several, and build them onto the required shape as described in SHAPE ADAPTATION, covering the cake as much as the reference does '
            .'(if the reference sides and top are covered, cover the sides and top). ';

        return $rule.$intro.CakeStyle::rule().'Create a realistic professional bakery photo of ONE cake. '
            .$specs.$finish.$note
            .$this->boardText($data)
            .'Show the whole cake and board. No people, no hands. '
            ."Remember: {$outline}, {$tierText}.";
    }

    /**
     * المقاس الحقيقي بالسنتيمتر (نفس النموذج 3D: الطبقة 4 سم، و3 سم في 4 إنش)، حتى ما تطلع الكيكة
     * أكبر أو أطول من المختار. الكيكة الصغيرة أعرض من طولها
     */
    private function sizeText(array $inches, int $layers, string $shape): string
    {
        $width = round($inches[0] * 2.54);
        $height = $layers * ($inches[0] <= 4 ? 3 : 4);
        if ($shape === 'dome') {
            // نفس المجسم: القبة ما تطول أكثر من نص قطرها
            $height = min($height, (int) round($width / 2));
        }
        $people = ['4' => 'a small mini cake for 1-2 people', '6' => 'a small cake for 4-6 people', '8' => 'a medium cake for 8-10 people', '10' => 'a large cake for 12-15 people'][$inches[0]] ?? 'a cake';
        $tiers = count($inches) > 1 ? 'Each tier is' : 'The cake is';

        // المربع والمستطيل: العرض والعمق الحقيقي من config
        if ($dims = config("cake_ar.shapes.{$shape}.dims.{$inches[0]}in")) {
            return "Real size: {$people}. The cake is {$dims[0]} cm wide, {$dims[1]} cm deep and {$height} cm tall ({$layers} sponge layers), "
                .'with the same proportions as image 1. Do not make it taller or bigger. ';
        }

        return "Real size: {$people}. {$tiers} {$height} cm tall ({$layers} sponge layers); the bottom tier is {$width} cm wide, "
            .'so the cake is clearly WIDER THAN IT IS TALL, with the same proportions as image 1. Do not make it taller or bigger. ';
    }

    /**
     * بورد جوماكيك: مربع (مو دائري)، وردي فاتح لـ 4 إنش وأبيض مكسور لغيره، وعليه شعار JOMACAKE
     */
    private function boardText(array $data): string
    {
        $logo = 'a small white rectangular label with "JOMACAKE" in pink serif capital letters';
        if ($data['shape'] === 'wall') {
            return "The square white board stands upright behind the cake, with {$logo} at its bottom-left corner. ";
        }
        $colour = $data['size'] === '4in' ? 'very light pink' : 'off-white';

        return "Put the cake on a SQUARE flat {$colour} cake board (NOT round), about 1.4 times wider than the bottom tier, "
            ."with {$logo} at the front-left corner of the board. ";
    }

    private function failed(string $message)
    {
        return response()->json(['message' => $message], 422);
    }
}
