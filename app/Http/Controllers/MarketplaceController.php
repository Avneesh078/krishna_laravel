<?php

namespace App\Http\Controllers;

use App\Services\Catalog;
use App\Services\Marketplace;
use Illuminate\Http\Response;
use Illuminate\Support\Collection;
use Illuminate\View\View;

/** The "LookOn" marketplace pages. */
class MarketplaceController extends Controller
{
    /** P1: marketplace home. */
    public function home(Catalog $catalog, Marketplace $market): View
    {
        $specialities = $catalog->specialities();

        // Eight cards: three CCTV, three mobile, two computer.
        $deals = collect(['cctv' => 3, 'mobile' => 3, 'computer' => 2])
            ->flatMap(fn ($count, $key) => $specialities->firstWhere('key', $key)?->products->where('in_stock', true)->take($count) ?? []);

        $brands = $this->byBrand($catalog)
            ->take(6)
            ->map(fn ($products) => $market->type($products->first())['label']);

        return view('market.home', [
            'market' => $market,
            'specialities' => $specialities,
            'deals' => $deals,
            'brands' => $brands,
            'stats' => $market->sample() ? config('marketplace.sample_stats') : [
                'brands' => $catalog->products()->pluck('brand')->filter()->unique()->count(),
                'stores' => $catalog->products()->map->sellerName()->unique()->count(),
                'products' => $catalog->products()->count(),
            ],
        ]);
    }

    /** P10: every store that sells here. */
    public function stores(Marketplace $market): View
    {
        return view('market.stores', ['stores' => $market->stores(), 'sample' => $market->sample()]);
    }

    /** P9: every brand that has products in the store. */
    public function brands(Catalog $catalog, Marketplace $market): View
    {
        $sample = $market->sample();

        $brands = $this->byBrand($catalog)
            ->map(fn ($products, $name) => (object) [
                'name' => $name,
                'types' => $products->map(fn ($product) => $market->type($product))->unique('key')->values(),
                'products' => $products->count(),
                'sellers' => $products->map->sellerName()->unique()->count(),
                // Nothing records these yet, so they exist in sample mode only.
                'official' => $sample && crc32($name) % 2 === 0,
                'rating' => $sample ? number_format(4.3 + (crc32($name) % 5) / 10, 1) : null,
            ])
            ->values();

        return view('market.brands', ['brands' => $brands, 'sample' => $sample]);
    }

    /** P12: one brand as a customer sees it. */
    public function brand(Catalog $catalog, Marketplace $market, string $slug): View|Response
    {
        $products = $this->byBrand($catalog)->first(fn ($products, $name) => make_slug($name) === $slug);
        if (! $products) {
            return response()->view('store.unavailable', [], 404);
        }

        $name = $products->first()->brand;
        $sample = $market->sample();
        $types = $products->map(fn ($product) => $market->type($product))->unique('key')->values();

        return view('market.brand', [
            'market' => $market,
            'name' => $name,
            'sample' => $sample,
            'types' => $types,
            'total' => $products->count(),
            'popular' => $products->sortByDesc(fn ($product) => [$product->featured, $product->in_stock, $product->discount()])->take(4)->values(),
            'details' => $market->brandDetails($name, $types),
            'sellers' => $market->brandSellers($name, $products, $types),
        ]);
    }

    /** P2: one product and everyone selling it. */
    public function sellers(Catalog $catalog, Marketplace $market, string $slug): View|Response
    {
        $product = $catalog->product($slug);
        if (! $product) {
            return response()->view('store.unavailable', [], 404);
        }

        return view('market.sellers', [
            'market' => $market,
            'product' => $product,
            'speciality' => $catalog->specialityOf($product),
            'offers' => $market->offers($product),
            'rating' => $market->rating($product),
            'brandCount' => $product->brand ? $catalog->products()->where('brand', $product->brand)->count() : 0,
        ]);
    }

    /** Products of each named brand, the biggest brand first. */
    private function byBrand(Catalog $catalog): Collection
    {
        return $catalog->products()
            ->filter(fn ($product) => $product->brand && ! in_array($product->brand, ['Generic', 'Other brands'], true))
            ->groupBy('brand')
            ->sortByDesc(fn ($products) => $products->count());
    }

    /** P3: a dealer's store as a customer sees it. */
    public function dealerStore(Marketplace $market, string $slug): View|Response
    {
        $products = $market->productsOf($slug);
        if ($products->isEmpty()) {
            return response()->view('store.unavailable', [], 404);
        }

        return view('market.store', [
            'market' => $market,
            'products' => $products,
            'seller' => $products->first()->sellerName(),
        ]);
    }
}
