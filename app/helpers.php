<?php

// Small helpers used by Blade views and controllers. Loaded through composer.json "files".

if (! function_exists('format_price')) {
    /** ₹1,23,456 (Indian digit grouping). */
    function format_price(int|float|null $value): string
    {
        $value = (int) round($value ?? 0);
        $sign = $value < 0 ? '-' : '';
        $digits = (string) abs($value);
        if (strlen($digits) > 3) {
            $last3 = substr($digits, -3);
            $rest = substr($digits, 0, -3);
            $rest = preg_replace('/\B(?=(\d{2})+(?!\d))/', ',', $rest);
            $digits = $rest.','.$last3;
        }

        return '₹'.$sign.$digits;
    }
}

if (! function_exists('wa')) {
    /** Link that opens the shop's WhatsApp with a formatted message from config/whatsapp.php. */
    function wa(string $template, array $extra = []): string
    {
        return \App\Support\WaMessage::template($template, $extra)->url();
    }
}

if (! function_exists('wa_product')) {
    /** A product-page template with the product's name, price and link filled in. */
    function wa_product(string $template, \App\Models\Product $product, array $extra = []): string
    {
        return wa($template, array_replace([
            'sections' => ['📦 Product' => [
                'Product' => $product->name,
                'Brand' => $product->brand,
                'Price' => format_price($product->price).($product->mrp > $product->price ? ' (MRP '.format_price($product->mrp).')' : ''),
                'Stock' => $product->in_stock ? 'In stock' : 'Out of stock',
            ]],
            'link' => route('product', $product->slug),
        ], $extra));
    }
}

if (! function_exists('whatsapp_url')) {
    /** Plain text still goes out formatted: it becomes the request in the general enquiry template. */
    function whatsapp_url(string $message): string
    {
        return wa('general', ['intro' => ucfirst(preg_replace('/^Hello [^,]+,\s*/', '', $message))]);
    }
}

if (! function_exists('maps_query')) {
    /** Address only: searching the shop name returns several similarly named businesses. */
    function maps_query(): string
    {
        $a = config('site.address');

        return rawurlencode("{$a['line1']}, Anantpur, {$a['line3']}");
    }
}

if (! function_exists('maps_url')) {
    function maps_url(): string
    {
        return 'https://www.google.com/maps/search/?api=1&query='.maps_query();
    }
}

if (! function_exists('maps_embed_url')) {
    function maps_embed_url(): string
    {
        return 'https://www.google.com/maps?q='.maps_query().'&output=embed';
    }
}

if (! function_exists('image_path')) {
    /** Accepts a full image URL, or a built-in image name from public/catalog. */
    function image_path(?string $image): string
    {
        if (! $image) {
            return '/catalog/placeholder.jpg';
        }

        return str_starts_with($image, '/') ? $image : "/catalog/{$image}.jpg";
    }
}

if (! function_exists('discount_percent')) {
    function discount_percent(int $price, ?int $mrp): int
    {
        if (! $mrp || $mrp <= $price) {
            return 0;
        }

        return (int) round(($mrp - $price) / $mrp * 100);
    }
}

if (! function_exists('order_number')) {
    function order_number(int $id): string
    {
        return 'KE'.str_pad((string) $id, 4, '0', STR_PAD_LEFT);
    }
}

if (! function_exists('make_slug')) {
    /** "Eyesera 5MP IP Camera" -> "eyesera-5mp-ip-camera" */
    function make_slug(string $value, int $max = 120): string
    {
        $slug = trim(preg_replace('/[^a-z0-9]+/', '-', strtolower(\Illuminate\Support\Str::ascii($value))), '-');

        return rtrim(substr($slug, 0, $max), '-');
    }
}

if (! function_exists('format_money')) {
    /** Paise → "₹1,23,456.50" (Indian digit grouping, always two decimals). For invoices. */
    function format_money(int $paise, bool $symbol = true): string
    {
        $sign = $paise < 0 ? '-' : '';
        $paise = abs($paise);
        $rupees = substr(format_price(intdiv($paise, 100)), strlen('₹'));

        return $sign.($symbol ? '₹' : '').$rupees.'.'.str_pad((string) ($paise % 100), 2, '0', STR_PAD_LEFT);
    }
}

if (! function_exists('amount_in_words')) {
    /** Paise → "Three Hundred Fifteen Rupees and Fifty Paise Only" (Indian system: lakh, crore). */
    function amount_in_words(int $paise): string
    {
        $ones = ['', 'One', 'Two', 'Three', 'Four', 'Five', 'Six', 'Seven', 'Eight', 'Nine', 'Ten', 'Eleven', 'Twelve',
            'Thirteen', 'Fourteen', 'Fifteen', 'Sixteen', 'Seventeen', 'Eighteen', 'Nineteen'];
        $tens = ['', '', 'Twenty', 'Thirty', 'Forty', 'Fifty', 'Sixty', 'Seventy', 'Eighty', 'Ninety'];

        $belowHundred = fn (int $n) => $n < 20 ? $ones[$n] : trim($tens[intdiv($n, 10)].' '.$ones[$n % 10]);
        $belowThousand = fn (int $n) => trim(($n >= 100 ? $ones[intdiv($n, 100)].' Hundred ' : '').$belowHundred($n % 100));

        $words = function (int $n) use ($belowHundred, $belowThousand, &$words): string {
            if ($n === 0) {
                return 'Zero';
            }
            $parts = [];
            foreach ([[10_000_000, 'Crore'], [100_000, 'Lakh'], [1_000, 'Thousand']] as [$size, $name]) {
                if ($n >= $size) {
                    $count = intdiv($n, $size);
                    // Above 99 crore the count itself is said in lakhs and thousands.
                    $parts[] = ($size === 10_000_000 ? $words($count) : $belowHundred($count)).' '.$name;
                    $n %= $size;
                }
            }
            if ($n > 0) {
                $parts[] = $belowThousand($n);
            }

            return implode(' ', $parts);
        };

        $paise = abs($paise);
        $text = $words(intdiv($paise, 100)).(intdiv($paise, 100) === 1 ? ' Rupee' : ' Rupees');
        if ($paise % 100) {
            $text .= ' and '.$words($paise % 100).' Paise';
        }

        return $text.' Only';
    }
}

if (! function_exists('request_text')) {
    /** A request value as text. Arrays (?q[]=x) and missing values give $default, so tampered URLs never crash a page. */
    function request_text(string $key, string $default = ''): string
    {
        $value = request()->input($key);

        return is_string($value) ? $value : $default;
    }
}
