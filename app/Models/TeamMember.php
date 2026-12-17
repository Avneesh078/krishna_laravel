<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Http\Request;

/**
 * Someone who works in the admin panel. The owner adds team members and ticks the admin
 * sections each one may open; an owner can open everything, including the Team page.
 * Signing in with the shop password (ADMIN_PASSWORD) also counts as the owner.
 */
class TeamMember extends Model
{
    /** Admin sections a team member can be given, in sidebar order: key => [label, what it allows]. */
    public const SECTIONS = [
        'dashboard' => ['Dashboard & sales', 'Sales figures, best sellers and recent orders'],
        'orders' => ['Orders', 'See orders, change status, add notes, print receipts'],
        'invoices' => ['Invoices', 'Make, edit and cancel tax invoices'],
        'products' => ['Products & stock', 'Add and edit products, prices, stock and photos'],
        'categories' => ['Categories', 'Add, rename and remove categories'],
        'dealers' => ['Dealer applications', 'Review dealer applications and documents'],
    ];

    public const ROLES = ['staff' => 'Team member', 'owner' => 'Owner (full access)'];

    /** all: every order; assigned: only orders the owner assigned to them. */
    public const ORDER_SCOPES = ['all' => 'All orders', 'assigned' => 'Only orders assigned to them'];

    protected $guarded = ['id'];

    protected $hidden = ['password'];

    protected function casts(): array
    {
        return [
            'password' => 'hashed',
            'sections' => 'array',
            'active' => 'boolean',
            'last_login_at' => 'datetime',
        ];
    }

    /** The owner signed in with the shop password: not saved, never shown in the team list. */
    public static function shopOwner(): self
    {
        $owner = new self(['name' => 'Owner', 'role' => 'owner', 'sections' => array_keys(self::SECTIONS), 'orders_scope' => 'all', 'active' => true]);
        $owner->id = 0;

        return $owner;
    }

    /** Who is signed in to admin on this request, or null. Inactive or removed members count as signed out. */
    public static function current(Request $request): ?self
    {
        if ($request->attributes->has('teamMember')) {
            return $request->attributes->get('teamMember');
        }
        $session = $request->session();
        $member = match (true) {
            $session->get('admin') === true => self::shopOwner(),
            is_int($session->get('admin_member')) => self::where('active', true)->find($session->get('admin_member')),
            default => null,
        };
        $request->attributes->set('teamMember', $member);

        return $member;
    }

    public function isOwner(): bool
    {
        return $this->role === 'owner';
    }

    /** Whether this person may open a section; 'team' (managing the team) is for owners only. */
    public function allows(string $section): bool
    {
        if ($this->isOwner()) {
            return true;
        }

        return $section !== 'team' && in_array($section, $this->sections ?? [], true);
    }

    /** Sees only the orders assigned to them. */
    public function onlyAssignedOrders(): bool
    {
        return ! $this->isOwner() && $this->orders_scope === 'assigned';
    }

    /** The first admin page this person may open. */
    public function homeUrl(): string
    {
        foreach (['dashboard' => '/admin', 'orders' => '/admin/orders', 'invoices' => '/admin/invoices', 'products' => '/admin/products',
            'categories' => '/admin/categories', 'dealers' => '/admin/dealers'] as $section => $url) {
            if ($this->allows($section)) {
                return $url;
            }
        }

        return '/admin/welcome';
    }

    /** Section labels this person can open, for lists. */
    public function sectionLabels(): array
    {
        return $this->isOwner()
            ? ['Everything']
            : array_values(array_map(fn ($key) => self::SECTIONS[$key][0], array_intersect(array_keys(self::SECTIONS), $this->sections ?? [])));
    }

    public function initials(): string
    {
        return mb_strtoupper(mb_substr($this->name, 0, 1));
    }
}
