<?php

namespace App\Services;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * The store's products and categories, read once per request and shared by the layout
 * (header, footer, cart) and the page.
 */
class Catalog
{
    private ?Collection $products = null;

    private ?Collection $categories = null;

    /** Everything the store shows, in display order. */
    public function products(): Collection
    {
        return $this->products ??= Product::inStore()->get();
    }

    public function product(string $slug): ?Product
    {
        return $this->products()->firstWhere('slug', $slug);
    }

    /**
     * Every category, in display order, each with `photo` (its own, or else the first product
     * photo in it) and `product_count` (products in the store).
     */
    public function categories(): Collection
    {
        if ($this->categories) {
            return $this->categories;
        }
        $products = $this->products();

        return $this->categories = Category::orderBy('sort_order')->orderBy('id')->get()
            ->each(function (Category $category) use ($products) {
                $own = $products->where('category', $category->slug);
                $category->photo = image_path($category->image ?? ($own->first()?->images[0] ?? null));
                $category->product_count = $own->count();
            });
    }

    /** Categories the store shows: the ones with at least one product in the store. */
    public function storeCategories(): Collection
    {
        return $this->categories()->filter(fn ($category) => $category->product_count > 0)->values();
    }

    /**
     * The specialities from config('site.specialities'), each with its store
     * `categories`, its `products` (featured first, then biggest discount), and `brands`.
     * Specialities with no products in the store are left out.
     */
    public function specialities(): Collection
    {
        $categories = $this->storeCategories();

        return collect(config('site.specialities', []))
            ->map(function (array $speciality) use ($categories) {
                $own = $categories->whereIn('slug', $speciality['categories'])->values();
                $products = $this->products()
                    ->whereIn('category', $own->pluck('slug')->all())
                    ->sortBy([
                        fn ($a, $b) => (int) $b->featured <=> (int) $a->featured,
                        fn ($a, $b) => $b->discount() <=> $a->discount(),
                    ])
                    ->values();

                $empty = $products->isEmpty();
                [$types, $typeOf] = $this->types($speciality, $own, $products);

                return (object) [
                    'always' => false,
                    'side' => null,
                    ...$speciality,
                    'slug' => $speciality['slug'] ?? $speciality['key'],
                    'categories' => $own,
                    'products' => $products,
                    'brands' => $products->pluck('brand')->filter()->unique()->values(),
                    'empty' => $empty,
                    'types' => $types,
                    'typeOf' => $typeOf,
                    'href' => '/category/'.($speciality['slug'] ?? $speciality['key']),
                ];
            })
            ->filter(fn ($speciality) => ! $speciality->empty || $speciality->always)
            ->values();
    }

    public function speciality(string $slug): ?object
    {
        return $this->specialities()->firstWhere('slug', $slug);
    }

    /** The speciality a product belongs to (by its category), or null. */
    public function specialityOf(Product $product): ?object
    {
        return $this->specialities()->first(fn ($speciality) => $speciality->categories->contains('slug', $product->category));
    }

    /**
     * Items that complete a setup with this product: one each from the speciality's other
     * categories (or other types, when the speciality has one category), best ones first.
     */
    public function setupFor(Product $product, ?object $speciality, int $count = 3): Collection
    {
        if (! $speciality) {
            return collect();
        }
        $groupOf = $speciality->categories->count() > 1
            ? fn ($item) => $item->category
            : fn ($item) => $speciality->typeOf[$item->slug] ?? 'other';
        $own = $groupOf($product);

        return $speciality->products
            ->filter(fn ($item) => $item->in_stock && $groupOf($item) !== $own)
            ->unique($groupOf)
            ->take($count)
            ->values();
    }

    /** More from the product's speciality: same category first, without the product and the setup items. */
    public function moreLike(Product $product, ?object $speciality, Collection $exclude, int $count = 4): Collection
    {
        $skip = $exclude->pluck('slug')->push($product->slug)->all();
        $pool = $speciality ? $speciality->products : $this->products()->where('category', $product->category);

        return $pool
            ->reject(fn ($item) => in_array($item->slug, $skip, true))
            ->sortBy(fn ($item) => $item->category === $product->category ? 0 : 1)
            ->take($count)
            ->values();
    }

    /**
     * A speciality's product types: [types (key, label, photo, count), typeOf (product slug => type key)].
     * Configured types match words at the start of a word in the product name; the first match wins,
     * and products matching none go in "Other". Without configured types, the store categories are used.
     */
    private function types(array $speciality, Collection $categories, Collection $products): array
    {
        if (! isset($speciality['types'])) {
            $typeOf = $products->mapWithKeys(fn ($product) => [$product->slug => $product->category])->all();
            $types = $categories->map(fn ($category) => (object) [
                'key' => $category->slug,
                'label' => $category->label,
                'photo' => $category->photo,
                'count' => $category->product_count,
            ]);

            return [$types->values(), $typeOf];
        }

        $typeOf = [];
        foreach ($products as $product) {
            $typeOf[$product->slug] = collect($speciality['types'])->first(
                fn ($type) => collect($type['match'])->contains(fn ($word) => preg_match('/\b'.preg_quote($word, '/').'/i', $product->name))
            )['key'] ?? 'other';
        }
        $counts = array_count_values($typeOf);
        $types = collect($speciality['types'])
            ->push(['key' => 'other', 'label' => 'Other accessories'])
            ->filter(fn ($type) => ($counts[$type['key']] ?? 0) > 0)
            ->map(fn ($type) => (object) [
                'key' => $type['key'],
                'label' => $type['label'],
                'photo' => $products->first(fn ($product) => $typeOf[$product->slug] === $type['key'])->image(),
                'count' => $counts[$type['key']],
            ]);

        return [$types->values(), $typeOf];
    }

    public function categoryLabel(string $slug): string
    {
        return $this->categories()->firstWhere('slug', $slug)?->label ?? $slug;
    }

    /** Same category first, products of the same brand ahead of the rest. */
    public function related(Product $product, int $count = 4): Collection
    {
        return $this->products()
            ->filter(fn ($item) => $item->category === $product->category && $item->slug !== $product->slug)
            ->sortBy(fn ($item) => $item->brand === $product->brand ? 0 : 1)
            ->take($count)
            ->values();
    }

    /** What the browser needs for the cart and kit builder. */
    public function cartJson(): array
    {
        return $this->products()->map->toCartJson()->values()->all();
    }
}
