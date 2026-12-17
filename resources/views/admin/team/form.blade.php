@extends('layouts.admin')

@use('App\Models\TeamMember')

@section('title', $member ? $member->name : 'Add team member')
@section('eyebrow', 'Team & access')
@section('heading', $member ? $member->name : 'Add team member')
@section('actions')
    <a href="{{ route('admin.team.index') }}" class="btn btn-ghost">← Team</a>
@endsection

@php
    $box = 'rounded-xl border border-line bg-white p-5 sm:p-6';
    $sections = old('sections', $member?->sections ?? ['orders']);
    $sections = is_array($sections) ? $sections : [];
    $role = old('role', $member?->role ?? 'staff');
    $scope = old('orders_scope', $member?->orders_scope ?? 'all');
    $active = (bool) old('active', $member?->active ?? true);
@endphp

@section('content')
    @if ($errors->any())
        <div role="alert" class="mb-5 rounded-lg border border-rec/30 bg-rec/5 px-4 py-3 text-sm">
            <p class="font-bold text-rec">Please fix these:</p>
            <ul class="mt-1 list-disc pl-5">
                @foreach ($errors->all() as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        </div>
    @endif

    <form method="POST" action="{{ $member ? route('admin.team.update', $member) : route('admin.team.store') }}"
        x-data="{ role: @js($role), orders: @js(in_array('orders', $sections, true)) }" class="grid items-start gap-6 lg:grid-cols-[1fr_1.3fr]">
        @csrf
        @if ($member)
            @method('PUT')
        @endif

        <fieldset class="{{ $box }} space-y-4">
            <legend class="eyebrow px-1 text-muted">Login details</legend>
            <label class="block">
                <span class="mb-1.5 block font-semibold">Name</span>
                <input name="name" required maxlength="100" value="{{ old('name', $member?->name) }}" class="field">
            </label>
            <label class="block">
                <span class="mb-1.5 block font-semibold">Mobile number <span class="font-normal text-muted">(they sign in with this)</span></span>
                <input name="phone" required inputmode="tel" value="{{ old('phone', $member?->phone) }}" placeholder="98765 43210" class="field font-mono">
            </label>
            <label class="block">
                <span class="mb-1.5 block font-semibold">Email <span class="font-normal text-muted">(optional)</span></span>
                <input name="email" type="email" maxlength="150" value="{{ old('email', $member?->email) }}" class="field">
            </label>
            <label class="block">
                <span class="mb-1.5 block font-semibold">{{ $member ? 'New password' : 'Password' }}</span>
                <input name="password" type="password" autocomplete="new-password" minlength="8" @unless ($member) required @endunless class="field">
                <span class="mt-1 block text-xs text-muted">{{ $member ? 'Leave empty to keep their current password.' : 'At least 8 characters. Tell them in person or on WhatsApp.' }}</span>
            </label>

            @if ($self)
                <input type="hidden" name="role" value="owner">
                <input type="hidden" name="active" value="1">
                <p class="rounded-lg bg-paper px-3 py-2 text-sm">This is you. You stay an owner with access switched on, so you cannot lock yourself out.</p>
            @else
                <label class="flex items-start gap-3 rounded-lg border border-line p-3">
                    <input type="checkbox" name="active" value="1" @checked($active) class="mt-1 h-4 w-4 accent-[#071b3f]">
                    <span>
                        <span class="block font-semibold">Access switched on</span>
                        <span class="block text-sm text-muted">Untick to stop them signing in. Nothing is deleted.</span>
                    </span>
                </label>
            @endif
        </fieldset>

        <div class="space-y-6">
            @unless ($self)
                <fieldset class="{{ $box }}">
                    <legend class="eyebrow px-1 text-muted">Role</legend>
                    <div class="grid gap-3 sm:grid-cols-2">
                        @foreach (TeamMember::ROLES as $value => $label)
                            <label class="flex cursor-pointer items-start gap-3 rounded-lg border-[1.5px] p-3"
                                :class="role === @js($value) ? 'border-ink bg-paper' : 'border-line'">
                                <input type="radio" name="role" value="{{ $value }}" x-model="role" @checked($role === $value) class="mt-1 accent-[#071b3f]">
                                <span>
                                    <span class="block font-semibold">{{ $label }}</span>
                                    <span class="block text-sm text-muted">{{ $value === 'owner' ? 'Opens every section and can manage the team.' : 'Opens only the sections ticked below.' }}</span>
                                </span>
                            </label>
                        @endforeach
                    </div>
                </fieldset>
            @endunless

            <fieldset class="{{ $box }}" x-show="role !== 'owner'">
                <legend class="eyebrow px-1 text-muted">What they can open</legend>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach (TeamMember::SECTIONS as $key => [$label, $text])
                        <label class="flex cursor-pointer items-start gap-3 rounded-lg border border-line p-3 hover:border-ink">
                            <input type="checkbox" name="sections[]" value="{{ $key }}" @checked(in_array($key, $sections, true))
                                @if ($key === 'orders') x-model="orders" @endif class="mt-1 h-4 w-4 accent-[#071b3f]">
                            <span>
                                <span class="block font-semibold">{{ $label }}</span>
                                <span class="block text-sm text-muted">{{ $text }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>

                <div x-show="orders" class="mt-4 border-t border-line pt-4">
                    <p class="font-semibold">Which orders?</p>
                    <div class="mt-2 grid gap-2 sm:grid-cols-2">
                        @foreach (TeamMember::ORDER_SCOPES as $value => $label)
                            <label class="flex cursor-pointer items-center gap-3 rounded-lg border border-line p-3">
                                <input type="radio" name="orders_scope" value="{{ $value }}" @checked($scope === $value) class="accent-[#071b3f]">
                                <span class="text-sm font-semibold">{{ $label }}</span>
                            </label>
                        @endforeach
                    </div>
                    <p class="mt-2 text-sm text-muted">With "only assigned", they see just the orders you give them, like a delivery or installation route.</p>
                </div>
            </fieldset>

            <div class="flex flex-wrap gap-3">
                <button type="submit" class="btn btn-ink">{{ $member ? 'Save changes' : 'Add team member' }}</button>
                <a href="{{ route('admin.team.index') }}" class="btn btn-ghost">Cancel</a>
            </div>
        </div>
    </form>

    @if ($member && ! $self)
        <form method="POST" action="{{ route('admin.team.destroy', $member) }}" class="mt-8 border-t border-line pt-6"
            onsubmit="return confirm(@js('Remove '.$member->name.'? Their login is deleted and their orders become unassigned.'))">
            @csrf
            @method('DELETE')
            <button type="submit" class="text-sm font-semibold text-rec hover:underline">Remove this team member</button>
        </form>
    @endif
@endsection
