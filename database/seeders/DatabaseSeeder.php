<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;

/**
 * Adds the starting categories and products that are missing. Safe to run again:
 * INSERT IGNORE skips slugs that already exist, so admin edits are never overwritten.
 * Usage: php artisan db:seed
 */
class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $now = now();
        $categories = json_decode(file_get_contents(__DIR__.'/data/categories.json'), true);
        $products = json_decode(file_get_contents(__DIR__.'/data/products.json'), true);

        $categoriesAdded = 0;
        foreach ($categories as $index => $category) {
            $categoriesAdded += DB::affectingStatement(
                'INSERT IGNORE INTO categories (slug, label, blurb, image, sort_order, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?)',
                [$category['slug'], $category['label'], $category['blurb'], "/catalog/{$category['image']}.jpg", ($index + 1) * 10, $now, $now],
            );
        }

        $added = 0;
        foreach ($products as $index => $product) {
            $added += DB::affectingStatement(
                'INSERT IGNORE INTO products
                   (slug, name, brand, category, price, mrp, summary, images, highlights, specs, video,
                    camera_type, connection_type, featured, in_stock, listed, sort_order, created_at, updated_at)
                 VALUES (?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, ?, 1, 1, ?, ?, ?)',
                [
                    $product['slug'],
                    $product['name'],
                    $product['brand'],
                    $product['category'],
                    $product['price'],
                    $product['mrp'] ?? null,
                    $product['summary'],
                    json_encode(array_map(fn ($name) => "/catalog/{$name}.jpg", $product['images'])),
                    json_encode($product['highlights']),
                    json_encode($product['specs']),
                    $product['video'] ?? null,
                    $product['cameraType'] ?? null,
                    $product['connection'] ?? null,
                    ! empty($product['featured']) ? 1 : 0,
                    ($index + 1) * 10,
                    $now,
                    $now,
                ],
            );
        }

        // A product can carry its own HSN code (mobile items differ: chargers, cables, audio, glass).
        foreach ($products as $product) {
            if (! empty($product['hsn'])) {
                DB::table('products')->where('slug', $product['slug'])->whereNull('hsn')->update(['hsn' => $product['hsn']]);
            }
        }

        // Products just added get the usual HSN code for their category (the migration that adds
        // the column only fills in products that existed then). The shop can change it in admin.
        $hsn = ['cameras' => '8525', 'power' => '8504', 'network' => '8517', 'cables' => '8544', 'computer' => '8471'];
        foreach ($hsn as $category => $code) {
            DB::table('products')->where('category', $category)->whereNull('hsn')->update(['hsn' => $code]);
        }

        $this->command->info("Starting categories added: {$categoriesAdded}");
        $this->command->info("Starting products added: {$added} (already present: ".(count($products) - $added).')');
    }
}
