<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * لغة صفحات الكيك (عربي / إنجليزي):
 * - ?lang=en أو ?lang=ar: هي اللي تمشي، وتنحفظ للتنقل داخل موقعنا.
 * - صفحة تنفتح من برا (من jomacake.com أو رابط مباشر) بدون lang: عربي دايم،
 *   عشان اللي ضغط EN مرة ما تفضل الصفحات تطلع له إنجليزي وهو جاي من الموقع العربي.
 * - طلبات الصفحة نفسها (المحادثة والتوليد) والتنقل بين صفحاتنا: تكمل على اللغة المحفوظة.
 */
class SetCakeLocale
{
    public const LOCALES = ['ar', 'en'];

    public function handle(Request $request, Closure $next): Response
    {
        $lang = $request->query('lang');
        $hasSession = $request->hasSession();

        if (in_array($lang, self::LOCALES, true)) {
            $locale = $lang;
        } elseif ($this->isFreshVisit($request)) {
            $locale = 'ar';
        } else {
            $locale = $hasSession ? $request->session()->get('cake_locale', 'ar') : 'ar';
        }

        $locale = in_array($locale, self::LOCALES, true) ? $locale : 'ar';
        if ($hasSession) {
            $request->session()->put('cake_locale', $locale);
        }
        app()->setLocale($locale);

        return $next($request);
    }

    /** صفحة تنفتح من برا موقعنا: GET عادي (مو طلب من داخل الصفحة) وما جا من صفحة من صفحاتنا. */
    private function isFreshVisit(Request $request): bool
    {
        if (! $request->isMethod('GET') || $request->expectsJson() || $request->ajax()) {
            return false;
        }

        $referer = (string) $request->headers->get('referer', '');
        $from = $referer === '' ? null : parse_url($referer, PHP_URL_HOST);

        return $from === null || strcasecmp((string) $from, $request->getHost()) !== 0;
    }
}
