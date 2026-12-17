<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\TeamMember;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\Concerns\MakesStoreData;
use Tests\TestCase;

class TeamTest extends TestCase
{
    use MakesStoreData;
    use RefreshDatabase;

    private function owner(): static
    {
        return $this->withSession(['admin' => true, 'admin_member' => null]);
    }

    private function member(array $fields = []): TeamMember
    {
        return TeamMember::create(array_merge([
            'name' => 'Ramesh',
            'phone' => '9811111111',
            'password' => 'ramesh-pass',
            'role' => 'staff',
            'sections' => ['orders'],
            'orders_scope' => 'all',
            'active' => true,
        ], $fields));
    }

    private function as(TeamMember $member): static
    {
        return $this->withSession(['admin' => null, 'admin_member' => $member->id]);
    }

    public function test_owner_adds_a_team_member_who_signs_in_with_mobile(): void
    {
        $this->owner()->get('/admin/team')->assertOk()->assertSee('No team members yet');
        $this->owner()->get('/admin/team/new')->assertOk();

        $this->owner()->post('/admin/team', [
            'name' => 'Ramesh Patel', 'phone' => '+91 98111 11111', 'email' => 'Ramesh@Example.com', 'password' => 'ramesh-pass',
            'role' => 'staff', 'sections' => ['orders', 'products'], 'orders_scope' => 'assigned', 'active' => '1',
        ])->assertRedirect('/admin/team');

        $member = TeamMember::sole();
        $this->assertSame('9811111111', $member->phone);
        $this->assertSame('ramesh@example.com', $member->email);
        $this->assertSame(['orders', 'products'], $member->sections);
        $this->assertTrue($member->onlyAssignedOrders());
        $this->owner()->get('/admin/team')->assertSee('Ramesh Patel')->assertSee('Only their assigned orders');

        // Signs in with mobile or email; lands on the first section they may open (no dashboard).
        $this->post('/admin/login', ['login' => '98111 11111', 'password' => 'wrong-pass'])->assertSessionHasErrors('password');
        $this->post('/admin/login', ['login' => '9811111111', 'password' => 'ramesh-pass'])->assertRedirect('/admin/orders');
        $this->assertNotNull($member->fresh()->last_login_at);
        $this->post('/admin/logout');
        $this->post('/admin/login', ['login' => 'RAMESH@example.com', 'password' => 'ramesh-pass'])->assertRedirect('/admin/orders');

        // The shop password still signs the owner in.
        $this->post('/admin/logout');
        $this->post('/admin/login', ['login' => '', 'password' => 'test-password'])->assertRedirect('/admin');
    }

    public function test_members_open_only_their_sections(): void
    {
        $member = $this->member(['sections' => ['orders', 'products']]);
        $this->product();

        $this->as($member)->get('/admin/orders')->assertOk()->assertSee('Products')->assertDontSee('Invoices')->assertDontSee('Team &amp; access', false);
        $this->as($member)->get('/admin/products')->assertOk();
        foreach (['/admin', '/admin/invoices', '/admin/invoices/new', '/admin/categories', '/admin/dealers', '/admin/team', '/admin/team/new'] as $url) {
            $this->as($member)->get($url)->assertRedirect('/admin/orders');
        }
        $this->as($member)->post('/admin/categories', ['label' => 'Hack'])->assertRedirect('/admin/orders');
        $this->as($member)->post('/admin/team', ['name' => 'Me again'])->assertRedirect('/admin/orders');
        $this->assertSame(1, TeamMember::count());

        // Nothing given yet: a welcome page explains.
        $empty = $this->member(['phone' => '9822222222', 'sections' => []]);
        $this->post('/admin/login', ['login' => '9822222222', 'password' => 'ramesh-pass'])->assertRedirect('/admin/welcome');
        $this->as($empty)->get('/admin/welcome')->assertOk()->assertSee('no section is open for you yet');
        $this->as($empty)->get('/admin/orders')->assertRedirect('/admin/welcome');
    }

    public function test_changes_apply_at_once_and_switched_off_members_are_signed_out(): void
    {
        $member = $this->member();
        $this->as($member)->get('/admin/orders')->assertOk();

        $member->update(['sections' => ['products']]);
        $this->as($member)->get('/admin/orders')->assertRedirect('/admin/products');

        $member->update(['active' => false]);
        $this->as($member)->get('/admin/products')->assertRedirect('/admin/login');
        $this->post('/admin/login', ['login' => '9811111111', 'password' => 'ramesh-pass'])->assertSessionHasErrors('password');

        $member->delete();
        $this->as($member)->get('/admin/products')->assertRedirect('/admin/login');
    }

    public function test_owner_assigns_orders_and_members_limited_to_assigned_see_only_theirs(): void
    {
        $ramesh = $this->member(['orders_scope' => 'assigned']);
        $suresh = $this->member(['name' => 'Suresh', 'phone' => '9833333333']);
        $mine = $this->order(['customer_name' => 'Mine Customer']);
        $other = $this->order(['customer_name' => 'Other Customer']);

        // Owner assigns.
        $this->owner()->get("/admin/orders/{$mine->id}")->assertOk()->assertSee('Assigned to')->assertSee('Suresh');
        $this->owner()->post("/admin/orders/{$mine->id}/assign", ['assigned_to' => (string) $ramesh->id])->assertSessionHas('notice');
        $this->assertSame($ramesh->id, $mine->fresh()->assigned_to);
        $this->owner()->get('/admin/orders')->assertSee('→ Ramesh');
        $this->owner()->get('/admin/orders?assigned='.$ramesh->id)->assertSee('Mine Customer')->assertDontSee('Other Customer');
        $this->owner()->get('/admin/orders?assigned=none')->assertSee('Other Customer')->assertDontSee('Mine Customer');

        // Ramesh sees only his order; the other one is "not found".
        $this->as($ramesh)->get('/admin/orders')->assertOk()->assertSee('Mine Customer')->assertDontSee('Other Customer');
        $this->as($ramesh)->get("/admin/orders/{$mine->id}")->assertOk()->assertDontSee('Give this order to a team member');
        $this->as($ramesh)->get("/admin/orders/{$other->id}")->assertNotFound();
        $this->as($ramesh)->get("/admin/orders/{$other->id}/receipt")->assertNotFound();
        $this->as($ramesh)->post("/admin/orders/{$other->id}/status", ['status' => 'cancelled'])->assertNotFound();
        $this->as($ramesh)->post("/admin/orders/{$other->id}/note", ['admin_note' => 'x'])->assertNotFound();
        $this->assertSame('new', $other->fresh()->status);
        $this->as($ramesh)->post("/admin/orders/{$mine->id}/status", ['status' => 'confirmed'])->assertSessionHas('notice');
        $this->assertSame('confirmed', $mine->fresh()->status);
        $csv = $this->as($ramesh)->get('/admin/orders/export')->streamedContent();
        $this->assertStringContainsString('Mine Customer', $csv);
        $this->assertStringNotContainsString('Other Customer', $csv);

        // Suresh sees all orders but cannot assign: that is for owners.
        $this->as($suresh)->get("/admin/orders/{$other->id}")->assertOk();
        $this->as($suresh)->post("/admin/orders/{$other->id}/assign", ['assigned_to' => (string) $suresh->id])->assertRedirect('/admin/orders');
        $this->assertNull($other->fresh()->assigned_to);

        // Only switched-on members with Orders can be given work.
        $off = $this->member(['name' => 'Off', 'phone' => '9844444444', 'active' => false]);
        $noOrders = $this->member(['name' => 'Stock', 'phone' => '9855555555', 'sections' => ['products']]);
        foreach ([$off->id, $noOrders->id, 999, 'abc'] as $bad) {
            $this->owner()->post("/admin/orders/{$other->id}/assign", ['assigned_to' => (string) $bad]);
            $this->assertNull($other->fresh()->assigned_to);
        }
        $this->owner()->post("/admin/orders/{$mine->id}/assign", ['assigned_to' => '']);
        $this->assertNull($mine->fresh()->assigned_to);

        // Removing a member keeps their orders, unassigned.
        $this->owner()->post("/admin/orders/{$mine->id}/assign", ['assigned_to' => (string) $ramesh->id]);
        $this->owner()->delete("/admin/team/{$ramesh->id}")->assertRedirect('/admin/team');
        $this->assertNull($mine->fresh()->assigned_to);
        $this->assertSame(2, Order::count());
    }

    public function test_owners_cannot_lock_themselves_out(): void
    {
        $boss = $this->member(['name' => 'Boss', 'role' => 'owner', 'sections' => []]);
        $this->as($boss)->get('/admin')->assertOk();
        $this->as($boss)->get("/admin/team/{$boss->id}")->assertOk()->assertSee('This is you');

        $this->as($boss)->put("/admin/team/{$boss->id}", [
            'name' => 'Boss', 'phone' => '9811111111', 'role' => 'staff', 'sections' => [], 'orders_scope' => 'all',
        ])->assertRedirect('/admin/team');
        $boss->refresh();
        $this->assertTrue($boss->isOwner());
        $this->assertTrue($boss->active);
        $this->as($boss)->delete("/admin/team/{$boss->id}")->assertSessionHas('notice');
        $this->assertTrue($boss->exists());
    }

    public function test_team_form_rejects_bad_and_tampered_input(): void
    {
        $this->member();
        $this->owner()->post('/admin/team', [
            'name' => 'Dup', 'phone' => '9811111111', 'password' => 'short', 'role' => 'admin', 'sections' => ['orders', 'hacking'], 'orders_scope' => 'x',
        ])->assertSessionHasErrors(['phone', 'password', 'role', 'sections.1', 'orders_scope']);
        $this->owner()->post('/admin/team', ['name' => ['x'], 'phone' => ['1'], 'email' => ['a'], 'sections' => 'orders', 'password' => ['p']])
            ->assertSessionHasErrors(['name', 'phone']);
        $this->post('/admin/login', ['login' => ['x'], 'password' => ['y']])->assertSessionHasErrors('password');
        $this->assertSame(1, TeamMember::count());

        // Editing keeps the password when the box is empty.
        $member = TeamMember::sole();
        $this->owner()->put("/admin/team/{$member->id}", [
            'name' => 'Ramesh K', 'phone' => '9811111111', 'password' => '', 'role' => 'staff', 'sections' => ['invoices'], 'orders_scope' => 'all',
        ])->assertRedirect('/admin/team');
        $this->assertSame('Ramesh K', $member->fresh()->name);
        $this->assertFalse($member->fresh()->active);
        $this->post('/admin/login', ['login' => '9811111111', 'password' => 'ramesh-pass'])->assertSessionHasErrors('password');
        $member->fresh()->update(['active' => true]);
        $this->post('/admin/login', ['login' => '9811111111', 'password' => 'ramesh-pass'])->assertRedirect('/admin/invoices');
    }
}
