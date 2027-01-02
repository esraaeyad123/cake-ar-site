<?php

namespace App\Http\Controllers;

use App\Services\ImageSearch;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/**
 * البحث بالصورة: العميل يرفع صورة كيكة، ونرجّع له نفس المنتج (لو موجود) والأشبه.
 * يشتغل من صفحتنا ومن مربع البحث في jomacake.com (CORS لموقع جوماكيك بس).
 */
class ImageSearchController extends Controller
{
    private const ORIGINS = ['https://jomacake.com', 'https://www.jomacake.com'];

    public function show(): View
    {
        return view('image-search');
    }

    public function search(Request $request, ImageSearch $search): JsonResponse
    {
        $lang = $request->input('lang') === 'en' ? 'en' : (app()->getLocale() === 'en' ? 'en' : 'ar');
        $ar = $lang === 'ar';

        $request->validate(['photo' => ['required', 'file', 'image', 'max:10240']], [
            'photo.required' => $ar ? 'اختر صورة أول.' : 'Choose a photo first.',
            'photo.image' => $ar ? 'الملف لازم يكون صورة (JPG أو PNG).' : 'The file must be an image (JPG or PNG).',
            'photo.max' => $ar ? 'الصورة كبيرة، الحد 10 ميجا.' : 'The photo is too large (max 10 MB).',
        ]);

        try {
            $result = $search->search((string) file_get_contents($request->file('photo')->getRealPath()));
        } catch (\Throwable $e) {
            report($e);

            return $this->cors($request, response()->json(['message' => $ar ? 'ما قدرنا نقرأ الصورة، جرّب صورة ثانية.' : "We couldn't read the photo, try another one."], 422));
        }

        $item = fn (array $p) => [
            'id' => $p['id'],
            'name' => ($lang === 'en' && filled($p['name_en'] ?? null)) ? $p['name_en'] : ($p['name'] ?: ($ar ? 'الرقم التسلسلي '.$p['id'] : 'Serial number '.$p['id'])),
            'image' => $p['image'],
            'price' => $p['price'],
            'url' => "https://jomacake.com/{$lang}/shop/{$p['id']}",
        ];

        return $this->cors($request, response()->json([
            'same' => array_map($item, $result['same']),
            'similar' => array_map($item, $result['similar']),
        ]));
    }

    public function preflight(Request $request): Response
    {
        return $this->cors($request, response('', 204))
            ->header('Access-Control-Allow-Methods', 'POST, OPTIONS')
            ->header('Access-Control-Allow-Headers', 'Accept, Content-Type')
            ->header('Access-Control-Max-Age', '3600');
    }

    private function cors(Request $request, $response)
    {
        $origin = (string) $request->headers->get('Origin');
        if (in_array($origin, self::ORIGINS, true)) {
            $response->headers->set('Access-Control-Allow-Origin', $origin);
            $response->headers->set('Vary', 'Origin');
        }

        return $response;
    }
}
