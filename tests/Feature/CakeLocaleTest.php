<?php

namespace Tests\Feature;

use Illuminate\Support\Facades\Route;
use Tests\TestCase;

class CakeLocaleTest extends TestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        Route::middleware('web')->get('/_locale-probe', fn () => app()->getLocale());
        Route::middleware('web')->post('/_locale-probe', fn () => app()->getLocale());
    }

    public function test_lang_query_wins(): void
    {
        $this->get('/_locale-probe?lang=en')->assertSeeText('en');
        $this->get('/_locale-probe?lang=ar')->assertSeeText('ar');
    }

    public function test_opening_from_outside_without_lang_is_arabic_even_after_english(): void
    {
        $this->get('/_locale-probe?lang=en')->assertSeeText('en');

        // رجع من jomacake.com العربي أو فتح الرابط مباشرة
        $this->get('/_locale-probe', ['Referer' => 'https://jomacake.com/ar/shop/312'])->assertSeeText('ar');
        $this->get('/_locale-probe?lang=en');
        $this->get('/_locale-probe')->assertSeeText('ar');
    }

    public function test_english_is_kept_inside_our_site_and_for_page_requests(): void
    {
        $this->get('/_locale-probe?lang=en');

        $this->get('/_locale-probe', ['Referer' => 'http://localhost/special-order?lang=en'])->assertSeeText('en');
        $this->post('/_locale-probe')->assertSeeText('en');
        $this->getJson('/_locale-probe')->assertSeeText('en');
    }
}
