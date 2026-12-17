<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Services\Catalog;
use App\Services\Marketplace;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\View\View;

/** The store's pages. Most read the catalog in their view. */
class StoreController extends Controller
{
    public function shop(): View
    {
        return view('store.shop');
    }

    private const SORTS = ['featured', 'low', 'high', 'new'];

    private const PER_PAGE = 12;

    /** A query string value as text; arrays and missing values (?x[]=1) become "". */
    private static function text(Request $request, string $key): string
    {
        $value = $request->query($key);

        return is_string($value) ? $value : '';
    }

    /**
     * A speciality's own page (/category/security, /category/mobile, /category/computer): its
     * products, filtered by type, brand and price from the query string, sorted and split into pages.
     */
    public function speciality(Request $request, Catalog $catalog, Marketplace $market, string $slug): View|Response
    {
        $speciality = $catalog->speciality($slug);
        if (! $speciality) {
            return response()->view('store.unavailable', [], 404);
        }

        $list = fn (string $key) => array_values(array_filter((array) $request->query($key, []), 'is_string'));
        $price = fn (string $key) => ctype_digit(self::text($request, $key)) ? (int) self::text($request, $key) : null;
        $types = array_intersect($list('type'), $speciality->types->pluck('key')->all());
        $brands = array_intersect($list('brand'), $speciality->brands->all());
        $min = $price('min');
        $max = $price('max');
        $sort = self::text($request, 'sort');
        $sort = in_array($sort, self::SORTS, true) ? $sort : 'featured';

        $products = $speciality->products
            ->filter(fn ($product) => ! $types || in_array($speciality->typeOf[$product->slug], $types, true))
            ->filter(fn ($product) => ! $brands || in_array($product->brand, $brands, true))
            ->filter(fn ($product) => $min === null || $product->price >= $min)
            ->filter(fn ($product) => $max === null || $product->price <= $max);
        $products = match ($sort) {
            'low' => $products->sortBy('price'),
            'high' => $products->sortByDesc('price'),
            'new' => $products->sortByDesc('id'),
            default => $products, // already featured first, then biggest discount
        };

        $page = new \Illuminate\Pagination\LengthAwarePaginator(
            $products->forPage(\Illuminate\Pagination\Paginator::resolveCurrentPage(), self::PER_PAGE)->values(),
            $products->count(),
            self::PER_PAGE,
            null,
            ['path' => $request->url(), 'query' => $request->query()],
        );

        return view('market.category', [
            'market' => $market,
            'speciality' => $speciality,
            'page' => $page,
            'filters' => ['type' => $types, 'brand' => $brands, 'min' => $min, 'max' => $max],
            'sort' => $sort,
        ]);
    }

    public function product(Catalog $catalog, string $slug): View|Response
    {
        $product = $catalog->product($slug);
        if (! $product) {
            return response()->view('store.unavailable', [], 404);
        }

        $speciality = $catalog->specialityOf($product);
        $setup = $catalog->setupFor($product, $speciality);

        return view('store.product', [
            'product' => $product,
            'speciality' => $speciality,
            'setup' => $setup,
            'related' => $catalog->moreLike($product, $speciality, $setup),
        ]);
    }

    public function services(): View
    {
        return view('store.services');
    }

    public function contact(): View
    {
        return view('store.contact');
    }

    public function checkout(): View
    {
        return view('market.checkout');
    }

    public function kitBuilder(): View
    {
        return view('store.kit-builder');
    }

    /**
     * Order status for customers. Needs both the order number and the phone it was placed with,
     * so nobody can look up someone else's order by guessing numbers.
     */
    public function track(Request $request): View
    {
        $number = trim(self::text($request, 'order'));
        $phone = preg_replace('/^(91|0)(?=\d{10}$)/', '', preg_replace('/\D/', '', self::text($request, 'phone')));
        $order = null;
        $error = null;

        if ($number !== '' || $phone !== '') {
            $id = Order::idFromNumber($number);
            $order = $id && preg_match('/^[6-9]\d{9}$/', $phone)
                ? Order::with('items')->where('id', $id)->where('phone', $phone)->first()
                : null;
            $error = $order ? null : 'We could not find that order. Check the order number (like KE0012) and the mobile number you ordered with.';
        }

        return view('store.track', ['order' => $order, 'error' => $error, 'number' => $number, 'phone' => self::text($request, 'phone')]);
    }

    public function sitemap(Catalog $catalog): Response
    {
        $base = rtrim(config('app.url'), '/');
        $urls = collect(['', '/shop', '/kit-builder', '/services', '/contact', '/dealer-registration', '/brands', '/stores'])
            ->merge($catalog->specialities()->pluck('href'))
            ->merge($catalog->products()->pluck('brand')->filter()->diff(['Generic', 'Other brands'])->unique()->map(fn ($brand) => '/brands/'.make_slug($brand)))
            ->merge($catalog->products()->map(fn ($product) => "/products/{$product->slug}"))
            ->map(fn ($path) => '<url><loc>'.e($base.$path).'</loc></url>')
            ->implode('');

        return response('<?xml version="1.0" encoding="UTF-8"?><urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9">'.$urls.'</urlset>')
            ->header('Content-Type', 'application/xml');
    }

    public function robots(): Response
    {
        // On a temporary address the whole site stays out of search engines.
        if (config('site.hide_from_search')) {
            return response("User-Agent: *\nDisallow: /\n")->header('Content-Type', 'text/plain');
        }
        $base = rtrim(config('app.url'), '/');

        return response("User-Agent: *\nAllow: /\nDisallow: /checkout\nDisallow: /track\nDisallow: /admin\nDisallow: /login\nDisallow: /account\n\nSitemap: {$base}/sitemap.xml\n")
            ->header('Content-Type', 'text/plain');
    }
}
