<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class KitchenTest extends TestCase
{
    private const API = 'https://jomacake.com/api/customer/v1';

    private const ADMIN = 'https://jomacake.com/api/admin/v1';

    protected function setUp(): void
    {
        parent::setUp();
        config(['cake_ar.kitchen.token' => 'test-token', 'cake_ar.kitchen.email' => null, 'cake_ar.kitchen.password' => null, 'cake_ar.kitchen.page_key' => null]);
    }

    /**
     * نفس شكل رد cheif-order-summary الحقيقي (8 ديسمبر): أسطر "الكيكة كاملة" بدون نكهة ولا حشوة
     * تتكرر مع أسطر أدوارها، والطلب 3133 بثلاث أدوار (8 و 6 و 4)
     */
    private function fake(?array $summary = null, int $status = 200): void
    {
        $item = fn ($id, $ar, $en) => ['id' => $id, 'title_ar' => $ar, 'title_en' => $en];
        $summary ??= [
            ['size_id' => '9', 'flavor_id' => null, 'stuffing_id' => null, 'layer_id' => null, 'gender' => 'nothing', 'quantity' => 4, 'order_ids' => [3125, 3132, 3133, 3150]],
            ['size_id' => '4', 'flavor_id' => null, 'stuffing_id' => null, 'layer_id' => null, 'gender' => 'nothing', 'quantity' => 1, 'order_ids' => [3149]],
            ['size_id' => '9', 'flavor_id' => '311', 'stuffing_id' => '312', 'layer_id' => '2', 'gender' => 'nothing', 'quantity' => 1, 'order_ids' => [3125]],
            ['size_id' => '4', 'flavor_id' => '311', 'stuffing_id' => '312', 'layer_id' => '2', 'gender' => 'nothing', 'quantity' => 1, 'order_ids' => [3125]],
            ['size_id' => '9', 'flavor_id' => '311', 'stuffing_id' => '44', 'layer_id' => '2', 'gender' => 'nothing', 'quantity' => 1, 'order_ids' => [3132]],
            ['size_id' => '9', 'flavor_id' => '311', 'stuffing_id' => '322', 'layer_id' => '3', 'gender' => 'nothing', 'quantity' => 1, 'order_ids' => [3133]],
            ['size_id' => '4', 'flavor_id' => '311', 'stuffing_id' => '322', 'layer_id' => '3', 'gender' => 'nothing', 'quantity' => 2, 'order_ids' => [3133, 3149]],
            ['size_id' => '2', 'flavor_id' => '311', 'stuffing_id' => '322', 'layer_id' => '3', 'gender' => 'nothing', 'quantity' => 1, 'order_ids' => [3133]],
            ['size_id' => '9', 'flavor_id' => '314', 'stuffing_id' => '44', 'layer_id' => '2', 'gender' => 'nothing', 'quantity' => 1, 'order_ids' => [3150]],
            ['size_id' => 2, 'flavor_id' => '311', 'stuffing_id' => '322', 'layer_id' => 2, 'gender' => 'nothing', 'quantity' => '3', 'order_ids' => [3131]],
        ];

        Http::fake([
            self::ADMIN.'/cheif-order-summary/*' => Http::response($summary, $status),
            self::API.'/special-request/sizes' => Http::response(['data' => [
                ['id' => 2, 'name' => '4 Inch'], ['id' => 4, 'name' => '6 Inch'], ['id' => 9, 'name' => '8 Inch'], ['id' => 10, 'name' => '10 Inch'],
            ]]),
            self::API.'/cake-items/flavor*' => Http::response([$item(311, 'فانيلا', 'Vanilla'), $item(314, 'شوكولاته', 'Chocolate')]),
            self::API.'/cake-items/stuffing*' => Http::response([
                $item(312, 'ويب كريم مع نوتيلا', 'Nutella'), $item(322, 'ويب كريم مع فراوله', 'Strawberry'), $item(44, 'كراميل', 'Caramel'), $item(500, 'ويب كريم ساده (ازرق)', 'Plain cream (blue)'),
            ]),
        ]);
    }

    public function test_table_puts_each_tier_in_its_size_column_and_skips_whole_cake_rows(): void
    {
        $this->fake();

        $response = $this->get('/kitchen?date=2026-12-11');

        $response->assertOk()
            ->assertSee('موجز طلبات المطبخ')
            ->assertSee('ويب كريم مع فراوله')
            ->assertSee('كراميل')
            ->assertSee('8 إنش')
            ->assertSee('10 إنش');

        $summary = $response->viewData('summary');
        // 3125 (دورين) + 3132 + 3133 (3 أدوار) + 3150 + 3149 + 3131 (×3) = 2+1+3+1+1+3
        $this->assertSame(11, $summary['total']);
        $this->assertSame(6, $summary['orders']);
        $this->assertSame(2, $summary['tiered']);
        $this->assertSame(['4' => 4, '6' => 3, '8' => 4, '10' => 0], $summary['size_totals']);

        $strawberry = collect($summary['rows'])->firstWhere('filling', 'ويب كريم مع فراوله');
        // 3133 دور 3 من 3 في عمود 4 إنش، و3131 طبقتين ×3
        $four = $strawberry['cells']['4']['vanilla'];
        $this->assertSame(2, $four[0]['layers']);
        $this->assertSame(3, $four[0]['extra']);
        // 3125 و 3133 بأدوار: كل وحدة لها لون، ونفس اللون في كل أعمدتها
        $this->assertSame([['id' => 3133, 'tier' => '3/3', 'color' => '#2F7D6D']], $four[1]['orders']);
        $this->assertSame([['id' => 3149, 'tier' => null, 'color' => null]], array_slice($strawberry['cells']['6']['vanilla'][0]['orders'], 1));
        $this->assertSame('#2F7D6D', $strawberry['cells']['8']['vanilla'][0]['orders'][0]['color']);
        $this->assertSame('1/3', $strawberry['cells']['8']['vanilla'][0]['orders'][0]['tier']);

        $caramel = collect($summary['rows'])->firstWhere('filling', 'كراميل');
        $this->assertArrayHasKey('chocolate', $caramel['cells']['8']);
        $this->assertSame(3150, $caramel['cells']['8']['chocolate'][0]['orders'][0]['id']);
    }

    public function test_whole_cake_row_without_details_still_counts(): void
    {
        $this->fake([
            ['size_id' => '10', 'flavor_id' => null, 'stuffing_id' => null, 'layer_id' => null, 'quantity' => 1, 'order_ids' => [3124]],
        ]);

        $summary = $this->get('/kitchen?date=2026-12-11')->assertOk()->assertSee('3124')->assertSee('بدون حشوة')->viewData('summary');

        $this->assertSame(1, $summary['total']);
        $this->assertSame(['other'], array_slice($summary['flavors'], 2));
    }

    public function test_uses_the_admin_token_and_the_date_in_the_url(): void
    {
        $this->fake();

        $this->get('/kitchen?date=2026-12-11')->assertOk();

        Http::assertSent(fn ($request) => $request->url() === self::ADMIN.'/cheif-order-summary/2026-12-11'
            && $request->hasHeader('Authorization', 'Bearer test-token'));
    }

    public function test_logs_in_with_email_and_password_when_no_token(): void
    {
        config(['cake_ar.kitchen.token' => null, 'cake_ar.kitchen.email' => 'kitchen@example.com', 'cake_ar.kitchen.password' => 'secret']);
        $this->fake();
        Http::fake([self::ADMIN.'/login' => Http::response(['token' => 'fresh-token'])]);

        $this->get('/kitchen?date=2026-12-11')->assertOk()->assertSee('3133');

        Http::assertSent(fn ($request) => $request->url() === self::ADMIN.'/cheif-order-summary/2026-12-11'
            && $request->hasHeader('Authorization', 'Bearer fresh-token'));
    }

    public function test_shows_a_clear_message_when_not_configured(): void
    {
        config(['cake_ar.kitchen.token' => null]);
        $this->fake();
        $this->get('/kitchen')->assertOk()->assertSee('توكن الأدمن');
    }

    public function test_shows_a_clear_message_when_the_token_expired(): void
    {
        $this->fake([], 401);

        $this->get('/kitchen?date=2026-12-12')->assertOk()->assertSee('التوكن انتهى');
    }

    public function test_empty_day_and_english_page(): void
    {
        $this->fake([]);

        $this->get('/kitchen?date=2026-12-12')->assertOk()->assertSee('ما فيه طلبات كيك لهذا اليوم');
        $this->get('/kitchen?date=2026-12-12&lang=en')->assertOk()->assertSee('Kitchen orders summary')->assertSee('No cake orders for this day.');
    }

    public function test_page_key_protects_the_page(): void
    {
        config(['cake_ar.kitchen.page_key' => 'k1tchen']);
        $this->fake();

        $this->get('/kitchen')->assertForbidden();
        $this->get('/kitchen?key=wrong')->assertForbidden();
        $this->get('/kitchen?key=k1tchen&date=2026-12-11')->assertOk()->assertSee('3133');
        // بعدها يتذكره بدون المفتاح
        $this->get('/kitchen?date=2026-12-11')->assertOk();
    }

    public function test_bad_date_falls_back_to_today(): void
    {
        $this->fake([]);

        $response = $this->get('/kitchen?date=hello')->assertOk();

        $this->assertSame(now('Asia/Riyadh')->toDateString(), $response->viewData('date')->toDateString());
    }

    public function test_cream_colour_from_the_filling_name(): void
    {
        $this->fake([
            ['size_id' => '9', 'flavor_id' => '311', 'stuffing_id' => '500', 'layer_id' => '2', 'quantity' => 1, 'order_ids' => [3158]],
        ]);

        $response = $this->get('/kitchen?date=2026-12-10')->assertOk()->assertSee('أزرق')->assertSee('fill="#3A7BD5"', false);

        $this->assertSame('#3A7BD5', $response->viewData('summary')['rows'][0]['cream']['hex']);
    }
}
