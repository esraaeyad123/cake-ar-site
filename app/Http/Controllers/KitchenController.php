<?php

namespace App\Http\Controllers;

use App\Services\KitchenSummary;
use Carbon\CarbonImmutable;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use RuntimeException;

/**
 * موجز طلبات المطبخ: جدول ليوم واحد (المقاسات أعمدة والحشوات صفوف) مع طباعة / PDF.
 * فيه أرقام الطلبات بس، بدون أي بيانات زبائن.
 */
class KitchenController extends Controller
{
    public function show(Request $request, KitchenSummary $kitchen)
    {
        // مفتاح الصفحة (لو انحط في .env): مرة وحدة في الرابط، وبعدها يتذكره المتصفح
        $key = config('cake_ar.kitchen.page_key');
        if (filled($key)) {
            if (hash_equals((string) $key, (string) $request->query('key', ''))) {
                $request->session()->put('kitchen_ok', true);
            }
            abort_unless($request->session()->get('kitchen_ok'), 403);
        }

        $zone = config('cake_ar.kitchen.timezone');
        $today = CarbonImmutable::now($zone)->startOfDay();
        $date = $today;
        if (is_string($request->query('date')) && preg_match('/^\d{4}-\d{2}-\d{2}$/', $request->query('date'))) {
            try {
                $date = CarbonImmutable::createFromFormat('!Y-m-d', $request->query('date'), $zone);
            } catch (\Throwable) {
                $date = $today;
            }
        }

        $summary = null;
        $error = null;
        try {
            $summary = $kitchen->forDate($date->toDateString());
        } catch (\Throwable $e) {
            $error = $e instanceof RuntimeException && in_array($e->getMessage(), ['no_credentials', 'unauthorized'], true) ? $e->getMessage() : 'unavailable';
            Log::warning('Kitchen summary failed', ['date' => $date->toDateString(), 'error' => $e->getMessage()]);
        }

        return view('kitchen', [
            'date' => $date,
            'today' => $today,
            'summary' => $summary,
            'error' => $error,
        ]);
    }
}
