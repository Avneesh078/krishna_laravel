<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Product;
use App\Services\Media;
use App\Services\UploadError;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\View\View;
use Throwable;

class CategoryController extends Controller
{
    public function index(): View
    {
        $categories = Category::orderBy('sort_order')->orderBy('id')->get();
        $products = Product::orderBy('sort_order')->orderBy('id')->get(['category', 'images']);
        $categories->each(function (Category $category) use ($products) {
            $own = $products->where('category', $category->slug);
            $category->product_count = $own->count();
            $category->photo = image_path($category->image ?? ($own->first()?->images[0] ?? null));
        });

        return view('admin.categories', ['categories' => $categories]);
    }

    public function store(Request $request): RedirectResponse
    {
        return $this->save($request, null);
    }

    public function update(Request $request, Category $category): RedirectResponse
    {
        return $this->save($request, $category);
    }

    private function save(Request $request, ?Category $existing): RedirectResponse
    {
        // The error goes back to the form it came from (the add form or one category's form).
        $form = $existing ? "cat-{$existing->id}" : 'cat-new';
        $fail = fn (string $error) => back()->withInput()->with(['error' => $error, 'form' => $form]);
        $text = fn (string $key) => trim(request_text($key, ''));

        $label = $text('label');
        if (mb_strlen($label) < 2 || mb_strlen($label) > 80) {
            return $fail('Name must be 2 to 80 characters.');
        }

        // The main menu links to the cameras category, so its web address stays fixed.
        $menu = config('site.menu_category');
        $slug = $existing?->slug === $menu ? $menu : make_slug($text('slug') ?: $label, 60);
        if ($slug === '') {
            return $fail('Web address can use only letters and numbers.');
        }
        if (Category::where('slug', $slug)->where('id', '<>', $existing?->id ?? 0)->exists()) {
            return $fail("Another category already uses the web address \"{$slug}\".");
        }

        $blurb = $text('blurb');
        if (mb_strlen($blurb) > 160) {
            return $fail('Short line must be under 160 characters.');
        }

        $sortRaw = $text('sort_order');
        $sortOrder = $sortRaw === ''
            ? ($existing?->sort_order ?? (int) (Category::max('sort_order') ?? 0) + 10)
            : filter_var($sortRaw, FILTER_VALIDATE_INT);
        if ($sortOrder === false || abs($sortOrder) > 1_000_000) {
            return $fail('Position must be a whole number.');
        }

        // Photo: a new upload replaces the old one; "use product photo" clears it.
        $oldImage = $existing?->image;
        $image = $oldImage;
        $uploaded = null;
        $file = $request->file('image');
        if ($file && $file->isValid()) {
            try {
                $uploaded = Media::savePhoto($file);
            } catch (Throwable $error) {
                if (! $error instanceof UploadError) {
                    Log::error('Category photo upload failed', ['error' => $error->getMessage()]);
                }

                return $fail($error instanceof UploadError ? $error->getMessage() : 'Could not save the photo.');
            }
            $image = $uploaded;
        } elseif ($request->boolean('clear_image')) {
            $image = null;
        }

        $fields = ['slug' => $slug, 'label' => $label, 'blurb' => $blurb, 'image' => $image, 'sort_order' => $sortOrder];
        try {
            DB::transaction(function () use ($existing, $fields) {
                if (! $existing) {
                    Category::create($fields);

                    return;
                }
                // Products point to the category by its web address, so they move with it.
                if ($existing->slug !== $fields['slug']) {
                    Product::where('category', $existing->slug)->update(['category' => $fields['slug'], 'updated_at' => now()]);
                }
                $existing->update($fields);
            });
        } catch (Throwable $error) {
            if ($uploaded) {
                Media::delete([$uploaded]);
            }
            Log::error('Saving category failed', ['error' => $error->getMessage()]);

            return $fail('Could not save to the database. Please try again.');
        }
        // The old uploaded photo is no longer used (built-in /catalog photos are never deleted).
        if ($oldImage && $oldImage !== $image) {
            Media::delete([$oldImage]);
        }

        return redirect()->route('admin.categories.index')->with([
            'notice' => $existing ? "Saved \"{$label}\". The store is updated." : "Added \"{$label}\". Add products to it to show it in the store.",
        ]);
    }

    public function destroy(Category $category): RedirectResponse
    {
        if ($category->slug === config('site.menu_category')) {
            return back()->with('notice', 'The cameras category is used by the main menu and cannot be deleted.');
        }
        if (Product::where('category', $category->slug)->exists()) {
            return back()->with('notice', "\"{$category->label}\" still has products. Move them to another category first.");
        }
        $category->delete();
        Media::delete([$category->image]);

        return back()->with('notice', "Deleted \"{$category->label}\".");
    }
}
