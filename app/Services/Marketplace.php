<?php

namespace App\Services;

use App\Models\Product;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;

/**
 * Sellers, offers and ratings for the marketplace pages. Products and prices are real; anything
 * that has no data behind it yet is returned only when config('marketplace.sample') is on.
 */
class Marketplace
{
    public function __construct(private Catalog $catalog) {}

    public function sample(): bool
    {
        return (bool) config('marketplace.sample');
    }

    /** A seller's page address, e.g. "krishna-enterprises". */
    public function sellerSlug(string $seller): string
    {
        return make_slug($seller);
    }

    /** Everything one seller has in the store. */
    public function productsOf(string $slug): Collection
    {
        return $this->catalog->products()
            ->filter(fn (Product $product) => $this->sellerSlug($product->sellerName()) === $slug)
            ->values();
    }

    /**
     * Every seller with products in the store. In sample mode the made-up dealers of offers()
     * are listed too; they have no store page (slug null).
     */
    public function stores(): Collection
    {
        $sample = $this->sample();
        $city = config('site.city');
        $initials = fn (string $name) => Str::upper(collect(explode(' ', $name))->take(2)->map(fn ($word) => Str::substr($word, 0, 1))->implode(''));
        $types = fn (array $keys) => collect($keys)->map(fn ($key) => ['key' => $key, 'label' => ['cctv' => 'CCTV', 'mobile' => 'Mobile', 'computer' => 'Computer'][$key] ?? 'Other']);

        $stores = $this->catalog->products()
            ->groupBy(fn (Product $product) => $product->sellerName())
            ->map(function (Collection $products, string $name) use ($sample, $city, $initials) {
                $own = $name === config('site.name');

                return (object) [
                    'name' => $name,
                    'initials' => $initials($name),
                    'slug' => $this->sellerSlug($name),
                    'own' => $own,
                    'verified' => $own,
                    'place' => $own ? config('site.address.line1').', '.$city : $city,
                    'km' => $sample ? 2.1 : null,
                    'rating' => $sample ? '4.6' : null,
                    'products' => $products->count(),
                    'types' => $products->map(fn ($product) => $this->type($product))->unique('key')->values(),
                ];
            })
            ->sortByDesc('own')
            ->values();

        if (! $sample) {
            return $stores;
        }

        foreach ([
            ['Gupta Mobile Point', 'Sirmour Chowk, '.$city, 3.4, '4.4', 186, ['mobile']],
            ['Tech Zone', 'Rewa Road, Satna', 48, '4.1', 150, ['computer', 'mobile']],
        ] as [$name, $place, $km, $rating, $count, $keys]) {
            $stores->push((object) [
                'name' => $name, 'initials' => $initials($name), 'slug' => null, 'own' => false, 'verified' => true,
                'place' => $place, 'km' => $km, 'rating' => $rating, 'products' => $count, 'types' => $types($keys),
            ]);
        }

        return $stores;
    }

    /** The product's group: key for colours and filters, label for the chip. */
    public function type(Product $product): array
    {
        $key = $this->catalog->specialityOf($product)->key ?? 'other';

        return ['key' => $key, 'label' => ['cctv' => 'CCTV', 'mobile' => 'Mobile', 'computer' => 'Computer'][$key] ?? 'Other'];
    }

    /**
     * Who sells this product. The first row is the real seller; the rest are sample dealers,
     * which cannot be ordered from.
     */
    public function offers(Product $product): Collection
    {
        $sample = $this->sample();
        $seller = $product->sellerName();
        $own = $seller === config('site.name');

        $offers = collect([[
            'name' => $seller,
            'slug' => $this->sellerSlug($seller),
            'badge' => $own ? 'Verified dealer' : 'Dealer',
            'tone' => 'green',
            'place' => config('site.city').($sample ? ' · 2.1 km · ★ 4.6' : ''),
            'price' => $product->price,
            'delivery' => $sample ? 'Tomorrow · by seller' : 'Confirmed on WhatsApp',
            'days' => 1,
            'km' => 2.1,
            'real' => true,
        ]]);

        if (! $sample) {
            return $offers;
        }

        // Price steps in proportion to the product, so a ₹20 cable never goes below zero.
        $step = max(1, (int) round($product->price * 0.045));
        $dealers = [
            ['Gupta Mobile Point', 'Verified dealer', 'green', config('site.city').' · 3.4 km · ★ 4.4', 1, 'Tomorrow · by seller', 1, 3.4],
            ['Tech Zone', 'Verified dealer', 'green', 'Satna · 48 km · ★ 4.1', -0.65, 'In 3 days · by seller', 3, 48],
            [($product->brand ?: 'Brand').' Official Store', 'Brand direct', 'purple', 'Ships from Delhi · ★ 4.8', 1.65, 'In 4 days · by seller', 4, 600],
        ];
        foreach ($dealers as [$name, $badge, $tone, $place, $factor, $delivery, $days, $km]) {
            $offers->push([
                'name' => $name, 'slug' => null, 'badge' => $badge, 'tone' => $tone, 'place' => $place,
                'price' => max(1, $product->price + (int) round($step * $factor)),
                'delivery' => $delivery, 'days' => $days, 'km' => $km, 'real' => false,
            ]);
        }

        return $offers;
    }

    /**
     * What is known about a brand: its entry in config/brands.php, and in sample mode made-up
     * values for whatever that entry leaves out.
     */
    public function brandDetails(string $brand, Collection $types): array
    {
        $real = config('brands.'.make_slug($brand), []);

        if (! $this->sample()) {
            return $real;
        }

        $goods = $types->map(fn ($type) => ['cctv' => 'CCTV cameras, recorders and storage', 'mobile' => 'mobile accessories', 'computer' => 'computer accessories'][$type['key']] ?? 'accessories')->join(', ', ' and ');

        return $real + [
            'about' => "{$brand} makes {$goods} for homes, shops and offices. Its products come with a brand warranty and are sold by verified dealers.",
            'made_in' => 'India',
            'warranty' => '1 year',
            'since' => '2019',
            'office' => 'Noida, Uttar Pradesh',
            'care' => '1800 000 0000 (toll free)',
            'hours' => 'Mon–Sat, 9 AM – 7 PM',
            'website' => 'example.com',
            'rating' => '4.6',
            'ratings' => 2140,
            'joined' => 'Sep 2025',
            'reviews' => [
                ['name' => 'Anil V., Rewa', 'stars' => 5, 'text' => 'Good quality and works as described. Bought for my shop.'],
                ['name' => 'Kavita M., Rewa', 'stars' => 4, 'text' => 'Value for money. The dealer delivered the same day.'],
            ],
            'service' => ['Rewa' => 'Sharma CCTV Solutions, Civil Lines', 'Satna' => 'Tech Zone, Rewa Road'],
        ];
    }

    /**
     * Where to buy a brand: everyone who really sells its products. In sample mode an official
     * brand store and two made-up dealers are added; they have no store page (slug null).
     */
    public function brandSellers(string $brand, Collection $products, Collection $types): Collection
    {
        $initials = fn (string $name) => Str::upper(collect(explode(' ', $name))->take(2)->map(fn ($word) => Str::substr($word, 0, 1))->implode(''));
        $sample = $this->sample();
        $city = config('site.city');

        $sellers = $products->map->sellerName()->unique()->values()->map(function (string $name) use ($initials, $sample, $city) {
            $own = $name === config('site.name');

            return (object) [
                'name' => $name, 'initials' => $initials($name), 'slug' => $this->sellerSlug($name), 'badge' => 'Dealer', 'tone' => 'green',
                'place' => ($own ? config('site.address.line2').', ' : '').$city.($sample ? ' · 2.1 km · ★ 4.6' : ''),
            ];
        });

        if (! $sample) {
            return $sellers;
        }

        $made = fn (string $name, string $place, string $badge = 'Dealer', string $tone = 'green') => (object) [
            'name' => $name, 'initials' => $initials($name), 'slug' => null, 'badge' => $badge, 'tone' => $tone, 'place' => $place,
        ];
        [$first, $second] = $types->first()['key'] === 'cctv'
            ? [['Sharma CCTV Solutions', "Civil Lines, {$city} · 2.8 km · ★ 4.7"], ['Vision Security', 'Main Market, Sidhi · 72 km · ★ 4.5']]
            : [['Gupta Mobile Point', "Sirmour Chowk, {$city} · 3.4 km · ★ 4.4"], ['Tech Zone', 'Rewa Road, Satna · 48 km · ★ 4.1']];

        return $sellers
            ->prepend($made("{$brand} Official Store", 'Ships from Noida · 4 days · ★ 4.8', 'Brand store', 'purple'))
            ->push($made(...$first), $made(...$second));
    }

    /** A steady made-up rating for one product (sample mode only). */
    public function rating(Product $product): ?array
    {
        if (! $this->sample()) {
            return null;
        }
        $seed = crc32($product->slug);

        return ['stars' => number_format(4.3 + ($seed % 5) / 10, 1), 'count' => 200 + $seed % 1400];
    }
}
