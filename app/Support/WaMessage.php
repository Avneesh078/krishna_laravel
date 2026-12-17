<?php

namespace App\Support;

/**
 * Builds a formatted WhatsApp message (bold heading, emoji sections, fill-in lines, page link)
 * and the wa.me link that opens it. resources/js/app.js has the same layout as waMessage().
 *
 *   WaMessage::make('🛡️', 'Free CCTV site visit')
 *       ->intro('I want to book a free CCTV site visit.')
 *       ->section('📦 Product', ['Name' => $product->name, 'Price' => '₹1,450'])
 *       ->fill('📝 My details', ['Name', 'Area / address'])
 *       ->link(url()->current())
 *       ->url();
 */
class WaMessage
{
    public const RULE = '━━━━━━━━━━━━━━━';

    private array $blocks = [];

    private ?string $greeting = null;

    private ?string $link = null;

    private ?string $footer = null;

    private function __construct(private string $icon, private string $title) {}

    public static function make(string $icon, string $title): self
    {
        return new self($icon, $title);
    }

    /**
     * A message from a customer to the shop, built from a template in config/whatsapp.php.
     * $extra adds or overrides parts: intro, sections [title => rows], fill [labels], link.
     */
    public static function template(string $key, array $extra = []): self
    {
        $spec = array_replace(config("whatsapp.templates.$key") ?? config('whatsapp.templates.general'), $extra);
        $message = self::make($spec['icon'], $spec['title'])->toShop();
        if (! empty($spec['intro'])) {
            $message->intro($spec['intro']);
        }
        foreach ($spec['sections'] ?? [] as $title => $rows) {
            $message->section($title, $rows);
        }
        if (! empty($spec['fill'])) {
            $message->fill($spec['fill_title'] ?? '📝 *My details*', $spec['fill']);
        }

        // The page the customer is on, unless the template says otherwise (link => null for none).
        return $message->link(array_key_exists('link', $spec) ? $spec['link'] : url()->current());
    }

    /** Customer → shop: "Hello LookOn by Krishna Enterprises 👋" and a "sent from the website" line. */
    public function toShop(): self
    {
        $this->greeting = 'Hello '.config('site.full_name').' 👋';
        $this->footer = '_Sent from the '.config('site.full_name').' website_';

        return $this;
    }

    /** Shop → customer: "Namaste {name} 🙏" and the shop's contact details at the bottom. */
    public function toCustomer(?string $name): self
    {
        $name = trim((string) $name);
        $this->greeting = 'Namaste'.($name !== '' ? ' '.$name : '').' 🙏';
        $address = config('site.address');
        $this->footer = '*'.config('site.full_name')."*\n"
            ."📍 {$address['line1']}, {$address['line2']}, ".config('site.city')."\n"
            .'📞 '.implode(' / ', array_column(config('site.phones'), 'label'));

        return $this;
    }

    public function intro(?string $text): self
    {
        if (trim((string) $text) !== '') {
            $this->blocks[] = trim($text);
        }

        return $this;
    }

    /** A titled block. Rows keyed by label become "▸ Label: value"; plain rows become "• value". Empty values are skipped. */
    public function section(string $title, array $rows): self
    {
        $lines = [];
        foreach ($rows as $label => $value) {
            if ($value === null || trim((string) $value) === '') {
                continue;
            }
            $value = preg_replace('/\s*\R\s*/u', ', ', trim((string) $value));
            $lines[] = is_int($label) ? "• {$value}" : "▸ {$label}: {$value}";
        }
        if ($lines) {
            $this->blocks[] = self::bold($title)."\n".implode("\n", $lines);
        }

        return $this;
    }

    /** Labels the sender fills in before pressing send: "▸ Name: ". */
    public function fill(string $title, array $labels): self
    {
        if ($labels) {
            $this->blocks[] = self::bold($title)."\n".implode("\n", array_map(fn ($label) => "▸ {$label}: ", $labels));
        }

        return $this;
    }

    /** A plain line of text, such as a total or a closing request. */
    public function line(?string $text): self
    {
        return $this->intro($text);
    }

    /** A page link; WhatsApp shows its preview (photo and title) under the message. */
    public function link(?string $url, string $label = '🔗'): self
    {
        $this->link = $url ? "{$label} {$url}" : null;

        return $this;
    }

    public function text(): string
    {
        $parts = [$this->icon.' *'.mb_strtoupper($this->title).'*'."\n".self::RULE];
        $blocks = $this->blocks;
        if ($this->greeting) {
            // The greeting sits right above the request: "Hello … 👋\nI want …".
            $blocks[0] = $this->greeting.(isset($blocks[0]) ? "\n".$blocks[0] : '');
        }
        array_push($parts, ...$blocks);
        $end = array_filter([$this->link, $this->footer]);
        if ($end) {
            $parts[] = self::RULE."\n".implode("\n", $end);
        }

        return implode("\n\n", $parts);
    }

    /** Link to the shop's WhatsApp, or to $phone (10 digits or with country code). */
    public function url(?string $phone = null): string
    {
        $digits = preg_replace('/\D/', '', (string) $phone);
        $to = $digits === '' ? config('site.whatsapp') : (strlen($digits) === 10 ? '91'.$digits : $digits);

        return 'https://wa.me/'.$to.'?text='.rawurlencode($this->text());
    }

    public function __toString(): string
    {
        return $this->url();
    }

    /** "📦 Product" → "📦 *Product*"; titles already holding * are left alone. */
    private static function bold(string $title): string
    {
        if (str_contains($title, '*')) {
            return $title;
        }

        return preg_match('/^(\S+)\s+(.+)$/u', $title, $m) && ! preg_match('/[A-Za-z0-9]/', $m[1])
            ? "{$m[1]} *{$m[2]}*"
            : "*{$title}*";
    }
}
