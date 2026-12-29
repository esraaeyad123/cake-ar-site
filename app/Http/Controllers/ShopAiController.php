<?php

namespace App\Http\Controllers;

use App\Services\AiCakeChat;
use App\Services\CakeStyle;
use App\Services\ShopProducts;
use App\Services\SimplePrompt;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\RequestException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * تعديل صورة منتج جوماكيك بالذكاء الاصطناعي: نفس الكيكة، والزبون يكتب وش يبي يغيّر
 * (لون، كتابة، إضافة…) ويقدر يرفع صور للي يبيه. مستقل عن الطلب الخاص (عداده وإعداداته لحاله).
 * نفس طريقة الطلب الخاص: رقم لكل توليد (job) والصفحة تسأل عن نتيجته إذا انقطع الطلب.
 */
class ShopAiController extends Controller
{
    private const DIR = 'ai-cakes';

    private const MAX_REFERENCES = 6;

    // الشكل المطلوب من فوق، والأشكال اللي لازم ما يطلع عليها (لو صورة المنتج شكلها مختلف)
    private const OUTLINES = [
        'round' => ['perfectly ROUND (a circle when seen from above)', 'NOT heart-shaped, NOT square, NOT oval'],
        'heart' => ['HEART-shaped when seen from above', 'NOT round, NOT square'],
        'star' => ['a FIVE-POINTED STAR when seen from above', 'NOT round, NOT heart-shaped'],
        'wings' => ['a pair of ANGEL WINGS when seen from above: two rounded wing lobes at the back joined in the middle with a small V notch, each wing tapering to a point at the front, with a deep arched gap between the two tips', 'NOT round, NOT heart-shaped, NOT a horseshoe'],
        'oval' => ['an OVAL (an ellipse, longer than it is wide) when seen from above', 'NOT round, NOT heart-shaped, NOT a rectangle'],
        'oval2' => ['TWO stacked OVAL tiers (each an ellipse, longer than it is wide, seen from above), the smaller oval centred on top', 'NOT round tiers, NOT heart-shaped, NOT a single tier'],
        'slice' => ['a single CAKE SLICE (a 60-degree wedge) when seen from above: a pointed tip at the front, two straight cut sides showing the layers, and a curved back edge', 'NOT a whole round cake, NOT a triangle with a flat back, NOT heart-shaped'],
        'book' => ['an OPEN BOOK when seen from above: two slightly domed rectangular pages side by side with a spine groove down the middle', 'NOT a closed book, NOT a plain rectangle, NOT round'],
        'dome' => ['a smooth DOME (half-sphere), round when seen from above', 'NOT a flat-topped cylinder, NOT heart-shaped, with NO ears'],
        'cone' => ['a tall CONE tapering to a point', 'NOT a cylinder, NOT round-topped'],
        'sunset' => ['a HALF-CIRCLE standing upright on its flat edge', 'NOT a full round cake, NOT heart-shaped'],
        // صفحة المنتج الجديدة في jomacake.com: نفس شكل الكيكة اللي في الصورة
        'original' => ['the SAME shape as the cake in image 1', 'do NOT change its shape'],
    ];

    public function generate(Request $request, int $id, ShopProducts $shop)
    {
        $product = $shop->find($id);
        abort_unless($product, 404);

        $data = $request->validate([
            'shape' => ['required', 'in:'.implode(',', array_keys(self::OUTLINES))],
            'note' => ['nullable', 'string', 'max:500'],
            'writing' => ['nullable', 'string', 'max:100'],
            'shape_image' => ['nullable', 'image', 'mimes:png,jpg,jpeg,webp', 'max:5120'],
            'size' => ['required', 'integer'],
            'layers' => ['required', 'integer', 'between:1,4'],
            'references' => ['nullable', 'array', 'max:'.self::MAX_REFERENCES],
            'references.*' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:10240'],
            'job' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{8,64}$/'],
        ] + self::READY_RULES, [
            'note.max' => __('cake_ar.srv.desc_long'),
            'references.max' => __('cake_ar.srv.max_refs', ['n' => self::MAX_REFERENCES]),
        ]);

        $data = $this->readyShape($data);
        $size = collect($product['sizes'])->firstWhere('id', (int) $data['size']);
        if (! $size) {
            return response()->json(['message' => __('cake_ar.srv.size_unavailable')], 422);
        }

        if ($this->remaining() === 0) {
            return response()->json(['message' => __('cake_ar.srv.used_all', ['n' => config('shop.ai_limit')]), 'remaining' => 0], 429);
        }

        if (blank(config('services.openai.key'))) {
            return response()->json(['message' => __('cake_ar.srv.no_key')], 503);
        }

        $job = $data['job'];
        Cache::put($this->jobKey($job), ['status' => 'working', 'owner' => $this->visitor()], now()->addMinutes(15));
        ignore_user_abort(true);
        set_time_limit(330);

        try {
            // صورة المنتج من رابطه في رد المتجر (مو من الزبون)
            $photo = Http::timeout(20)->get($product['image'])->throw();
            $pending = Http::withToken(config('services.openai.key'))->acceptJson()->timeout(300)
                ->attach('image[]', $photo->body(), 'product.jpg', ['Content-Type' => $photo->header('Content-Type') ?: 'image/jpeg']);

            // الترتيب: صورة المنتج (التصميم)، صورة المجسم (الشكل والمقاس)، صور الزبون (التعديل)
            foreach (array_filter([$request->file('shape_image'), ...$request->file('references', [])]) as $file) {
                $pending->attach('image[]', file_get_contents($file->getRealPath()), $file->getClientOriginalName(), ['Content-Type' => $file->getMimeType()]);
            }

            $response = $pending->post('https://api.openai.com/v1/images/edits', [
                'model' => config('services.openai.image_model'),
                'prompt' => $this->prompt($data, $size, (bool) $request->file('shape_image'), (bool) $request->file('references')),
                'size' => '1024x1024',
                'quality' => config('shop.image_quality') ?: config('services.openai.image_quality'),
                'n' => 1,
            ]);
        } catch (ConnectionException) {
            return $this->finish($request, $job, 422, ['message' => __('cake_ar.srv.openai_unreachable')]);
        } catch (RequestException) {
            return $this->finish($request, $job, 422, ['message' => __('cake_ar.srv.product_image_failed')]);
        }

        if ($response->failed()) {
            $code = $response->json('error.code');
            $message = (string) $response->json('error.message');
            // السبب الحقيقي في السجل (مثلًا شخصيات محمية بحقوق مثل سبايدر مان)
            Log::warning('shop AI image refused', ['product' => $product['id'], 'code' => $code, 'message' => $message]);

            return $this->finish($request, $job, 422, ['message' => $code === 'moderation_blocked' || str_contains(strtolower($message), 'safety')
                ? __('cake_ar.srv.refused_character')
                : __('cake_ar.srv.openai_error', ['status' => $response->status(), 'message' => $message])]);
        }

        $image = $response->json('data.0.b64_json');
        if (! $image) {
            return $this->finish($request, $job, 422, ['message' => __('cake_ar.srv.no_image')]);
        }

        Cache::increment($this->usedKey());
        $path = self::DIR.'/'.now()->format('Ymd-His').'-'.Str::random(6)."-product-{$product['id']}.png";
        Storage::disk('public')->put($path, base64_decode($image));
        $this->rememberImage($path);

        return $this->finish($request, $job, 200, ['image' => asset('storage/'.$path)] + $this->readyOrderImage($request, $product, $path));
    }

    /**
     * المحادثة بعد أول صورة (نفس الكعكة الخاصة): يرد ويسأل، أو يحوّل الطلب لتعديل
     */
    public function chat(Request $request, int $id, ShopProducts $shop)
    {
        [$product, $size, $data] = $this->specs($request, $id, $shop, [
            'messages' => ['required', 'array', 'min:1', 'max:80'],
            'messages.*.role' => ['required', 'in:user,assistant'],
            'messages.*.content' => ['required', 'string', 'max:500'],
            'stage' => ['nullable', 'in:first'],
            'writing_state' => ['nullable', 'in:unknown,none,same,text'],
            'writing' => ['nullable', 'string', 'max:120'],
        ]);
        // محادثة طويلة: نرسل آخر 20 رسالة بس بدل ما نرفض الطلب (مثل الكعكة الخاصة)
        $data['messages'] = array_values(array_slice($data['messages'], -20));
        // وش نعرف عن الكتابة على الكيكة (null = ما ندري لسا)
        $writing = match ($data['writing_state'] ?? 'unknown') {
            'none' => '',
            'same' => '__same__',
            'text' => filled($data['writing'] ?? null) ? $data['writing'] : null,
            default => null,
        };

        if (blank(config('services.openai.key'))) {
            return response()->json(['message' => __('cake_ar.srv.no_key')], 503);
        }

        $limit = (int) config('shop.chat_limit');
        if ($limit > 0 && (int) Cache::get($this->chatKey(), 0) >= $limit) {
            return response()->json(['message' => __('cake_ar.srv.chat_limit', ['n' => $limit])], 429);
        }

        [$outline] = self::OUTLINES[$data['shape']];
        try {
            $specs = "shape {$outline}; exactly ONE tier; size {$size['inch']} inches; {$data['layers']} sponge layers; a square JOMACAKE board with its logo label. The design comes from a JOMACAKE shop product.";
            // قبل أول صورة: يفهم رد الزبون (يولّد صورة ولا يكمّل على نفس الشكل والوصف)
            $answer = ($data['stage'] ?? null) === 'first'
                ? app(AiCakeChat::class)->firstStep($specs, $data['messages'], true, $writing, $product['image'] ?? null)
                : app(AiCakeChat::class)->reply($specs, $data['messages']);
        } catch (ConnectionException) {
            return response()->json(['message' => __('cake_ar.srv.openai_unreachable')], 422);
        }

        if (! $answer) {
            return response()->json(['message' => __('cake_ar.srv.chat_failed')], 422);
        }

        Cache::increment($this->chatKey());

        return response()->json($answer);
    }

    /**
     * تعديل على صورة طلعت قبل لنفس الزائر، مع الالتزام بالشكل والمقاس
     */
    public function edit(Request $request, int $id, ShopProducts $shop)
    {
        [$product, $size, $data] = $this->specs($request, $id, $shop, [
            'image' => ['required', 'string', 'regex:/^[A-Za-z0-9-]+-product-\d+\.png$/'],
            'instruction' => ['required', 'string', 'max:1000'],
            'references' => ['nullable', 'array', 'max:6'],
            'references.*' => ['image', 'mimes:png,jpg,jpeg,webp', 'max:10240'],
            'previous' => ['nullable', 'array', 'max:40'],
            'previous.*' => ['string', 'max:1000'],
            'job' => ['required', 'string', 'regex:/^[A-Za-z0-9-]{8,64}$/'],
        ]);
        // تعديلات كثيرة: نرسل آخر 12 بس بدل ما نرفض الطلب
        $data['previous'] = array_values(array_slice($data['previous'] ?? [], -12));

        $path = self::DIR.'/'.$data['image'];
        if (! in_array($path, Cache::get($this->imagesKey(), []), true) || ! Storage::disk('public')->exists($path)) {
            return response()->json(['message' => __('cake_ar.srv.image_missing')], 422);
        }

        if ($this->remaining() === 0) {
            return response()->json(['message' => __('cake_ar.srv.used_all', ['n' => config('shop.ai_limit')]), 'remaining' => 0], 429);
        }

        if (blank(config('services.openai.key'))) {
            return response()->json(['message' => __('cake_ar.srv.no_key')], 503);
        }

        $job = $data['job'];
        Cache::put($this->jobKey($job), ['status' => 'working', 'owner' => $this->visitor()], now()->addMinutes(15));
        ignore_user_abort(true);
        set_time_limit(330);

        [$outline, $notShapes] = self::OUTLINES[$data['shape']];
        try {
            $pending = Http::withToken(config('services.openai.key'))->acceptJson()->timeout(300)
                ->attach('image[]', Storage::disk('public')->get($path), 'current.png', ['Content-Type' => 'image/png']);
            foreach ($request->file('references', []) as $file) {
                $pending->attach('image[]', file_get_contents($file->getRealPath()), $file->getClientOriginalName(), ['Content-Type' => $file->getMimeType()]);
            }
            $response = $pending->post('https://api.openai.com/v1/images/edits', [
                'model' => config('services.openai.image_model'),
                'prompt' => SimplePrompt::on()
                    ? SimplePrompt::edit($outline, ($data['shape'] === 'original' ? 'same shape as now' : $data['shape']).", 1 tier, {$size['inch']} inches, {$data['layers']} sponge layers", 'a square '.((int) $size['inch'] <= 4 ? 'very light pink' : 'off-white').' cake board', $data['instruction'], $data['previous'] ?? [], (bool) $request->file('references'))
                    : "HARD RULE (most important): the cake must stay {$outline}, with exactly ONE tier, {$notShapes}. "
                    .'This image is the customer\'s current cake design from JOMACAKE bakery. Apply ONLY these new changes: '.$data['instruction'].' '
                    .$this->keepText($data['previous'] ?? [])
                    // صور أرفقها الزبون مع رسالته للتوضيح
                    .($request->file('references') ? 'The other images are reference photos the customer attached to explain this change: take from them only what the change asks for (an element, colour or style), never their cake shape or size. ' : '')
                    .'Keep everything else exactly the same: the same cake shape, size and proportions, the same layers, '
                    .'the same square board with the JOMACAKE label, the same camera angle, lighting and background. '
                    .CakeStyle::rule()
                    ."Real size: {$size['inch']} inches wide. A realistic professional bakery photo of ONE cake. No people, no hands. "
                    ."Remember: {$outline}.",
                'size' => '1024x1024',
                'quality' => config('shop.image_quality') ?: config('services.openai.image_quality'),
                'n' => 1,
            ]);
        } catch (ConnectionException) {
            return $this->finish($request, $job, 422, ['message' => __('cake_ar.srv.openai_unreachable')]);
        }

        if ($response->failed() || ! ($image = $response->json('data.0.b64_json'))) {
            $code = $response->json('error.code');
            $message = (string) $response->json('error.message');
            Log::warning('shop AI edit failed', ['product' => $product['id'], 'code' => $code, 'message' => $message]);

            return $this->finish($request, $job, 422, ['message' => $code === 'moderation_blocked' || str_contains(strtolower($message), 'safety')
            ? __('cake_ar.srv.refused_edit_character')
            : __('cake_ar.srv.edit_failed')]);
        }

        Cache::increment($this->usedKey());
        $newPath = self::DIR.'/'.now()->format('Ymd-His').'-'.Str::random(6)."-product-{$product['id']}.png";
        Storage::disk('public')->put($newPath, base64_decode($image));
        $this->rememberImage($newPath);

        return $this->finish($request, $job, 200, ['image' => asset('storage/'.$newPath)] + $this->readyOrderImage($request, $product, $newPath));
    }

    /**
     * المنتج والمقاس والمواصفات المختارة (الشكل، المقاس، الطبقات) + حقول الطلب
     */
    private function specs(Request $request, int $id, ShopProducts $shop, array $rules): array
    {
        $product = $shop->find($id);
        abort_unless($product, 404);

        $data = $request->validate([
            'shape' => ['required', 'in:'.implode(',', array_keys(self::OUTLINES))],
            'size' => ['required', 'integer'],
            'layers' => ['required', 'integer', 'between:1,4'],
        ] + self::READY_RULES + $rules, [
            'messages.*.content.max' => __('cake_ar.srv.message_long'),
        ]);

        $size = collect($product['sizes'])->firstWhere('id', (int) $data['size']);
        abort_unless($size, 422, __('cake_ar.srv.size_unavailable'));

        return [$product, $size, $this->readyShape($data)];
    }

    /**
     * التعديلات السابقة اللي طلعت منها الصورة الحالية، وقاعدة إن أي شي ما انطلب ما يتغير
     */
    /**
     * صفحة المنتج الجديدة في jomacake.com ترسل شكل المعاينة لحاله (preview_shape) وتبي نسخة للطلب
     */
    private const READY_RULES = [
        'preview_shape' => ['nullable', 'in:round,heart,star,wings,dome,cone,sunset'],
        'ready_order_image' => ['nullable', 'boolean'],
    ];

    private function readyShape(array $data): array
    {
        if ($data['shape'] === 'original' && filled($data['preview_shape'] ?? null)) {
            $data['shape'] = $data['preview_shape'];
        }

        return $data;
    }

    /**
     * نسخة من الصورة في مجلد طلبات جوماكيك عشان تنرفق مع الطلب، والاسم من محتواها
     */
    private function readyOrderImage(Request $request, array $product, string $path): array
    {
        $dir = rtrim((string) config('shop.ready_order_dir'), '/');
        if (! $request->boolean('ready_order_image') || $dir === '') {
            return [];
        }

        $bytes = Storage::disk('public')->get($path);
        $name = hash('sha256', $bytes).'.png';
        $folder = $dir.'/'.(int) $product['id'];
        if ((! is_dir($folder) && ! @mkdir($folder, 0755, true)) || @file_put_contents($folder.'/'.$name, $bytes) === false) {
            Log::warning('shop AI ready order image not saved', ['product' => $product['id'], 'dir' => $folder]);

            return [];
        }

        return ['order_image' => '/storage/orders/customer_product_attachments/ready/'.(int) $product['id'].'/'.$name];
    }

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

    private function chatKey(): string
    {
        return 'shop.ai_chat.'.$this->visitor();
    }

    private function imagesKey(): string
    {
        return 'shop.ai_images.'.$this->visitor();
    }

    private function rememberImage(string $path): void
    {
        Cache::put($this->imagesKey(), [...array_slice(Cache::get($this->imagesKey(), []), -19), $path], now()->addHours(12));
    }

    public function status(string $job)
    {
        $result = Cache::get($this->jobKey($job));

        if (! $result || $result['owner'] !== $this->visitor()) {
            return response()->json(['status' => 'missing', 'remaining' => $this->remaining()], 404);
        }

        return response()->json(collect($result)->except('owner')->all() + ['remaining' => $this->remaining()]);
    }

    private function prompt(array $data, array $size, bool $withShapeImage, bool $withReferences): string
    {
        $layers = (int) $data['layers'];
        $width = round((int) $size['inch'] * 2.54);
        $height = $layers * ((int) $size['inch'] <= 4 ? 3 : 4);
        [$outline, $notShapes] = self::OUTLINES[$data['shape']];
        $refIndex = $withShapeImage ? 3 : 2;

        if (SimplePrompt::on()) {
            // صورة 1 = المنتج (التصميم)، صورة 2 = المجسم (الشكل)، وبعدها صور الزبون
            return 'Image 1 is a real JOMACAKE cake: recreate it with the SAME design (same colours, decorations and details). '
                .($withShapeImage ? 'Image 2 is a plain grey mock-up of the required cake: use it ONLY for the shape, size and proportions. ' : '')
                .'Build that design onto this cake: '.($data['shape'] === 'original' ? 'the same shape as image 1' : $data['shape']).", 1 tier, {$size['inch']} inches, {$layers} sponge layers. "
                .($withReferences ? "Images {$refIndex} and after are the customer's photos for the requested changes; take only what they ask for. " : '')
                .(filled($data['note'] ?? null) ? self::changes($data['note']) : '')
                .(filled($data['writing'] ?? null) ? "Write exactly this text on the cake: \"{$data['writing']}\". " : '')
                .'Make it a real buttercream cake on a square '.((int) $size['inch'] <= 4 ? 'very light pink' : 'off-white').' cake board with a small white "JOMACAKE" label (pink letters) at its front-left corner. '
                .'Realistic bakery photo from the front, slightly above, plain light background, no people or hands. '
                .'Do not write any other words on the cake. '
                ."Remember: the cake shape is {$outline}.";
        }

        // نفس درس الطلب الخاص: الشكل شرط أول، وإلا ينسخ شكل صورة المنتج
        return "HARD RULE (most important): the cake must be {$outline}, with exactly ONE tier, {$notShapes}, "
            .'even if image 1 shows a different shape. '
            .'Image 1 is a real cake from the JOMACAKE bakery: copy its design onto the required shape: the frosting colours, '
            .'textures and every decoration (drawings, figures, piping, fruit…), built onto the new shape as described in SHAPE ADAPTATION. '
            .($withShapeImage ? 'Image 2 is a grey clay mock-up of the required cake: use it ONLY for the shape, outline, proportions and height; ignore its grey colour. ' : '')
            .($withReferences ? "Images {$refIndex} and after are the customer's reference photos for the requested changes: take the elements, colours or style they ask for, but do NOT copy their cake shape. " : '')
            ."Real size: {$size['inch']} inches ({$width} cm) wide and about {$height} cm tall ({$layers} sponge layers), clearly wider than tall. "
            .(filled($data['note'] ?? null) ? self::changes($data['note']) : 'Keep the design of image 1 as it is. ')
            .(filled($data['writing'] ?? null) ? "Write exactly this text on the cake, in the same language: \"{$data['writing']}\". " : '')
            .'Put the cake on a SQUARE flat '.((int) $size['inch'] <= 4 ? 'very light pink' : 'off-white').' cake board (NOT round), '
            .'with a small white rectangular label with "JOMACAKE" in pink serif capital letters at the front-left corner. '
            .CakeStyle::rule()
            .'A realistic professional bakery photo of ONE cake, the whole cake and board. No people, no hands. '
            ."Remember: {$outline}.";
    }

    private function finish(Request $request, string $job, int $status, array $payload)
    {
        if (defined('LARAVEL_START')) {
            Log::info('shop AI image', [
                'ok' => $status === 200,
                'seconds' => round(microtime(true) - LARAVEL_START),
                'quality' => config('shop.image_quality'),
                'references' => count($request->file('references', [])),
            ]);
        }

        Cache::put($this->jobKey($job), $payload + [
            'status' => $status === 200 ? 'done' : 'failed',
            'owner' => $this->visitor(),
        ], now()->addMinutes(15));

        return response()->json($payload + ['remaining' => $this->remaining()], $status);
    }

    private function jobKey(string $job): string
    {
        return "shop.ai_job.{$job}";
    }

    private function usedKey(): string
    {
        return 'shop.ai_used.'.$this->visitor();
    }

    private function visitor(): string
    {
        if (! session()->has('shop.visitor')) {
            session()->put('shop.visitor', (string) Str::uuid());
        }

        return session('shop.visitor');
    }

    // null = بدون حد
    public function remaining(): ?int
    {
        $limit = (int) config('shop.ai_limit');

        return $limit > 0 ? max(0, $limit - (int) Cache::get($this->usedKey(), 0)) : null;
    }

    /**
     * طلب الزبون (بكلامه) تعليمات تعديل، مو كلام ينكتب: "تحديد اليوم 3" يعني نحط العلامة على 3، ما نكتب الجملة
     */
    private static function changes(string $note): string
    {
        return 'Customer changes, in the customer\'s own words: «'.$note.'». '
            .'These words are INSTRUCTIONS describing what to change in the design (for example "تحديد اليوم 3" on a calendar cake means move the heart/marker to the number 3); '
            .'apply them exactly but NEVER write these instruction words on the cake. '
            .'Keep EVERY person, figure and element of image 1 that the customer did not ask to remove: when they ask to change or replace one person (for example a girl into a boy), '
            .'change only that person and keep the same number of people. '
            .'When the customer gives a photo of a real person to put on the cake, follow how image 1 shows its person, unless the customer asks otherwise: '
            .'if image 1 has a printed photo cut-out topper standing up on top of the cake, the new person is the same kind of standing photo topper; '
            .'if the people in image 1 are drawn in buttercream, draw the new person in buttercream in the same style (never a printed photo). '
            .'The only text allowed on the cake is the existing writing of image 1 '
            .'and any text given inside double quotes. ';
    }
}
