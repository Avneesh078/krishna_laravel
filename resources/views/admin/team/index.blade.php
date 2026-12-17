@extends('layouts.admin')

@section('title', 'Team')
@section('heading', 'Team & access')

@use('App\Models\TeamMember')

@section('actions')
    <a href="{{ route('admin.team.create') }}" class="btn btn-signal"><x-icon name="plus" :size="18" /> Add team member</a>
@endsection

@section('content')
    <p class="max-w-3xl text-muted">
        Each team member signs in at <span class="font-mono text-ink">/admin</span> with their own mobile number and password, and sees only the sections you tick.
        Assign orders to them from an order's page. Switching someone off signs them out straight away.
    </p>

    @if ($members->isEmpty())
        <div class="mt-6 rounded-xl border border-dashed border-line bg-white p-10 text-center">
            <p class="text-lg font-bold">No team members yet</p>
            <p class="mt-1 text-muted">Right now only you (the owner, with the shop password) can open admin.</p>
            <a href="{{ route('admin.team.create') }}" class="btn btn-ink mt-4">Add your first team member</a>
        </div>
    @else
        <ul class="mt-6 grid gap-3 md:grid-cols-2">
            @foreach ($members as $member)
                <li>
                    <a href="{{ route('admin.team.edit', $member) }}"
                        class="flex h-full flex-col rounded-xl border border-line bg-white p-5 transition-colors hover:border-ink {{ $member->active ? '' : 'opacity-60' }}">
                        <div class="flex items-start gap-3">
                            <span class="grid h-11 w-11 shrink-0 place-items-center rounded-full bg-ink text-lg font-bold text-signal">{{ $member->initials() }}</span>
                            <div class="min-w-0 flex-1">
                                <p class="flex flex-wrap items-center gap-2">
                                    <span class="text-lg font-bold">{{ $member->name }}</span>
                                    @if ($member->isOwner())
                                        <span class="eyebrow rounded bg-signal px-1.5 py-0.5 !text-[0.65rem]">Owner</span>
                                    @endif
                                    @unless ($member->active)
                                        <span class="eyebrow rounded bg-line px-1.5 py-0.5 !text-[0.65rem] text-muted">Switched off</span>
                                    @endunless
                                    @if ($me?->id === $member->id)
                                        <span class="eyebrow rounded bg-ink/10 px-1.5 py-0.5 !text-[0.65rem]">You</span>
                                    @endif
                                </p>
                                <p class="font-mono text-sm text-muted">+91 {{ $member->phone }}</p>
                            </div>
                            @if ($openWork[$member->id] ?? 0)
                                <span class="shrink-0 rounded-lg bg-paper px-2.5 py-1 text-center text-xs font-semibold">
                                    <span class="block font-mono text-lg leading-none">{{ $openWork[$member->id] }}</span> open orders
                                </span>
                            @endif
                        </div>
                        <p class="mt-4 flex flex-wrap gap-1.5">
                            @forelse ($member->sectionLabels() as $label)
                                <span class="rounded-md bg-paper px-2 py-0.5 text-xs font-semibold">{{ $label }}</span>
                            @empty
                                <span class="text-xs font-semibold text-rec">No sections yet: they can sign in but see nothing.</span>
                            @endforelse
                            @if ($member->onlyAssignedOrders() && $member->allows('orders'))
                                <span class="rounded-md bg-[#e8efff] px-2 py-0.5 text-xs font-semibold text-[#1d4ed8]">Only their assigned orders</span>
                            @endif
                        </p>
                        <p class="mt-auto pt-4 text-xs text-muted">
                            Last sign-in: {{ $member->last_login_at ? $member->last_login_at->timezone('Asia/Kolkata')->format('j M Y, g:i a') : 'never' }}
                        </p>
                    </a>
                </li>
            @endforeach
        </ul>
    @endif
@endsection
