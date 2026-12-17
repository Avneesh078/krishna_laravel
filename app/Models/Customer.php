<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Collection;
use Illuminate\Foundation\Auth\User as Authenticatable;

/** A store customer account. Their orders are the orders placed with the same mobile number. */
class Customer extends Authenticatable
{
    protected $guarded = ['id'];

    protected $hidden = ['password', 'remember_token'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'is_dealer' => 'boolean',
        ];
    }

    private DealerApplication|false|null $dealerApplication = null;

    /** Their dealer application (same mobile number): an approved one first, else the newest. */
    public function dealerApplication(): ?DealerApplication
    {
        if ($this->dealerApplication === null) {
            $this->dealerApplication = DealerApplication::where('mobile', $this->phone)
                ->orderByRaw("status = 'approved' DESC")->orderByDesc('id')->first() ?? false;
        }

        return $this->dealerApplication ?: null;
    }

    /** An approved dealer: can open the dealer panel and see dealer prices. */
    public function isDealer(): bool
    {
        return (bool) $this->dealerApplication()?->isApproved();
    }

    public function orders(): Collection
    {
        return Order::with('items')->where('phone', $this->phone)->latest('id')->get();
    }

    /** "+91 98765 43210", "098765 43210" or "9876543210" -> "9876543210"; anything else -> null. */
    public static function normalizePhone(string $value): ?string
    {
        $digits = preg_replace('/^(91|0)(?=\d{10}$)/', '', preg_replace('/\D/', '', $value));

        return preg_match('/^[6-9]\d{9}$/', $digits) ? $digits : null;
    }
}
