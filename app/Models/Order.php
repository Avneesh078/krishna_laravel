<?php

namespace App\Models;

use App\Support\WaMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

/** An order placed through checkout. Dates are stored in UTC; admin pages show India time. */
class Order extends Model
{
    public const METHODS = ['pickup', 'delivery', 'install'];

    public const STATUSES = ['new', 'confirmed', 'delivered', 'cancelled'];

    public const METHOD_LABELS = [
        'pickup' => 'Pick up from shop',
        'delivery' => 'Delivery',
        'install' => 'Delivery and installation',
    ];

    /** What the customer sees on the order tracking page. */
    public const STATUS_TEXT = [
        'new' => 'Received. We will message you on WhatsApp to confirm stock and price.',
        'confirmed' => 'Confirmed. We are getting it ready.',
        'delivered' => 'Completed. Thank you for shopping with us.',
        'cancelled' => 'Cancelled. Message us if this is a mistake.',
    ];

    /** Badge colours in admin. */
    public const STATUS_STYLES = [
        'new' => 'bg-signal text-ink',
        'confirmed' => 'bg-ink-3 text-white',
        'delivered' => 'bg-wa text-white',
        'cancelled' => 'bg-line text-muted',
    ];

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['subtotal' => 'integer', 'assigned_to' => 'integer'];
    }

    /** The team member this order is assigned to, if any. */
    public function assignee(): BelongsTo
    {
        return $this->belongsTo(TeamMember::class, 'assigned_to');
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function number(): string
    {
        return order_number($this->id);
    }

    /** "KE0012", "ke12" or "12" -> 12; anything else -> null. */
    public static function idFromNumber(string $value): ?int
    {
        return preg_match('/^\s*(?:KE)?0*(\d{1,9})\s*$/i', $value, $match) ? (int) $match[1] : null;
    }

    /** "• 2 × CP Plus Dome: ₹2,900" lines for WhatsApp messages. */
    public function waItems(): array
    {
        return $this->items->map(fn ($item) => "{$item->qty} × {$item->product_name}: ".format_price($item->unit_price * $item->qty))->all();
    }

    /** Order number, date, method, address and total, for WhatsApp messages. */
    public function waSummary(): array
    {
        return [
            'Order no.' => $this->number(),
            'Date' => $this->created_at?->timezone('Asia/Kolkata')->format('d M Y, h:i A'),
            'Method' => self::METHOD_LABELS[$this->method] ?? $this->method,
            'Address' => $this->method === 'pickup' ? null : $this->address,
            'Total' => '*'.format_price($this->subtotal).'*',
        ];
    }

    /** Link to the tracking page with this order filled in. */
    public function trackUrl(): string
    {
        return route('track', ['order' => $this->number(), 'phone' => $this->phone]);
    }

    /** Ready-to-send WhatsApp messages the shop can send this customer, by purpose. */
    public function customerMessages(): array
    {
        $name = preg_replace('/^.*\((.+)\)$/', '$1', $this->customer_name);
        $message = fn (string $icon, string $title) => WaMessage::make($icon, $title.' · '.$this->number())->toCustomer($name);
        $shop = config('site.address');
        $ready = $this->method === 'pickup'
            ? ['Your order is *ready for pickup*. 🎉', "🏪 *Pickup from*\n{$shop['line1']}, {$shop['line2']}, ".config('site.city')]
            : ['Your order is *on its way* to you. 🚚', $this->address ? "📍 *Delivering to*\n{$this->address}" : null];

        return [
            'Confirm order' => $message('✅', 'Order confirmed')
                ->intro('Thank you for your order! It is *confirmed* and we are getting it ready.')
                ->section('🛒 Items', $this->waItems())
                ->section('🧾 Order details', $this->waSummary())
                ->line('We will message you as soon as it is ready.')
                ->link($this->trackUrl(), '📦 Track your order:'),
            'Ready / on the way' => $message($this->method === 'pickup' ? '🎉' : '🚚', $this->method === 'pickup' ? 'Ready for pickup' : 'On the way')
                ->intro($ready[0])
                ->line($ready[1])
                ->section('🧾 Order details', ['Order no.' => $this->number(), 'Amount to pay' => '*'.format_price($this->subtotal).'*'])
                ->link($this->trackUrl(), '📦 Track your order:'),
            'Out of stock' => $message('⚠️', 'Stock update')
                ->intro('Sorry, some items in your order are *out of stock* right now.')
                ->section('🛒 Your order', $this->waItems())
                ->line('We can suggest a similar product, or keep it for you when new stock arrives. Please reply with what you prefer. 🙏'),
            'Thank you' => $message('🙏', 'Thank you')
                ->intro('Thank you for shopping with us! We hope you love your purchase. 😊')
                ->section('💡 Need anything?', ['Installation, setup or repair: just reply here', 'Warranty help: keep this order number '.$this->number()])
                ->line('⭐ If you are happy with our service, please share a review or tell a friend.')
                ->link(url('/'), '🛍️ Shop again:'),
        ];
    }

    /** A message about this order with the order's details, opened from the admin order list. */
    public function contactMessage(): WaMessage
    {
        return WaMessage::make('📦', 'Your order · '.$this->number())
            ->toCustomer(preg_replace('/^.*\((.+)\)$/', '$1', $this->customer_name))
            ->intro('This is about your order:')
            ->section('🧾 Order details', $this->waSummary());
    }

    /** Opens WhatsApp to this customer with $message (text or a formatted WaMessage). */
    public function whatsappTo(string|WaMessage $message): string
    {
        return $message instanceof WaMessage
            ? $message->url($this->phone)
            : 'https://wa.me/91'.$this->phone.'?text='.rawurlencode($message);
    }
}
