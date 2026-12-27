<?php

namespace Tests\Feature;

use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

class ShopTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();
        // الاختبارات القديمة على التعليمات الطويلة، والقصيرة لها اختبارها الخاص
        config(['cake_ar.prompt_style' => 'strict']);
    }

    private const API = 'https://jomacake.com/api/customer/v1';

    private function discount(int $id, int $amount, array $sizes, string $from, ?string $to, array $stores = [['id' => 1]]): array
    {
        return ['id' => $id, 'amount' => (string) $amount, 'type' => 'percent', 'is_active' => true, 'from_date' => $from, 'to_date' => $to,
            'sizes' => array_map(fn ($s) => ['id' => $s], $sizes), 'stores' => $stores];
    }

    private function variation(int $sizeId, string $inch, int $price, int $layerPrice, int $sort, string $minLayer = '2 layer'): array
    {
        return ['size_id' => $sizeId, 'price' => $price, 'layer_price' => $layerPrice, 'is_active' => true, 'sort_order' => $sort,
            'size' => ['id' => $sizeId, 'name' => "{$inch} Inch"], 'min_layer' => ['name' => $minLayer]];
    }

    /** مختصر من رد shop?store_id=1&category_id[0]=28 الحقيقي */
    private function fakeShop(): void
    {
        $discounts = [
            $this->discount(17, 10, [2], '2026-08-23T21:00:00.000000Z', null),
            $this->discount(18, 25, [4, 9, 10], '2026-08-23T21:00:00.000000Z', null),
            // خصم منتهي (مايو) ما ينحسب
            $this->discount(15, 15, [4, 9, 10], '2026-05-11T21:00:00.000000Z', '2026-05-25T20:59:59.000000Z', []),
        ];
        $flavors = [
            ['id' => 66, 'title_ar' => 'شوكولاته', 'title_en' => 'chocolate', 'price' => '0.00', 'sliced_image_url' => 'https://jomacake.com/public/s.png'],
            ['id' => 12, 'title_ar' => 'فانيلا', 'title_en' => 'vanilla', 'price' => '5.00', 'sliced_image_url' => null],
        ];
        $sizes = [
            ['id' => 2, 'people_number' => '1-2 people'], ['id' => 4, 'people_number' => '4-6 people'],
            ['id' => 9, 'people_number' => '8-10 people'],
        ];

        Http::fake([self::API.'/shop*' => Http::response(['cakes' => ['data' => [
            ['id' => 1454, 'enabled' => '1', 'is_active' => '1', 'name_ar' => 'كيكة سبايدر مان', 'image_url' => 'https://jomacake.com/api/public/products/1454.jpg',
                'require_text_writing' => true, 'flavors' => $flavors,
                'stuffings' => [['id' => 38, 'title_ar' => 'ويب كريم مع نوتيلا', 'title_en' => 'Nutella']],
                'sizes' => $sizes, 'variations' => [$this->variation(2, '4', 76, 0, 0)], 'discounts' => $discounts],
            ['id' => 1305, 'enabled' => '1', 'is_active' => '1', 'name_ar' => null, 'image_url' => 'https://jomacake.com/api/public/products/1305.jpg',
                'require_text_writing' => true, 'flavors' => $flavors,
                'stuffings' => [['id' => 313, 'title_ar' => 'ويب كريم مع زبدة الفستق', 'title_en' => 'Pistachio']],
                'sizes' => $sizes, 'variations' => [$this->variation(9, '8', 235, 25, 1), $this->variation(4, '6', 155, 20, 0)], 'discounts' => $discounts],
        ]]])]);
    }

    public function test_products_grid_shows_discounted_prices_and_serial_numbers(): void
    {
        $this->fakeShop();

        $this->get('/products')
            ->assertOk()
            ->assertSee('كيكة سبايدر مان')
            ->assertSee('S.N: 1305')
            ->assertSee('https://jomacake.com/api/public/products/1305.jpg')
            // 76 بخصم 10% = 68، و 155 (أول مقاس 6 إنش) بخصم 25% = 116، والخصم المنتهي ما ينحسب
            ->assertSeeInOrder(['68', '76'])
            ->assertSeeInOrder(['116', '155'])
            ->assertSee('خصم 25%')
            ->assertDontSee('خصم 15%')
            ->assertSee(route('shop.show', 1305));
    }

    public function test_product_page_has_sizes_layers_flavors_and_stuffings(): void
    {
        $this->fakeShop();

        $this->get('/products/1305')
            ->assertOk()
            ->assertSee('>الطلب<', false)
            ->assertSee('شاهد على طاولتك')
            ->assertDontSee('اكتب على الكعكة')
            ->assertDontSee('شوفيها 3D')
            ->assertSeeInOrder(['data-tab="0"', 'الشكل', 'data-tab="1"', 'الحجم', 'data-tab="2"', 'التعديل', 'data-tab="3"', 'النكهة', 'data-tab="4"', 'الطلب'], false)
            ->assertSee('S.N: 1305')
            // المقاسات بترتيب الموقع، وسعر الطبقة الزيادة
            ->assertSee('"sizes":[{"id":4,"inch":"6","people":"4-6","price":155,"min_layers":2,"max_layers":3,"layer_price":20,"discount":{"type":"percent","amount":25}}', false)
            ->assertSee('"extra":5', false)
            ->assertSee(json_encode('ويب كريم مع زبدة الفستق'), false)
            ->assertDontSee('إرسال للمراجعة');
    }

    public function test_unknown_product_is_404(): void
    {
        $this->fakeShop();

        $this->get('/products/999')->assertNotFound();
    }

    public function test_api_failure_shows_message_instead_of_products(): void
    {
        Http::fake([self::API.'/shop*' => Http::response('down', 500)]);

        $this->get('/products')->assertOk()->assertSee('المتجر مو متاح الحين');
    }

    private function fakeOpenAi(): void
    {
        Http::fake([
            'https://jomacake.com/api/public/products/*' => Http::response('jpeg-bytes', 200, ['Content-Type' => 'image/jpeg']),
            'https://api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]]),
        ]);
    }

    public function test_ai_edits_the_product_photo_with_the_customer_changes(): void
    {
        Storage::fake('public');
        config(['services.openai.key' => 'test-key', 'shop.ai_limit' => 5]);
        $this->fakeShop();
        $this->fakeOpenAi();

        $this->post('/products/1305/ai', [
            'shape' => 'heart',
            'note' => 'خلي اللون وردي',
            'writing' => 'Happy Birthday Sara',
            'size' => 9,
            'shape_image' => UploadedFile::fake()->image('shape.png'),
            'layers' => 3,
            'references' => [UploadedFile::fake()->image('pink.jpg')],
            'job' => 'job-12345678',
        ], ['Accept' => 'application/json'])
            ->assertOk()
            ->assertJsonPath('remaining', 4)
            ->assertJsonStructure(['image']);

        // صورة المنتج أول، وبعدها صور الزبون، والوصف والمقاس الحقيقي في الأمر
        Http::assertSent(function ($request) {
            if ($request->url() !== 'https://api.openai.com/v1/images/edits') {
                return false;
            }
            $parts = collect($request->data());
            $prompt = $parts->firstWhere('name', 'prompt')['contents'];

            return $parts->where('name', 'image[]')->count() === 3
                && $parts->firstWhere('name', 'image[]')['contents'] === 'jpeg-bytes'
                && str_contains($prompt, 'Happy Birthday Sara')
                && str_contains($prompt, 'HEART-shaped')
                && str_contains($prompt, 'خلي اللون وردي')
                // كلام الزبون تعليمات، ما ينكتب على الكيكة (مثل "تحديد اليوم 3")
                && str_contains($prompt, 'NEVER write these instruction words on the cake')
                && str_contains($prompt, 'keep the same number of people')
                && str_contains($prompt, 'if the people in image 1 are drawn in buttercream, draw the new person')
                && str_contains($prompt, '8 inches (20 cm)')
                && $parts->firstWhere('name', 'quality')['contents'] === 'medium';
        });

        $this->getJson('/products/ai/job-12345678')->assertOk()->assertJsonPath('status', 'done');
    }

    public function test_ready_page_on_jomacake_gets_its_frame_and_an_order_copy_of_the_image(): void
    {
        Storage::fake('public');
        $dir = sys_get_temp_dir().'/joma-ready-'.uniqid();
        config(['services.openai.key' => 'test-key', 'shop.ai_limit' => 5, 'shop.ready_order_dir' => $dir]);
        $this->fakeShop();
        $this->fakeOpenAi();

        $this->get('/products/ready-ai-frame?v=131')->assertOk()->assertSee('joma-ready-ai-v2', false);

        // نفس شكل المنتج، ومع شكل معاينة يصير بالشكل المطلوب
        $first = $this->post('/products/1305/ai', [
            'shape' => 'original', 'size' => 9, 'layers' => 2, 'note' => 'خلي اللون وردي',
            'ready_order_image' => '1', 'job' => 'f47ac10b-58cc-4372-a567-0e02b2c3d479',
        ], ['Accept' => 'application/json'])->assertOk();
        $hash = hash('sha256', 'png');
        $first->assertJsonPath('order_image', "/storage/orders/customer_product_attachments/ready/1305/{$hash}.png");
        $this->assertFileExists("{$dir}/1305/{$hash}.png");
        $this->getJson('/products/ai/f47ac10b-58cc-4372-a567-0e02b2c3d479')->assertJsonPath('order_image', "/storage/orders/customer_product_attachments/ready/1305/{$hash}.png");

        $this->post('/products/1305/ai', [
            'shape' => 'original', 'preview_shape' => 'heart', 'size' => 9, 'layers' => 2,
            'ready_order_image' => '1', 'job' => 'f47ac10b-58cc-4372-a567-0e02b2c3d480',
        ], ['Accept' => 'application/json'])->assertOk();

        $this->post('/products/1305/ai/edit', [
            'shape' => 'original', 'size' => 9, 'layers' => 2, 'instruction' => 'زيدي ورد',
            'image' => basename($first->json('image')), 'ready_order_image' => '1', 'job' => 'f47ac10b-58cc-4372-a567-0e02b2c3d481',
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('order_image', "/storage/orders/customer_product_attachments/ready/1305/{$hash}.png");

        $prompts = collect(Http::recorded())->filter(fn ($pair) => $pair[0]->url() === 'https://api.openai.com/v1/images/edits')
            ->map(fn ($pair) => collect($pair[0]->data())->firstWhere('name', 'prompt')['contents'])->values();
        $this->assertStringContainsString('SAME shape as the cake in image 1', $prompts[0]);
        $this->assertStringContainsString('HEART-shaped', $prompts[1]);
        $this->assertStringContainsString('زيدي ورد', $prompts[2]);

        // صفحتنا ما تطلب نسخة للطلب
        $this->post('/products/1305/ai', ['shape' => 'round', 'size' => 9, 'layers' => 2, 'job' => 'job-plain-123'], ['Accept' => 'application/json'])
            ->assertOk()->assertJsonMissingPath('order_image');

        array_map('unlink', glob("{$dir}/1305/*"));
        rmdir("{$dir}/1305");
        rmdir($dir);
    }

    public function test_product_page_has_an_ar_only_mode_for_the_store_ar_button(): void
    {
        $this->fakeShop();

        $this->get('/products/1305?ar=1&shape=round&size=9&layers=2')->assertOk()
            ->assertSee('ar-only-hint', false)
            ->assertSee("fromStore.get('ar') === '1'", false);
    }

    public function test_ar_only_mode_can_run_inside_the_store_page_window(): void
    {
        $this->fakeShop();

        $this->get('/products/1305?ar=1&embed=1')->assertOk()
            ->assertSee("fromStore.get('embed') === '1'", false)
            ->assertSee('.ar-embed .site-header { display: none; }', false);
    }

    public function test_a_product_from_another_category_is_fetched_on_its_own(): void
    {
        Http::fake([
            self::API.'/shop/312' => Http::response(['cake' => [
                'id' => 312, 'enabled' => '1', 'is_active' => '1', 'name_ar' => null, 'image_url' => 'https://jomacake.com/api/public/products/312.jpg',
                'sizes' => [['id' => 2, 'people_number' => '1-2 people']], 'variations' => [$this->variation(2, '4', 85, 0, 0)], 'discounts' => [],
            ]]),
            self::API.'/shop/999' => Http::response(['success' => false], 404),
        ]);
        $this->fakeShop();

        $this->get('/products/312')->assertOk()->assertSee('312');
        $this->get('/products/999')->assertNotFound();
    }

    public function test_ai_needs_a_shape_and_respects_the_limit(): void
    {
        config(['services.openai.key' => 'test-key', 'shop.ai_limit' => 1]);
        $this->fakeShop();
        $this->fakeOpenAi();
        Storage::fake('public');
        $this->withoutMiddleware(ThrottleRequests::class);

        $this->postJson('/products/1305/ai', ['shape' => 'square', 'size' => 9, 'layers' => 2, 'job' => 'job-aaaaaaaa'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('shape');

        $this->postJson('/products/1305/ai', ['shape' => 'round', 'size' => 9, 'layers' => 2, 'job' => 'job-bbbbbbbb'])->assertOk();
        $this->postJson('/products/1305/ai', ['shape' => 'round', 'note' => 'أزرق', 'size' => 9, 'layers' => 2, 'job' => 'job-cccccccc'])->assertStatus(429);
    }

    public function test_product_chat_first_step_asks_generate_or_continue(): void
    {
        config(['services.openai.key' => 'test-key']);
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->fakeShop();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response(['choices' => [['message' => ['content' => json_encode(
                ['reply' => 'تمام، اضغطي التالي', 'action' => 'skip', 'note' => 'لون وردي'], JSON_UNESCAPED_UNICODE)]]]]),
        ]);

        $this->postJson('/products/1305/ai/chat', ['shape' => 'star', 'size' => 4, 'layers' => 2, 'stage' => 'first', 'messages' => [
            ['role' => 'user', 'content' => 'خليها وردي'],
            ['role' => 'assistant', 'content' => 'تبين أولّد لك صورة؟'],
            ['role' => 'user', 'content' => 'لا كملي'],
        ]])->assertOk()->assertJsonPath('action', 'skip');

        // تعليمات صفحة المنتج: يكمّل على نفس المنتج والوصف
        Http::assertSent(fn ($r) => str_contains($r['messages'][0]['content'] ?? '', 'ready-made JOMACAKE shop cake')
            && str_contains($r['messages'][0]['content'], '"generate"|"skip"|"ask"'));
    }

    public function test_ready_page_chat_keeps_the_product_shape(): void
    {
        config(['services.openai.key' => 'test-key']);
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->fakeShop();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response(['choices' => [['message' => ['content' => json_encode(
                ['reply' => 'وش تبين نكتب على الكيكة؟', 'action' => 'ask', 'note' => 'وردي', 'writing_status' => 'unknown'], JSON_UNESCAPED_UNICODE)]]]]),
        ]);

        $this->get('/products/ready-ai-frame')->assertSee("type: 'chat-result'", false);
        $this->postJson('/products/1305/ai/chat', ['shape' => 'original', 'size' => 4, 'layers' => 2, 'stage' => 'first',
            'writing_state' => 'unknown', 'messages' => [['role' => 'user', 'content' => 'خليها وردي']]])
            ->assertOk()->assertJsonPath('action', 'ask');

        Http::assertSent(fn ($r) => str_contains($r['messages'][0]['content'] ?? '', 'SAME shape as the cake in image 1'));
    }

    public function test_product_chat_generates_straight_away_without_confirmation(): void
    {
        config(['services.openai.key' => 'test-key']);
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->fakeShop();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response(['choices' => [['message' => ['content' => json_encode(
                ['reply' => 'أبشري، أجهز لك الصورة الحين', 'action' => 'generate', 'note' => 'ورد وردي', 'writing_status' => 'same', 'writing' => ''], JSON_UNESCAPED_UNICODE)]]]]),
        ]);

        $this->postJson('/products/1305/ai/chat', ['shape' => 'original', 'size' => 4, 'layers' => 2, 'stage' => 'first',
            'writing_state' => 'unknown', 'messages' => [['role' => 'user', 'content' => 'حطي ورد وردي']]])
            ->assertOk()
            ->assertJsonPath('action', 'generate')
            ->assertJsonPath('writing_status', 'same');

        // طلب المدير: أي تعديل يولّد على طول، بدون سؤال تأكيد ولا سؤال عن الكتابة
        // والموديل يشوف صورة المنتج ويكتب خطة دقيقة (كل شخص في الكيكة) للرسم
        Http::assertSent(fn ($r) => str_contains($r['messages'][0]['content'] ?? '', 'Do NOT ask for confirmation')
            && str_contains($r['messages'][0]['content'], 'keep the writing of the product photo')
            && str_contains($r['messages'][0]['content'], 'list EVERY one of them')
            && ($r['messages'][1]['content'][1]['type'] ?? null) === 'image_url');
        $this->get('/products/ready-ai-frame')->assertSee('data.plan || data.note', false);
    }

    public function test_product_chat_understands_the_writing_like_the_special_order(): void
    {
        config(['services.openai.key' => 'test-key']);
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->fakeShop();
        Http::fake([
            'https://api.openai.com/v1/chat/completions' => Http::response(['choices' => [['message' => ['content' => json_encode(
                ['reply' => 'تمام، أولّد لك الصورة؟', 'action' => 'ask', 'note' => '', 'writing_status' => 'none', 'writing' => ''], JSON_UNESCAPED_UNICODE)]]]]),
        ]);

        // محادثة طويلة (أكثر من 20 رسالة) ما تنرفض
        $messages = collect(range(1, 31))->map(fn ($n) => ['role' => $n % 2 ? 'user' : 'assistant', 'content' => "رسالة {$n}"])->all();
        $this->postJson('/products/1305/ai/chat', ['shape' => 'star', 'size' => 4, 'layers' => 2, 'stage' => 'first',
            'writing_state' => 'text', 'writing' => 'Happy Day', 'messages' => $messages])
            ->assertOk()
            ->assertJsonPath('writing_status', 'none');

        Http::assertSent(fn ($r) => str_contains($r['messages'][0]['content'] ?? '', 'WRITING ON THE CAKE so far: exactly "Happy Day"')
            && str_contains(json_encode($r['messages'], JSON_UNESCAPED_UNICODE), 'رسالة 31')
            && ! str_contains(json_encode($r['messages'], JSON_UNESCAPED_UNICODE), 'رسالة 1"'));
    }

    public function test_product_chat_knows_the_fixed_specs_and_edit_keeps_the_shape(): void
    {
        Storage::fake('public');
        config(['services.openai.key' => 'test-key', 'shop.ai_limit' => 5]);
        $this->withoutMiddleware(ThrottleRequests::class);
        $this->fakeShop();
        Http::fake([
            'https://jomacake.com/api/public/products/*' => Http::response('jpeg-bytes', 200, ['Content-Type' => 'image/jpeg']),
            'https://api.openai.com/v1/chat/completions' => Http::response(['choices' => [['message' => ['content' => json_encode(
                ['reply' => 'تمام، بخليها ذهبي', 'action' => 'edit', 'instruction' => 'Make the writing gold.'], JSON_UNESCAPED_UNICODE)]]]]),
            'https://api.openai.com/v1/images/edits' => Http::response(['data' => [['b64_json' => base64_encode('png')]]]),
        ]);
        $specs = ['shape' => 'star', 'size' => 4, 'layers' => 2];

        $this->postJson('/products/1305/ai/chat', $specs + ['messages' => [['role' => 'user', 'content' => 'خلي الكتابة ذهبي']]])
            ->assertOk()
            ->assertJsonPath('action', 'edit')
            ->assertJsonPath('instruction', 'Make the writing gold.');
        Http::assertSent(fn ($r) => str_contains($r->url(), 'chat/completions')
            && str_contains($r['messages'][0]['content'], 'FIVE-POINTED STAR')
            && str_contains($r['messages'][0]['content'], '6 inches'));

        $first = $this->postJson('/products/1305/ai', $specs + ['job' => 'job-first123'])->assertOk();
        $this->postJson('/products/1305/ai/edit', $specs + [
            'image' => basename($first->json('image')), 'instruction' => 'Make the writing gold.', 'job' => 'job-edit1234',
            'previous' => ['Replace the giraffe with an elephant.', 'Use 6 balloons.'],
        ])->assertOk()->assertJsonPath('remaining', 3);

        Http::assertSent(function ($r) {
            $prompt = collect($r->data())->firstWhere('name', 'prompt')['contents'] ?? '';

            // التعديلات اللي قبل تبقى، وما يتغير عدد أو اتجاه شي ما انطلب
            return str_contains($prompt, 'Apply ONLY these new changes: Make the writing gold.') && str_contains($prompt, 'FIVE-POINTED STAR')
                && str_contains($prompt, '1) Replace the giraffe with an elephant. 2) Use 6 balloons.')
                && str_contains($prompt, 'exact NUMBER');
        });

        // صورة مو من نفس الزائر ما تنعدّل
        $this->postJson('/products/1305/ai/edit', $specs + [
            'image' => '20260101-000000-abcdef-product-1305.png', 'instruction' => 'x', 'job' => 'job-edit5678',
        ])->assertStatus(422);
    }
}
