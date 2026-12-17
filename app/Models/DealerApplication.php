<?php

namespace App\Models;

use App\Support\WaMessage;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Storage;

/** A shop that asked to become a dealer, from /dealer-registration. Reviewed in admin. */
class DealerApplication extends Model
{
    public const STATUSES = ['new', 'approved', 'rejected'];

    /** Badge colours in admin. */
    public const STATUS_STYLES = [
        'new' => 'bg-signal text-ink',
        'approved' => 'bg-wa text-white',
        'rejected' => 'bg-line text-muted',
    ];

    public const CATEGORIES = [
        'cctv' => 'Security Accessories',
        'mobile' => 'Mobile Accessories',
        'computer' => 'Computer Accessories',
    ];

    public const VOLUMES = ['Under ₹50k / month', '₹50k – ₹2L / month', '₹2L – ₹5L / month', 'Above ₹5L / month'];

    public const BUSINESS_TYPES = ['Retailer', 'Wholesaler / Distributor', 'CCTV Installer / System Integrator', 'Mobile Shop', 'Computer Shop', 'Other'];

    /** The uploads an application can carry: field => label. */
    public const DOCUMENTS = [
        'gst_doc' => 'GST Certificate / Shop License',
        'shop_photo' => 'Shop Photo (front)',
    ];

    public const DOCUMENT_DISK = 'local';

    protected $guarded = ['id'];

    protected function casts(): array
    {
        return ['categories' => 'array'];
    }

    public function number(): string
    {
        return 'DLR'.str_pad((string) $this->id, 4, '0', STR_PAD_LEFT);
    }

    /** "Security Accessories (₹50k – ₹2L / month)" for each chosen category. */
    public function categoryLines(): array
    {
        return array_map(
            fn ($item) => (self::CATEGORIES[$item['key']] ?? $item['key']).(! empty($item['volume']) ? " ({$item['volume']})" : ''),
            $this->categories ?? [],
        );
    }

    public function isApproved(): bool
    {
        return $this->status === 'approved';
    }

    public function hasDocument(string $field): bool
    {
        return isset(self::DOCUMENTS[$field]) && $this->{$field} && Storage::disk(self::DOCUMENT_DISK)->exists($this->{$field});
    }

    /** A formatted message to this dealer about their application, worded for its status. */
    public function statusMessage(bool $hasAccount = true): WaMessage
    {
        $details = ['Application no.' => $this->number(), 'Business' => $this->business_name, 'City' => $this->city];
        $message = WaMessage::make('🤝', 'Dealer application · '.$this->number())->toCustomer($this->owner_name);

        return match ($this->status) {
            'approved' => $message
                ->intro('Congratulations! 🎉 Your dealer application is *approved*.')
                ->section('🧾 Application', $details)
                ->section('🔑 Open your dealer panel', $hasAccount
                    ? ['Log in with your mobile number '.$this->mobile, 'See dealer prices and place bulk orders']
                    : ['Create your login with this mobile number: '.$this->mobile, 'Then see dealer prices and place bulk orders'])
                ->link($hasAccount ? route('login') : url('/login?tab=register'), '👉'),
            'rejected' => $message
                ->intro('Thank you for applying. We are not able to approve your dealer application right now.')
                ->section('🧾 Application', $details)
                ->line('You can still buy at our store prices, and you are welcome to apply again later. Reply here if you have any questions.'),
            default => $message
                ->intro('Thank you for applying to become our dealer. We have your application and are checking it.')
                ->section('🧾 Application', [...$details, 'Categories' => implode(', ', $this->categoryLines())])
                ->line('We will call you soon with the dealer price list and next steps.'),
        };
    }

    /** Opens WhatsApp to the dealer with $message (text or a formatted WaMessage). */
    public function whatsappTo(string|WaMessage $message): string
    {
        $phone = $this->whatsapp ?: $this->mobile;

        return $message instanceof WaMessage ? $message->url($phone) : 'https://wa.me/91'.$phone.'?text='.rawurlencode($message);
    }
}
