<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\Media;
use App\Services\UploadError;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use InvalidArgumentException;
use Throwable;

class ProductController extends Controller
{
    private const MAX_PRICE = 10_000_000;

    private const VIEWS = ['' => 'All', 'listed' => 'In store', 'hidden' => 'Hidden', 'out' => 'Out of stock', 'featured' => 'Popular picks'];

    public function index(Request $request): View
    {
        $q = trim(request_text('q', ''));
        $category = request_text('category', '');
        $show = array_key_exists(request_text('show'), self::VIEWS) ? request_text('show', '') : '';

        $all = Product::orderBy('sort_order')->orderBy('id')->get();
        $words = array_filter(preg_split('/\s+/', mb_strtolower($q)));
        $products = $all->filter(function (Product $product) use ($words, $category, $show) {
            $haystack = mb_strtolower("{$product->name} {$product->brand} {$product->slug}");
            foreach ($words as $word) {
                if (! str_contains($haystack, $word)) {
                    return false;
                }
            }
            if ($category !== '' && $product->category !== $category) {
                return false;
            }

            return match ($show) {
                'listed' => $product->listed,
                'hidden' => ! $product->listed,
                'out' => $product->listed && ! $product->in_stock,
                'featured' => $product->featured,
                default => true,
            };
        });

        return view('admin.products.index', [
            'products' => $products,
            'total' => $all->count(),
            'categories' => Category::orderBy('sort_order')->orderBy('id')->get(),
            'views' => self::VIEWS,
            'q' => $q,
            'category' => $category,
            'show' => $show,
        ]);
    }

    public function create(): View
    {
        return view('admin.products.form', $this->formData(null));
    }

    public function edit(Product $product): View
    {
        return view('admin.products.form', $this->formData($product));
    }

    private function formData(?Product $product): array
    {
        return [
            'product' => $product,
            'brands' => Product::distinct()->orderBy('brand')->pluck('brand'),
            'categories' => Category::orderBy('sort_order')->orderBy('id')->get(['slug', 'label']),
            'videos' => self::videos(),
        ];
    }

    /** Video names in public/videos (each "name.mp4", ideally with a "name.jpg" cover). */
    private static function videos(): \Illuminate\Support\Collection
    {
        return collect(glob(public_path('videos/*.mp4')) ?: [])
            ->map(fn ($path) => pathinfo($path, PATHINFO_FILENAME))
            ->filter(fn ($name) => preg_match('/^[a-z0-9][a-z0-9_-]{0,118}$/i', $name))
            ->sort()
            ->values();
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, null);
    }

    public function update(Request $request, Product $product): RedirectResponse
    {
        return $this->save($request, $product);
    }

    private function save(Request $request, ?Product $existing): RedirectResponse
    {
        $fail = fn (string $error) => back()->withInput()->with('error', $error);

        try {
            $fields = $this->readFields($request, $existing);
        } catch (InvalidArgumentException $error) {
            return $fail($error->getMessage());
        }

        // Photos: keep the existing ones not ticked for removal (only ones this product really has),
        // put the chosen main photo first, then add new uploads.
        $current = $existing?->images ?? [];
        $removed = array_values(array_filter((array) $request->input('removeImage', []), 'is_string'));
        $kept = array_values(array_filter($current, fn ($url) => ! in_array($url, $removed, true)));
        $main = request_text('mainImage', '');
        if (in_array($main, $kept, true)) {
            $kept = array_values(array_merge([$main], array_filter($kept, fn ($url) => $url !== $main)));
        }

        $files = array_filter((array) $request->file('newImages', []), fn ($file) => $file && $file->isValid());
        if (count((array) $request->file('newImages', [])) !== count($files)) {
            return $fail('A photo did not upload completely. Try again, with photos under 8 MB.');
        }
        if (count($files) > Media::MAX_PER_SAVE) {
            return $fail('Upload at most '.Media::MAX_PER_SAVE.' photos at a time.');
        }
        if (count($kept) + count($files) === 0) {
            return $fail('Add at least one photo.');
        }
        if (count($kept) + count($files) > 15) {
            return $fail('A product can have at most 15 photos.');
        }

        $uploaded = [];
        try {
            foreach ($files as $file) {
                $uploaded[] = Media::savePhoto($file);
            }
        } catch (Throwable $error) {
            Media::delete($uploaded);
            if (! $error instanceof UploadError) {
                Log::error('Photo upload failed', ['error' => $error->getMessage()]);
            }

            return $fail($error instanceof UploadError ? $error->getMessage() : 'Could not save the photos.');
        }

        $fields['images'] = array_merge($kept, $uploaded);
        try {
            if ($existing) {
                $existing->update($fields);
                Media::delete(array_filter($current, fn ($url) => in_array($url, $removed, true)));
            } else {
                $existing = Product::create($fields);
            }
        } catch (Throwable $error) {
            Media::delete($uploaded);
            Log::error('Saving product failed', ['error' => $error->getMessage()]);

            return $fail('Could not save to the database. Please try again.');
        }

        return $existing->wasRecentlyCreated
            ? redirect()->route('admin.products.edit', $existing)->with('created', true)
            : redirect()->route('admin.products.edit', $existing)->with('saved', "Saved {$fields['name']}.");
    }

    /** Everything except photos. Throws InvalidArgumentException with a message for the admin. */
    private function readFields(Request $request, ?Product $existing): array
    {
        $text = fn (string $key) => trim(request_text($key, ''));
        $check = function (bool $ok, string $message) {
            if (! $ok) {
                throw new InvalidArgumentException($message);
            }
        };

        $name = $text('name');
        $check(mb_strlen($name) >= 2 && mb_strlen($name) <= 200, 'Product name must be 2 to 200 characters.');

        $slug = make_slug($text('slug') ?: $name);
        $check($slug !== '', 'Web address (slug) can use only letters and numbers.');
        $taken = Product::where('slug', $slug)->where('id', '<>', $existing?->id ?? 0)->exists();
        $check(! $taken, "Another product already uses the web address \"{$slug}\". Change the name or the web address.");

        $brand = $text('brand');
        $check($brand !== '' && mb_strlen($brand) <= 80, 'Brand is required (up to 80 characters).');

        $seller = $text('seller');
        $check(mb_strlen($seller) <= 120, 'Seller name must be up to 120 characters.');

        $category = $text('category');
        $check($category !== '' && Category::where('slug', $category)->exists(), 'Choose a category.');

        $price = $this->rupees($text('price'), 'Selling price', true);
        $mrp = $this->rupees($text('mrp'), 'MRP', false);
        $check($mrp === null || $mrp >= $price, 'MRP should be equal to or higher than the selling price.');
        $dealerPrice = $this->rupees($text('dealer_price'), 'Dealer price', false);
        $check($dealerPrice === null || $dealerPrice <= $price, 'Dealer price should be equal to or lower than the selling price.');

        $summary = $text('summary');
        $check(mb_strlen($summary) <= 500, 'Short description must be under 500 characters.');

        $highlights = array_map(fn ($line) => mb_substr($line, 0, 200), $this->lines($text('highlights')));
        $check(count($highlights) <= 12, 'Use at most 12 key features.');

        $specLines = $this->lines($text('specs'));
        $check(count($specLines) <= 25, 'Use at most 25 specification lines.');
        $specs = array_map(function ($line) use ($check) {
            $split = strpos($line, ':');
            $label = $split > 0 ? trim(substr($line, 0, $split)) : '';
            $value = $split > 0 ? trim(substr($line, $split + 1)) : '';
            $check($label !== '' && $value !== '', "Specification \"{$line}\" needs the form \"Label: Value\", e.g. \"Resolution: 5MP\".");

            return [mb_substr($label, 0, 60), mb_substr($value, 0, 200)];
        }, $specLines);

        $hsn = preg_replace('/\s/', '', $text('hsn'));
        $check($hsn === '' || preg_match('/^\d{4,8}$/', $hsn), 'HSN code must be 4 to 8 digits, e.g. 8525.');
        $gstRaw = $text('gst_rate') === '' ? '18' : $text('gst_rate');
        $check(in_array($gstRaw, array_map('strval', InvoiceController::GST_RATES), true), 'Choose a GST rate.');

        $sortRaw = $text('sort_order');
        $sortOrder = $sortRaw === '' ? (int) (Product::max('sort_order') ?? 0) + 10 : filter_var($sortRaw, FILTER_VALIDATE_INT);
        $check($sortOrder !== false && abs($sortOrder) <= 1_000_000, 'Display order must be a whole number.');

        return [
            'slug' => $slug,
            'name' => $name,
            'brand' => $brand,
            'seller' => $seller !== '' ? $seller : null,
            'category' => $category,
            'price' => $price,
            'mrp' => $mrp,
            'dealer_price' => $dealerPrice,
            'summary' => $summary,
            'highlights' => $highlights,
            'specs' => $specs,
            'hsn' => $hsn !== '' ? $hsn : null,
            'gst_rate' => (float) $gstRaw,
            // Unknown names (the file was removed) are dropped so the store never shows a broken video.
            'video' => self::videos()->contains($text('video')) ? $text('video') : null,
            'camera_type' => in_array($text('camera_type'), ['Bullet', 'Dome'], true) ? $text('camera_type') : null,
            'connection_type' => in_array($text('connection_type'), ['IP', 'HD'], true) ? $text('connection_type') : null,
            'featured' => $request->boolean('featured'),
            'in_stock' => $request->boolean('in_stock'),
            'listed' => $request->boolean('listed'),
            'sort_order' => $sortOrder,
        ];
    }

    private function rupees(string $raw, string $label, bool $required): ?int
    {
        $cleaned = preg_replace('/[₹,\s]/u', '', $raw);
        if ($cleaned === '') {
            if ($required) {
                throw new InvalidArgumentException("{$label} is required.");
            }

            return null;
        }
        $value = filter_var($cleaned, FILTER_VALIDATE_INT);
        if ($value === false || $value < 1 || $value > self::MAX_PRICE) {
            throw new InvalidArgumentException("{$label} must be a whole number of rupees, e.g. 1450.");
        }

        return $value;
    }

    private function lines(string $raw): array
    {
        return array_values(array_filter(array_map('trim', preg_split('/\r?\n/', $raw))));
    }

    public function destroy(Product $product): RedirectResponse
    {
        $images = $product->images;
        $product->delete();
        Media::delete($images);

        return redirect()->route('admin.products.index')->with('notice', "Deleted {$product->name}.");
    }

    /**
     * A hidden copy of a product, for adding a similar model quickly. It opens for editing; the
     * shop changes the name and price, then ticks "Show in store".
     */
    public function duplicate(Product $product): RedirectResponse
    {
        $base = mb_substr($product->slug, 0, 110).'-copy';
        $slug = $base;
        for ($n = 2; Product::where('slug', $slug)->exists(); $n++) {
            $slug = "{$base}-{$n}";
        }

        $images = [];
        try {
            $images = Media::copy($product->images);
            $copy = $product->replicate(['created_at', 'updated_at']);
            $copy->fill([
                'slug' => $slug,
                'name' => mb_substr($product->name.' (copy)', 0, 200),
                'images' => $images,
                'listed' => false,
                'featured' => false,
                'sort_order' => $product->sort_order + 1,
            ])->save();
        } catch (Throwable $error) {
            Media::delete(array_diff($images, $product->images));
            Log::error('Duplicating product failed', ['error' => $error->getMessage()]);

            return back()->with('error', 'Could not copy the product. Please try again.');
        }

        return redirect()->route('admin.products.edit', $copy)
            ->with('saved', 'This is a hidden copy. Change the name and price, tick "Show in store", then save.');
    }

    /** Price edits and on/off switches straight from the product list. */
    public function quick(Request $request, Product $product): RedirectResponse
    {
        $field = $request->input('field');
        if ($field === 'price') {
            $price = filter_var(preg_replace('/[₹,\s]/u', '', request_text('value')), FILTER_VALIDATE_INT);
            if ($price === false || $price < 1 || $price > self::MAX_PRICE) {
                return back()->with('error', 'Price must be whole rupees from 1 to 1,00,00,000.');
            }
            $product->price = $price;
            // An MRP below the new price would show a wrong discount, so clear it.
            if ($product->mrp !== null && $product->mrp < $price) {
                $product->mrp = null;
            }
        } elseif (in_array($field, ['in_stock', 'listed', 'featured'], true)) {
            $product->{$field} = $request->input('value') === '1';
        } else {
            return back();
        }
        $product->save();

        return back();
    }
}
