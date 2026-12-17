<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Customer;
use App\Models\Order;
use App\Models\TeamMember;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Illuminate\View\View;

/** Owners add team members, choose the admin sections each may open, and switch access off. */
class TeamController extends Controller
{
    public function index(Request $request): View
    {
        $members = TeamMember::orderByDesc('active')->orderByRaw("role = 'owner' DESC")->orderBy('name')->get();
        $open = Order::whereIn('status', ['new', 'confirmed'])->whereNotNull('assigned_to')
            ->selectRaw('assigned_to, COUNT(*) AS total')->groupBy('assigned_to')->pluck('total', 'assigned_to');

        return view('admin.team.index', ['members' => $members, 'openWork' => $open, 'me' => TeamMember::current($request)]);
    }

    public function create(): View
    {
        return view('admin.team.form', ['member' => null, 'self' => false]);
    }

    public function store(Request $request): RedirectResponse
    {
        $member = TeamMember::create($this->validated($request, null));

        return redirect()->route('admin.team.index')->with('notice', "{$member->name} can now sign in with +91 {$member->phone} and the password you set.");
    }

    public function edit(Request $request, TeamMember $member): View
    {
        return view('admin.team.form', ['member' => $member, 'self' => $this->isSelf($request, $member)]);
    }

    public function update(Request $request, TeamMember $member): RedirectResponse
    {
        $data = $this->validated($request, $member);
        if ($this->isSelf($request, $member)) {
            // Owners cannot lock themselves out.
            $data['role'] = 'owner';
            $data['active'] = true;
        }
        $member->update($data);

        return redirect()->route('admin.team.index')->with('notice', "Saved {$member->name}.");
    }

    /** Removes the login. Their orders stay and become unassigned. */
    public function destroy(Request $request, TeamMember $member): RedirectResponse
    {
        if ($this->isSelf($request, $member)) {
            return back()->with('notice', 'You cannot remove yourself.');
        }
        $member->delete();

        return redirect()->route('admin.team.index')->with('notice', "Removed {$member->name}. Their orders are now unassigned.");
    }

    private function isSelf(Request $request, TeamMember $member): bool
    {
        return TeamMember::current($request)?->id === $member->id;
    }

    private function validated(Request $request, ?TeamMember $member): array
    {
        $request->merge([
            'phone' => Customer::normalizePhone(request_text('phone', '')) ?? request_text('phone', ''),
            'email' => mb_strtolower(trim(request_text('email', ''))) ?: null,
            'sections' => array_values(array_filter((array) $request->input('sections', []), 'is_string')),
        ]);

        $data = $request->validate([
            'name' => ['required', 'string', 'min:2', 'max:100'],
            'phone' => ['required', 'regex:/^[6-9]\d{9}$/', Rule::unique('team_members', 'phone')->ignore($member?->id)],
            'email' => ['nullable', 'email', 'max:150', Rule::unique('team_members', 'email')->ignore($member?->id)],
            'password' => [$member ? 'nullable' : 'required', 'string', 'min:8', 'max:100'],
            'role' => ['required', Rule::in(array_keys(TeamMember::ROLES))],
            'sections' => ['array'],
            'sections.*' => [Rule::in(array_keys(TeamMember::SECTIONS))],
            'orders_scope' => ['required', Rule::in(array_keys(TeamMember::ORDER_SCOPES))],
        ], [
            'phone.regex' => 'Enter a 10-digit Indian mobile number.',
            'phone.unique' => 'Another team member already uses this mobile number.',
            'email.unique' => 'Another team member already uses this email.',
            'password.required' => 'Set a password they will sign in with.',
            'password.min' => 'Use at least 8 characters for the password.',
        ]);

        $saved = [
            'name' => trim($data['name']),
            'phone' => $data['phone'],
            'email' => $data['email'],
            'role' => $data['role'],
            'sections' => array_values(array_intersect(array_keys(TeamMember::SECTIONS), $data['sections'])),
            'orders_scope' => $data['orders_scope'],
            'active' => $request->boolean('active'),
        ];
        if (($data['password'] ?? '') !== '') {
            $saved['password'] = $data['password'];
        }

        return $saved;
    }
}
