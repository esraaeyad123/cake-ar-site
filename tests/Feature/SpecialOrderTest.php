<?php

namespace Tests\Feature;

use App\Services\SimplePrompt;
use App\Services\SpecialOrderOptions;
use Illuminate\Http\UploadedFile;
use Illuminate\Routing\Middleware\ThrottleRequests;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Tests\TestCase;

class SpecialOrderTest extends TestCase
{
    private const API = 'https://jomacake.com/api/customer/v1';

    protected function setUp(): void
    {
        parent::setUp();

        config(['services.openai.key' => 'test-key']);
        // الاختبارات القديمة على التعليمات الطويلة، والقصيرة لها اختبارها الخاص
        config(['cake_ar.prompt_style' => 'strict']);
    }

    private function fakeJomacake(): void
    {
        $item = fn ($id, $ar, $type) => ['id' => $id, 'title_ar' => $ar, 'title_en' => $ar, 'type' => $type, 'parent_id' => '301',
            'sliced_image_url' => "https://jomacake.com/public/{$id}.png", 'element_image_url' => null, 'front_image_url' => null];

        Http::fake([
            self::API.'/special-request/sizes' => Http::response(['success' => true, 'data' => [
                ['id' => 2, 'name' => '4 Inch', 'people_number' => '1-2 people', 'price' => '65.00'],
                ['id' => 9, 'name' => '8 Inch', 'people_number' => '8-10 people', 'price' => '155.00'],
            ]]),
            self::API.'/cakes-pricing' => Http::response([
                ['type' => 'flavor', 'flavor_id' => '314', 'stuffing_id' => null, 'layer_id' => null, 'size_id' => '2', 'price' => '0.00'],
                ['type' => 'stuffing', 'flavor_id' => null, 'stuffing_id' => '312', 'layer_id' => null, 'size_id' => '2', 'price' => '10.00'],
                ['type' => 'stuffing', 'flavor_id' => null, 'stuffing_id' => '312', 'layer_id' => null, 'size_id' => '9', 'price' => '15.00'],
                ['type' => 'layer', 'flavor_id' => null, 'stuffing_id' => null, 'layer_id' => '2', 'size_id' => '2', 'price' => '0.00'],
            ]),
            self::API.'/cake-items/flavor*' => Http::response([$item(314, 'شوكولاته', 'flavor'), $item(12, 'فانيلا عادية', 'flavor')]),
            self::API.'/cake-items/stuffing*' => Http::response([$item(312, 'ويب كريم مع نوتيلا', 'stuffing')]),
        ]);
    }

    public function test_page_switches_between_arabic_and_english(): void
    {
        $this->fakeJomacake();

        // الافتراضي عربي
        $this->get('/special-order')->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('أرفقي الصورة المطلوبة');

        // ?lang=en إنجليزي، ويبقى إنجليزي وهو يتنقل داخل موقعنا
        $this->get('/special-order?lang=en')->assertOk()
            ->assertSee('dir="ltr"', false)
            ->assertSee('Attach the cake photo')
            ->assertSee('Send for review')
            ->assertDontSee('أرفقي الصورة المطلوبة');
        $this->get('/special-order', ['Referer' => 'http://localhost/?lang=en'])->assertSee('Attach the cake photo');

        // رسائل السيرفر بنفس اللغة
        $this->postJson('/special-order/ai', ['shape' => 'round', 'size' => '6in', 'layers' => 2, 'style' => 'plain'])
            ->assertStatus(422)
            ->assertJsonPath('errors.references.0', 'Choose the cake photo first.');

        $this->get('/special-order?lang=ar')->assertSee('dir="rtl"', false);

        // جا من jomacake.com العربي بدون lang: عربي حتى لو ضغط EN قبل
        $this->get('/special-order?lang=en');
        $this->get('/special-order', ['Referer' => 'https://jomacake.com/ar'])->assertSee('dir="rtl"', false);
    }

    public function test_page_has_five_tabs_and_special_order_options_from_api(): void
    {
        $this->fakeJomacake();

        $this->get('/special-order')
            ->assertOk()
            ->assertSeeInOrder(['data-tab="0"', 'الشكل', 'data-tab="1"', 'الحجم', 'data-tab="2"', 'الوصف', 'data-tab="3"', 'النكهة', 'data-tab="4"', 'التاريخ'], false)
            ->assertSee('أرفقي الصورة المطلوبة')
            ->assertSee('شاهد على طاولتك')
            ->assertDontSee('سجّلي وصف صوتي')
            ->assertSee('إرسال للمراجعة')
            // كيك سادة فقط: ما فيه اختيار فنتج
            ->assertDontSee('data-style="vintage"', false)
            ->assertSee('"people":"8-10"', false)
            // نكهات الطلب الخاص فقط (اللي لها سعر)، والحشوة بزيادة حسب المقاس
            ->assertSee('"name":'.json_encode('شوكولاته'), false)
            ->assertDontSee(json_encode('فانيلا عادية'), false)
            ->assertSee('"extra":{"4":10,"8":15}', false)
            // كروت الأشكال، وكيك الأدوار شكل بحاله
            ->assertSee("{ key: 'tier2', name: ", false)
            ->assertSee("{ key: 'sunset', name: ", false)
            ->assertSee("{ key: 'wall', name: ", false)
            // السن ست بنفس سعر الكعكة الخاصة، والوال كيك دورين بنص السعر
            ->assertSee('"sunset":{"sizes":["6in","8in"],"layers":2,"tiers":1,"price_factor":1,"vintage":false}', false)
            ->assertSee('"wall":{"sizes":["tier2_8-6"],"layers":2,"tiers":2,"price_factor":0.5,"vintage":true}', false);
    }

    public function test_prices_come_from_jomacake_api_and_tiers_add_up_every_tier(): void
    {
        Http::fake([
            self::API.'/special-request/sizes' => Http::response(['success' => true, 'data' => [
                ['id' => 2, 'name' => '4 Inch', 'people_number' => '1-2 people', 'price' => '70.00'],
                ['id' => 4, 'name' => '6 Inch', 'people_number' => '4-6 people', 'price' => '110.00'],
            ]]),
            self::API.'/cakes-pricing' => Http::response([
                ['type' => 'layer', 'layer_id' => '2', 'size_id' => '2', 'price' => '0.00'],
                ['type' => 'layer', 'layer_id' => '3', 'size_id' => '2', 'price' => '10.00'],
                ['type' => 'layer', 'layer_id' => '2', 'size_id' => '4', 'price' => '0.00'],
                ['type' => 'layer', 'layer_id' => '3', 'size_id' => '4', 'price' => '20.00'],
                ['type' => 'layer', 'layer_id' => '13', 'size_id' => '4', 'price' => '40.00'], // 4 طبقات
            ]),
            self::API.'/cake-items/*' => Http::response([]),
        ]);

        // دورين 6/4 = سعر 6 إنش + سعر 4 إنش بنفس عدد الطبقات (110+70، 130+80)
        $this->get('/special-order')
            ->assertOk()
            ->assertSee('const prices = {"4in":{"2":70,"3":80},"6in":{"2":110,"3":130,"4":150},"tier2_6-4":{"2":180,"3":210}}', false);
    }

    public function test_fallback_prices_when_api_is_down(): void
    {
        Http::fake(['*' => Http::response(null, 500)]);

        // 8 إنش 155 + 4 طبقات 50، و3 أدوار 10/8/6 = مجموع الأدوار (200+155+110، 230+180+130)
        $this->get('/special-order')
            ->assertOk()
            ->assertSee('"8in":{"2":155,"3":180,"4":205}', false)
            ->assertSee('"tier3_10-8-6":{"2":465,"3":540}', false);
    }

    public function test_ai_image_uses_reference_photo_and_selected_specs(): void
    {
        Storage::fake('public');
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);

        $response = $this->post('/special-order/ai', [
            'shape' => 'round',
            'size' => 'tier2_8-6',
            'layers' => 3,
            'style' => 'vintage',
            'note' => 'ورد أبيض',
            'references' => [UploadedFile::fake()->image('cake.jpg')], 'job' => 'job-'.Str::random(10),
        ], ['Accept' => 'application/json'])->assertOk();

        $this->assertSame(4, $response->json('remaining'));
        $this->assertCount(1, Storage::disk('public')->files('ai-cakes'));
        Http::assertSent(function ($request) {
            $prompt = collect($request->data())->firstWhere('name', 'prompt')['contents'] ?? '';

            return str_contains($request->url(), 'images/edits')
                && str_contains($prompt, '2-tier stacked cake, tiers from bottom to top: 8 inches, 6 inches')
                && str_contains($prompt, '3 sponge layers')
                && str_contains($prompt, 'Lambeth')
                && str_contains($prompt, 'ورد أبيض');
        });
    }

    public function test_simple_prompt_is_short_and_keeps_shape_size_and_customer_request(): void
    {
        config(['cake_ar.prompt_style' => 'simple']);
        Storage::fake('public');
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);

        $this->post('/special-order/ai', [
            'shape' => 'cone', 'size' => '6in', 'layers' => 2, 'style' => 'plain', 'note' => 'ابغاها زي الصورة',
            'references' => [UploadedFile::fake()->image('dress.jpg')], 'job' => 'job-'.Str::random(10),
            'shape_image' => UploadedFile::fake()->image('shape.png'),
        ], ['Accept' => 'application/json'])->assertOk();

        Http::assertSent(function ($request) {
            $prompt = collect($request->data())->firstWhere('name', 'prompt')['contents'] ?? '';

            return str_word_count($prompt) < 200
                && str_contains($prompt, 'Image 1 is a plain grey mock-up')
                && str_contains($prompt, 'SAME design')
                && str_contains($prompt, 'cone')
                && str_contains($prompt, '6 inches')
                && str_contains($prompt, 'ابغاها زي الصورة')
                && str_contains($prompt, 'JOMACAKE')
                && ! str_contains($prompt, 'HOUSE STYLE');
        });
    }

    public function test_simple_edit_prompt_applies_the_change_and_does_not_freeze_decorations(): void
    {
        $prompt = SimplePrompt::edit('perfectly ROUND', 'round, 1 tier, 6 inches', 'a square board', 'Make all the ribbons white.', [], false);

        // كان "خل الزينة زي ما هي" يمنع تغيير لون الشرايط
        $this->assertStringContainsString('Apply this change clearly and completely', $prompt);
        $this->assertStringContainsString('Make all the ribbons white.', $prompt);
        $this->assertStringNotContainsString('white..', $prompt);
        $this->assertStringNotContainsString('its decorations', $prompt);
    }

    public function test_3d_snapshot_is_sent_first_to_set_the_shape(): void
    {
        Storage::fake('public');
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);

        $this->post('/special-order/ai', [
            'shape' => 'heart', 'size' => '6in', 'layers' => 2, 'style' => 'plain',
            'references' => [UploadedFile::fake()->image('cake.jpg')], 'job' => 'job-'.Str::random(10),
            'shape_image' => UploadedFile::fake()->image('shape.png'),
        ], ['Accept' => 'application/json'])->assertOk();

        Http::assertSent(function ($request) {
            $parts = collect($request->data());
            $images = $parts->where('name', 'image[]')->pluck('filename')->values()->all();

            $prompt = $parts->firstWhere('name', 'prompt')['contents'];

            // صور الزبون بس (بدون صور أمثلة: كان ينسخ رسوماتها)، والأسلوب قاعدة مكتوبة
            return $images === ['shape.png', 'cake.jpg']
                && str_contains($prompt, 'NOTHING EXTRA')
                && str_contains($prompt, 'SHAPE ADAPTATION')
                && str_contains($prompt, 'WRITING: put text on the cake ONLY when the customer explicitly asks')
                && str_contains($prompt, 'JOMACAKE HOUSE STYLE')
                && str_contains($prompt, 'ONE EXCEPTION, photo toppers')
                && str_contains($prompt, 'never rotated or diagonal')
                && str_contains($prompt, 'CAMERA: photograph it exactly like JOMACAKE')
                && ! str_contains($prompt, 'three-quarter view')
                && str_contains($parts->firstWhere('name', 'prompt')['contents'], 'Image 1 is a grey clay mock-up')
                && str_contains($parts->firstWhere('name', 'prompt')['contents'], 'heart-shaped');
        });
    }

    public function test_five_real_images_per_visitor_and_failures_do_not_count(): void
    {
        // حد الطلبات بالدقيقة (throttle) موضوع ثاني، نوقفه هنا عشان نختبر عدد الصور بس
        $this->withoutMiddleware(ThrottleRequests::class);
        Storage::fake('public');
        Http::fakeSequence('api.openai.com/*')
            ->push(['error' => ['code' => 'server_error', 'message' => 'boom']], 500) // فشل: ما ينحسب
            ->push(['data' => [['b64_json' => base64_encode('png')]]])
            ->push(['data' => [['b64_json' => base64_encode('png')]]])
            ->push(['data' => [['b64_json' => base64_encode('png')]]])
            ->push(['data' => [['b64_json' => base64_encode('png')]]])
            ->push(['data' => [['b64_json' => base64_encode('png')]]])
            ->push(['data' => [['b64_json' => base64_encode('png')]]]);
        $send = fn () => $this->post('/special-order/ai', [
            'shape' => 'heart', 'size' => '6in', 'layers' => 2, 'style' => 'plain',
            'references' => [UploadedFile::fake()->image('cake.jpg')], 'job' => 'job-'.Str::random(10),
        ], ['Accept' => 'application/json']);

        $send()->assertStatus(422)->assertJson(['remaining' => 5]);
        foreach ([4, 3, 2, 1, 0] as $left) {
            $send()->assertOk()->assertJson(['remaining' => $left]);
        }
        $send()->assertStatus(429);
        Http::assertSentCount(6);

        // "إرسال للمراجعة" يجدّد الصور
        $this->postJson('/special-order/review')->assertOk()->assertJson(['remaining' => 5]);
        $send()->assertOk()->assertJson(['remaining' => 4]);
    }

    public function test_limit_zero_means_unlimited_for_testing(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        config(['special_order.ai_limit' => 0]);
        Storage::fake('public');
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);

        foreach (range(1, 7) as $i) {
            $this->post('/special-order/ai', [
                'shape' => 'round', 'size' => '6in', 'layers' => 2, 'style' => 'plain',
                'references' => [UploadedFile::fake()->image('cake.jpg')], 'job' => 'job-'.Str::random(10),
            ], ['Accept' => 'application/json'])->assertOk()->assertJson(['remaining' => null]);
        }
        $this->get('/special-order')->assertSee('aiRemaining: null', false);
    }

    public function test_result_can_be_fetched_by_job_if_the_request_was_cut(): void
    {
        Storage::fake('public');
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);

        $this->post('/special-order/ai', [
            'shape' => 'round', 'size' => '6in', 'layers' => 2, 'style' => 'plain',
            'references' => [UploadedFile::fake()->image('cake.jpg')], 'job' => 'job-abc12345',
        ], ['Accept' => 'application/json'])->assertOk();

        $this->getJson('/special-order/ai/job-abc12345')
            ->assertOk()
            ->assertJson(['status' => 'done', 'remaining' => 4])
            ->assertJsonStructure(['image']);
        $this->getJson('/special-order/ai/job-unknown1')->assertNotFound()->assertJson(['status' => 'missing']);
    }

    public function test_sunset_ai_image_only_allows_its_sizes(): void
    {
        Storage::fake('public');
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);
        $send = fn ($size) => $this->post('/special-order/ai', [
            'shape' => 'sunset', 'size' => $size, 'layers' => 2, 'style' => 'plain',
            'references' => [UploadedFile::fake()->image('cake.jpg')], 'job' => 'job-'.Str::random(10),
        ], ['Accept' => 'application/json']);

        $send('10in')->assertStatus(422)->assertJsonValidationErrors('size');
        $send('8in')->assertOk();
        Http::assertSent(function ($request) {
            $prompt = collect($request->data())->firstWhere('name', 'prompt')['contents'] ?? '';

            return str_contains($prompt, 'half-circle') && str_contains($prompt, '8 inches (20 cm) wide');
        });
    }

    public function test_wall_cake_is_half_of_an_8_6_cake_on_a_standing_board(): void
    {
        Storage::fake('public');
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);
        $send = fn ($size) => $this->post('/special-order/ai', [
            'shape' => 'wall', 'size' => $size, 'layers' => 2, 'style' => 'vintage',
            'references' => [UploadedFile::fake()->image('cake.jpg')], 'job' => 'job-'.Str::random(10),
        ], ['Accept' => 'application/json']);

        $send('8in')->assertStatus(422)->assertJsonValidationErrors('size');
        $send('tier2_8-6')->assertOk();

        Http::assertSent(function ($request) {
            $prompt = collect($request->data())->firstWhere('name', 'prompt')['contents'] ?? '';

            return str_contains($prompt, 'FRONT HALF of a round tiered cake')
                && str_contains($prompt, 'leans slightly back')
                && str_contains($prompt, 'bottom tier 8 inches (20 cm) wide, top tier 6 inches')
                && str_contains($prompt, 'Lambeth');
        });
    }

    public function test_ai_note_allows_500_characters(): void
    {
        Storage::fake('public');
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);
        $send = fn ($note) => $this->post('/special-order/ai', [
            'shape' => 'round', 'size' => '6in', 'layers' => 2, 'style' => 'plain', 'note' => $note,
            'references' => [UploadedFile::fake()->image('cake.jpg')], 'job' => 'job-'.Str::random(10),
        ], ['Accept' => 'application/json']);

        $send(str_repeat('ا', 500))->assertOk();
        $send(str_repeat('ا', 501))->assertStatus(422)->assertJsonPath('errors.note.0', 'الملاحظة طويلة، الحد 500 حرف.');
    }

    public function test_up_to_six_reference_photos_are_sent_after_the_3d_snapshot(): void
    {
        Storage::fake('public');
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);
        $send = fn ($count) => $this->post('/special-order/ai', [
            'shape' => 'round', 'size' => '6in', 'layers' => 2, 'style' => 'plain', 'job' => 'job-'.Str::random(10),
            'references' => collect(range(1, $count))->map(fn ($i) => UploadedFile::fake()->image("ref{$i}.jpg"))->all(),
            'shape_image' => UploadedFile::fake()->image('shape.png'),
        ], ['Accept' => 'application/json']);

        $send(7)->assertStatus(422)->assertJsonPath('errors.references.0', 'الحد 6 صور.');
        $send(6)->assertOk();

        Http::assertSent(fn ($request) => collect($request->data())->where('name', 'image[]')->pluck('filename')->values()->all()
            === ['shape.png', 'ref1.jpg', 'ref2.jpg', 'ref3.jpg', 'ref4.jpg', 'ref5.jpg', 'ref6.jpg']);
    }

    public function test_chosen_shape_is_a_hard_rule_over_the_reference_shape(): void
    {
        Storage::fake('public');
        config(['special_order.image_quality' => 'high', 'services.openai.image_quality' => 'medium']);
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);

        $this->post('/special-order/ai', [
            'shape' => 'round', 'size' => '10in', 'layers' => 2, 'style' => 'plain', 'job' => 'job-'.Str::random(10),
            'references' => [UploadedFile::fake()->image('heart-cake.jpg')],
        ], ['Accept' => 'application/json'])->assertOk();

        Http::assertSent(function ($request) {
            $parts = collect($request->data());
            $prompt = $parts->firstWhere('name', 'prompt')['contents'];

            return str_starts_with($prompt, 'HARD RULE (most important): the cake must be perfectly ROUND')
                && str_contains($prompt, 'exactly ONE tier, NOT heart-shaped, NOT square')
                && str_ends_with($prompt, 'Remember: perfectly ROUND (a circle when seen from above), exactly ONE tier.')
                // جودة الكعكة الخاصة لحالها
                && $parts->firstWhere('name', 'quality')['contents'] === 'high';
        });
    }

    public function test_prompt_keeps_real_size_and_square_jomacake_board(): void
    {
        Storage::fake('public');
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);

        $this->post('/special-order/ai', [
            'shape' => 'round', 'size' => '4in', 'layers' => 2, 'style' => 'plain', 'job' => 'job-'.Str::random(10),
            'references' => [UploadedFile::fake()->image('cake.jpg')],
        ], ['Accept' => 'application/json'])->assertOk();

        Http::assertSent(function ($request) {
            $prompt = collect($request->data())->firstWhere('name', 'prompt')['contents'];

            return str_contains($prompt, 'a small mini cake for 1-2 people. The cake is 6 cm tall')
                && str_contains($prompt, '10 cm wide')
                && str_contains($prompt, 'WIDER THAN IT IS TALL')
                && str_contains($prompt, 'SQUARE flat very light pink cake board (NOT round)')
                && str_contains($prompt, '"JOMACAKE"');
        });
    }

    public function test_wings_shape_uses_the_wings_outline_in_the_prompt(): void
    {
        Storage::fake('public');
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);
        $this->post('/special-order/ai', [
            'shape' => 'wings', 'size' => '10in', 'layers' => 2, 'style' => 'plain', 'job' => 'job-'.Str::random(10),
            'references' => [UploadedFile::fake()->image('wings.jpg')],
        ], ['Accept' => 'application/json'])->assertOk();

        Http::assertSent(fn ($request) => str_contains(collect($request->data())->firstWhere('name', 'prompt')['contents'], 'a pair of ANGEL WINGS when seen from above'));
    }

    public function test_new_shapes_oval_slice_book_use_their_outline_and_sizes(): void
    {
        $this->withoutMiddleware(ThrottleRequests::class);
        Storage::fake('public');
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);
        $send = fn ($shape, $size) => $this->post('/special-order/ai', [
            'shape' => $shape, 'size' => $size, 'layers' => 2, 'style' => 'plain', 'job' => 'job-'.Str::random(10),
            'references' => [UploadedFile::fake()->image('cake.jpg')],
        ], ['Accept' => 'application/json']);

        $send('oval', '4in')->assertStatus(422)->assertJsonValidationErrors('size');
        $send('oval', '10in')->assertOk();
        $send('oval2', '8in')->assertStatus(422)->assertJsonValidationErrors('size');
        $send('oval2', 'tier2_10-8')->assertOk();
        $send('slice', '8in')->assertOk();
        $send('book', '6in')->assertOk();

        foreach (['an OVAL (an ellipse', 'TWO stacked OVAL tiers', 'a single CAKE SLICE', 'an OPEN BOOK when seen from above'] as $outline) {
            Http::assertSent(fn ($request) => str_contains(collect($request->data())->firstWhere('name', 'prompt')['contents'], $outline));
        }
        $this->get('/special-order')
            ->assertSee('"oval2":{"sizes":["tier2_8-6","tier2_10-8"],"layers":[2,3],"tiers":2,"price_factor":1,"vintage":true}', false)
            ->assertSee("key: 'oval'", false)->assertSee("key: 'slice'", false)->assertSee("key: 'book'", false);
    }

    public function test_star_shape_allows_6_8_inch_and_2_3_layers(): void
    {
        Storage::fake('public');
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);
        $send = fn ($size, $layers) => $this->post('/special-order/ai', [
            'shape' => 'star', 'size' => $size, 'layers' => $layers, 'style' => 'plain', 'job' => 'job-'.Str::random(10),
            'references' => [UploadedFile::fake()->image('star.jpg')],
        ], ['Accept' => 'application/json']);

        $send('4in', 2)->assertStatus(422)->assertJsonValidationErrors('size');
        $send('8in', 4)->assertStatus(422)->assertJsonValidationErrors('layers');
        $send('8in', 3)->assertOk();

        Http::assertSent(fn ($request) => str_contains(collect($request->data())->firstWhere('name', 'prompt')['contents'], 'a FIVE-POINTED STAR when seen from above'));
        $this->get('/special-order')->assertSee('"star":{"sizes":["6in","8in"],"layers":[2,3],"tiers":1,"price_factor":1,"vintage":true}', false);
        $this->get('/special-order')->assertSee('"wings":{"sizes":["6in","8in","10in"],"layers":[2,3],"tiers":1,"price_factor":1,"vintage":false}', false)->assertSee("key: 'wings'", false);
    }

    public function test_dome_shape_is_3_layers_6_to_10_inch_plain(): void
    {
        Storage::fake('public');
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);
        $send = fn ($size, $layers) => $this->post('/special-order/ai', [
            'shape' => 'dome', 'size' => $size, 'layers' => $layers, 'style' => 'plain', 'job' => 'job-'.Str::random(10),
            'references' => [UploadedFile::fake()->image('dome.jpg')],
        ], ['Accept' => 'application/json']);

        $send('4in', 3)->assertStatus(422)->assertJsonValidationErrors('size');
        $send('10in', 2)->assertStatus(422)->assertJsonValidationErrors('layers');
        $send('10in', 3)->assertOk();

        Http::assertSent(fn ($request) => str_contains(collect($request->data())->firstWhere('name', 'prompt')['contents'], 'a smooth DOME (half-sphere)'));
        $this->get('/special-order')->assertSee('"dome":{"sizes":["6in","8in","10in"],"layers":3,"tiers":1,"price_factor":1,"vintage":false}', false);
    }

    public function test_ai_requires_a_reference_photo(): void
    {
        Http::fake();

        $this->postJson('/special-order/ai', ['shape' => 'round', 'size' => '6in', 'layers' => 2, 'style' => 'plain'])
            ->assertStatus(422)
            ->assertJsonValidationErrors('references');
        Http::assertNothingSent();
    }

    private function chatReply(array $answer)
    {
        return Http::response(['choices' => [['message' => ['content' => json_encode($answer, JSON_UNESCAPED_UNICODE)]]]]);
    }

    public function test_chat_turns_the_request_into_an_edit_and_keeps_the_fixed_specs(): void
    {
        Http::fake(['api.openai.com/v1/chat/completions' => $this->chatReply([
            'reply' => 'تمام، بخلي الورد أبيض',
            'action' => 'edit',
            'instruction' => 'Make the flowers white.',
        ])]);

        $this->postJson('/special-order/ai/chat', [
            'shape' => 'heart', 'size' => '8in', 'layers' => 3, 'style' => 'plain',
            'messages' => [['role' => 'user', 'content' => 'خلي الورد أبيض']],
        ])
            ->assertOk()
            ->assertJsonPath('action', 'edit')
            ->assertJsonPath('instruction', 'Make the flowers white.')
            ->assertJsonPath('reply', 'تمام، بخلي الورد أبيض');

        // الموديل يعرف المواصفات الثابتة، ورسالة الزبون توصله مثل ما هي
        Http::assertSent(function ($request) {
            $system = $request['messages'][0]['content'] ?? '';

            return str_contains($request->url(), 'chat/completions')
                && str_contains($system, 'HEART-shaped')
                && str_contains($system, '8 inches')
                && str_contains($system, '3 sponge layers')
                && $request['messages'][1] === ['role' => 'user', 'content' => 'خلي الورد أبيض'];
        });
    }

    public function test_a_long_chat_keeps_working_with_the_latest_messages(): void
    {
        Http::fake(['api.openai.com/v1/chat/completions' => $this->chatReply([
            'reply' => 'تمام، بخليها وردي',
            'action' => 'edit',
            'instruction' => 'Make the cake pink.',
        ])]);

        $messages = [];
        for ($i = 1; $i <= 30; $i++) {
            $messages[] = ['role' => $i % 2 ? 'user' : 'assistant', 'content' => "رسالة {$i}"];
        }
        $messages[] = ['role' => 'user', 'content' => 'خليها وردي'];

        $this->postJson('/special-order/ai/chat', [
            'shape' => 'round', 'size' => '6in', 'layers' => 2, 'style' => 'plain',
            'messages' => $messages,
        ])->assertOk()->assertJsonPath('action', 'edit');

        // آخر 20 رسالة بس توصل للموديل، وآخرها رسالة الزبون الأخيرة
        Http::assertSent(function ($request) {
            $sent = (array) $request['messages'];

            return str_contains($request->url(), 'chat/completions')
                && $sent[array_key_last($sent)] === ['role' => 'user', 'content' => 'خليها وردي']
                && ! in_array(['role' => 'user', 'content' => 'رسالة 1'], $sent, true)
                && in_array(['role' => 'user', 'content' => 'رسالة 29'], $sent, true);
        });
    }

    public function test_first_step_understands_whether_the_customer_wants_an_image(): void
    {
        Http::fake(['api.openai.com/v1/chat/completions' => $this->chatReply([
            'reply' => 'تمام، أجهزها لك الحين',
            'action' => 'generate',
            'note' => 'بدي زي الصورة بس لونها أحمر',
        ])]);

        $this->postJson('/special-order/ai/chat', [
            'shape' => 'round', 'size' => '6in', 'layers' => 2, 'style' => 'plain', 'stage' => 'first',
            'messages' => [
                ['role' => 'user', 'content' => 'بدي زي الصورة بس لونها أحمر [أرفقت 1 صور للتوضيح]'],
                ['role' => 'assistant', 'content' => 'كلامك واضح 👌 تبين أولّد لك صورة للكيكة بالذكاء الاصطناعي؟'],
                ['role' => 'user', 'content' => 'ياريت'],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('action', 'generate')
            ->assertJsonPath('note', 'بدي زي الصورة بس لونها أحمر');

        // تعليمات خاصة بفهم الرد، مو تعليمات التعديل
        Http::assertSent(fn ($request) => str_contains($request['messages'][0]['content'] ?? '', '"generate"|"skip"|"ask"'));
    }

    public function test_first_step_understands_no_writing_in_any_wording(): void
    {
        Http::fake(['api.openai.com/v1/chat/completions' => $this->chatReply([
            'reply' => 'تمام، بدون كتابة 👍 تبين أولّد لك صورة الكيكة الحين؟',
            'action' => 'ask',
            'note' => '',
            'writing_status' => 'none',
            'writing' => 'مش حابة تكون كتابة',
        ])]);

        $this->postJson('/special-order/ai/chat', [
            'shape' => 'round', 'size' => '6in', 'layers' => 2, 'style' => 'plain', 'stage' => 'first',
            'writing_state' => 'unknown',
            'messages' => [
                ['role' => 'user', 'content' => 'زي الصورة [أرفقت 1 صور للتوضيح]'],
                ['role' => 'assistant', 'content' => 'وش حابة تكون الكتابة على الكيكة؟'],
                ['role' => 'user', 'content' => 'مش حابة تكون كتابة'],
            ],
        ])
            ->assertOk()
            ->assertJsonPath('action', 'ask')
            ->assertJsonPath('writing_status', 'none')
            // ما نكتب جملة الرفض على الكيكة
            ->assertJsonPath('writing', '');

        Http::assertSent(fn ($request) => str_contains($request['messages'][0]['content'] ?? '', 'WRITING ON THE CAKE so far: not known yet'));
        // أسلوب سعودي دايمًا (مو شامي ولا فصحى)
        Http::assertSent(fn ($request) => str_contains($request['messages'][0]['content'] ?? '', 'ALWAYS use friendly Saudi'));
    }

    public function test_first_step_knows_the_writing_already_chosen(): void
    {
        Http::fake(['api.openai.com/v1/chat/completions' => $this->chatReply([
            'reply' => 'تمام، أجهزها لك الحين',
            'action' => 'generate',
            'note' => '',
            'writing_status' => 'text',
            'writing' => '"Happy Day"',
        ])]);

        $this->postJson('/special-order/ai/chat', [
            'shape' => 'round', 'size' => '6in', 'layers' => 2, 'style' => 'plain', 'stage' => 'first',
            'writing_state' => 'text', 'writing' => 'Happy Day',
            'messages' => [['role' => 'user', 'content' => 'ايوه']],
        ])
            ->assertOk()
            ->assertJsonPath('writing_status', 'text')
            ->assertJsonPath('writing', 'Happy Day');

        Http::assertSent(fn ($request) => str_contains($request['messages'][0]['content'] ?? '', 'WRITING ON THE CAKE so far: exactly "Happy Day"'));
    }

    public function test_first_step_puts_the_writing_in_the_note_for_the_jomacake_page(): void
    {
        Http::fake(['api.openai.com/v1/chat/completions' => $this->chatReply([
            'reply' => 'تمام، أجهزها لك الحين',
            'action' => 'generate',
            'note' => 'زي الصورة بس وردي',
            'writing_status' => 'none',
            'writing' => '',
        ])]);

        // بدون writing_state: مثل صفحة jomacake.com
        $this->postJson('/special-order/ai/chat', [
            'shape' => 'round', 'size' => '6in', 'layers' => 2, 'style' => 'plain', 'stage' => 'first',
            'messages' => [['role' => 'user', 'content' => 'ايوه']],
        ])
            ->assertOk()
            ->assertJsonPath('note', 'زي الصورة بس وردي • بدون كتابة على الكيكة');
    }

    public function test_generate_keeps_the_chosen_tiers_not_the_photo_tiers(): void
    {
        config(['cake_ar.prompt_style' => 'simple']);
        Storage::fake('public');
        $this->withoutMiddleware(ThrottleRequests::class);
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);

        $this->post('/special-order/ai', ['shape' => 'round', 'size' => '6in', 'layers' => 2, 'style' => 'plain',
            'references' => [UploadedFile::fake()->image('two-tier.jpg')], 'job' => 'job-'.Str::random(10),
        ], ['Accept' => 'application/json'])->assertOk();

        Http::assertSent(function ($request) {
            $prompt = collect($request->data())->firstWhere('name', 'prompt')['contents'] ?? '';

            return str_starts_with($prompt, 'MOST IMPORTANT: exactly ONE tier')
                && str_contains($prompt, 'never from the photo')
                && str_ends_with($prompt, 'with exactly ONE tier.');
        });
    }

    public function test_generate_keeps_two_chosen_tiers_with_a_one_tier_photo(): void
    {
        config(['cake_ar.prompt_style' => 'simple']);
        Storage::fake('public');
        $this->withoutMiddleware(ThrottleRequests::class);
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);

        // مثل jomacake.com: الشكل round والمقاس دورين
        $this->post('/special-order/ai', ['shape' => 'round', 'size' => 'tier2_8-6', 'layers' => 2, 'style' => 'plain',
            'references' => [UploadedFile::fake()->image('one-tier.jpg')], 'job' => 'job-'.Str::random(10),
        ], ['Accept' => 'application/json'])->assertOk();

        Http::assertSent(function ($request) {
            $prompt = collect($request->data())->firstWhere('name', 'prompt')['contents'] ?? '';

            return str_starts_with($prompt, 'MOST IMPORTANT: exactly TWO tiers stacked')
                && str_ends_with($prompt, 'with exactly TWO tiers.')
                && str_word_count($prompt) < 200;
        });
    }

    public function test_generate_uses_the_grey_shape_card_when_no_mockup_is_sent(): void
    {
        config(['cake_ar.prompt_style' => 'simple']);
        Storage::fake('public');
        $this->withoutMiddleware(ThrottleRequests::class);
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);

        // مثل jomacake.com: بدون shape_image
        $this->post('/special-order/ai', ['shape' => 'round', 'size' => '6in', 'layers' => 2, 'style' => 'plain',
            'references' => [UploadedFile::fake()->image('two-tier.jpg')], 'job' => 'job-'.Str::random(10),
        ], ['Accept' => 'application/json'])->assertOk();

        Http::assertSent(function ($request) {
            $parts = collect($request->data());
            $images = $parts->where('name', 'image[]')->values();

            return $images->count() === 2
                && $images[0]['filename'] === 'shape.png'
                && str_contains($parts->firstWhere('name', 'prompt')['contents'] ?? '', 'Use Image 1 as the base');
        });
    }

    public function test_a_blank_mockup_is_replaced_by_the_grey_shape_card(): void
    {
        config(['cake_ar.prompt_style' => 'simple']);
        Storage::fake('public');
        $this->withoutMiddleware(ThrottleRequests::class);
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);
        $blank = imagecreatetruecolor(60, 60);
        imagefill($blank, 0, 0, imagecolorallocate($blank, 255, 255, 255));
        ob_start();
        imagepng($blank);
        $png = ob_get_clean();

        $this->post('/special-order/ai', ['shape' => 'round', 'size' => '6in', 'layers' => 2, 'style' => 'plain',
            'references' => [UploadedFile::fake()->image('two-tier.jpg')], 'job' => 'job-'.Str::random(10),
            'shape_image' => UploadedFile::fake()->createWithContent('shape.png', $png),
        ], ['Accept' => 'application/json'])->assertOk();

        Http::assertSent(function ($request) {
            $images = collect($request->data())->where('name', 'image[]')->values();

            // المجسم الفاضي ما ينرسل، وبداله كرت الشكل
            return $images->count() === 2 && $images[0]['filename'] === 'shape.png' && $images[0]['contents'] !== '' && strlen($images[0]['contents']) > 1000;
        });
    }

    public function test_chat_has_a_message_limit(): void
    {
        config(['special_order.chat_limit' => 1]);
        $this->withoutMiddleware(ThrottleRequests::class);
        Http::fake(['api.openai.com/*' => $this->chatReply(['reply' => 'أهلًا', 'action' => 'chat'])]);
        $payload = ['shape' => 'round', 'size' => '6in', 'layers' => 2, 'style' => 'plain', 'messages' => [['role' => 'user', 'content' => 'هلا']]];

        $this->postJson('/special-order/ai/chat', $payload)->assertOk()->assertJsonPath('action', 'chat');
        $this->postJson('/special-order/ai/chat', $payload)->assertStatus(429);
    }

    public function test_edit_changes_the_last_image_with_the_fixed_specs(): void
    {
        Storage::fake('public');
        $this->withoutMiddleware(ThrottleRequests::class);
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);
        $specs = ['shape' => 'heart', 'size' => '6in', 'layers' => 2, 'style' => 'plain'];

        $first = $this->post('/special-order/ai', $specs + [
            'references' => [UploadedFile::fake()->image('cake.jpg')], 'job' => 'job-'.Str::random(10),
        ], ['Accept' => 'application/json'])->assertOk();
        $name = basename($first->json('image'));

        $this->post('/special-order/ai/edit', $specs + [
            'image' => $name, 'instruction' => 'Write "Happy Birthday" in gold.', 'job' => 'job-'.Str::random(10),
            // صورة أرفقها الزبون في المحادثة للتوضيح
            'references' => [UploadedFile::fake()->image('gold.jpg')],
        ], ['Accept' => 'application/json'])->assertOk()->assertJsonPath('remaining', 3);

        $this->assertCount(2, Storage::disk('public')->files('ai-cakes'));
        Http::assertSent(function ($request) {
            $parts = collect($request->data());
            $prompt = $parts->firstWhere('name', 'prompt')['contents'] ?? '';

            return str_contains($prompt, 'Apply ONLY these new changes: Write "Happy Birthday" in gold.')
                && str_contains($prompt, 'HARD RULE')
                && str_contains($prompt, 'HEART-shaped')
                && str_contains($prompt, 'reference photos the customer attached')
                && $parts->where('name', 'image[]')->count() === 2;
        });

        // صورة مو من نفس الزائر ما تنعدّل
        $this->postJson('/special-order/ai/edit', $specs + [
            'image' => '20260101-000000-abcdef-special.png', 'instruction' => 'x', 'job' => 'job-'.Str::random(10),
        ])->assertStatus(422);
    }

    public function test_fillings_with_the_same_name_show_once(): void
    {
        $item = fn ($id, $ar) => ['id' => $id, 'title_ar' => $ar, 'title_en' => $ar, 'sliced_image_url' => null];
        Http::fake([
            self::API.'/special-request/sizes' => Http::response(['data' => [['id' => 2, 'name' => '4 Inch', 'people_number' => '1-2 people']]]),
            self::API.'/cakes-pricing' => Http::response([
                ['type' => 'stuffing', 'stuffing_id' => '321', 'size_id' => '2', 'price' => '15.00'],
                ['type' => 'stuffing', 'stuffing_id' => '322', 'size_id' => '2', 'price' => '0.00'],
            ]),
            self::API.'/cake-items/flavor*' => Http::response([]),
            self::API.'/cake-items/stuffing*' => Http::response([$item(322, 'ويب كريم مع فراوله'), $item(321, 'ويب كريم مع فراوله')]),
        ]);

        $options = app(SpecialOrderOptions::class)->all();

        $this->assertCount(1, $options['fillings']);
        // يبقى اللي له سعر
        $this->assertSame(321, $options['fillings'][0]['id']);
    }

    public function test_square_is_2_layers_and_rectangle_2_to_3_layers_with_real_sizes(): void
    {
        Storage::fake('public');
        $this->withoutMiddleware(ThrottleRequests::class);
        config(['special_order.ai_limit' => 0]);
        Http::fake(['api.openai.com/*' => Http::response(['data' => [['b64_json' => base64_encode('png')]]])]);
        $send = fn ($shape, $size, $layers) => $this->post('/special-order/ai', [
            'shape' => $shape, 'size' => $size, 'layers' => $layers, 'style' => 'plain', 'job' => 'job-'.Str::random(10),
            'references' => [UploadedFile::fake()->image('cake.jpg')],
        ], ['Accept' => 'application/json']);

        $send('square', '4in', 2)->assertStatus(422)->assertJsonValidationErrors('size');
        $send('square', '8in', 3)->assertStatus(422)->assertJsonValidationErrors('layers');
        $send('square', '8in', 2)->assertOk();
        $send('rectangle', '10in', 3)->assertOk();

        $prompts = collect(Http::recorded())->map(fn ($r) => collect($r[0]->data())->firstWhere('name', 'prompt')['contents'] ?? '');
        $this->assertTrue($prompts->contains(fn ($p) => str_contains($p, 'SQUARE') && str_contains($p, '16 cm wide, 16 cm deep and 8 cm tall')));
        $this->assertTrue($prompts->contains(fn ($p) => str_contains($p, 'a RECTANGLE') && str_contains($p, '22 cm wide, 18 cm deep and 12 cm tall')));

        $this->get('/special-order')->assertSee("{ key: 'square', name: ", false)->assertSee("{ key: 'rectangle', name: ", false);
    }
}
