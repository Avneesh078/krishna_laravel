@extends('layouts.admin')

@section('title', 'Dealers')
@section('heading', 'Dealer applications')

@use('App\Models\DealerApplication')

@php
    $tabHref = function ($value) use ($q) {
        $query = http_build_query(array_filter(['status' => $value, 'q' => $q]));

        return $query ? "/admin/dealers?{$query}" : '/admin/dealers';
    };
    $tabs = array_merge(
        [['label' => 'All', 'value' => null, 'count' => array_sum($counts)]],
        array_map(fn ($value) => ['label' => $value, 'value' => $value, 'count' => $counts[$value]], DealerApplication::STATUSES),
    );
@endphp

@section('actions')
    <a href="/dealer-registration" target="_blank" class="btn btn-ghost">Open the form ↗</a>
@endsection

@section('content')
    <form action="/admin/dealers" role="search" class="flex flex-col gap-2 sm:flex-row sm:items-end">
        @if ($status)
            <input type="hidden" name="status" value="{{ $status }}">
        @endif
        <label class="block flex-1 sm:max-w-sm">
            <span class="mb-1 block text-sm font-semibold">Search</span>
            <input name="q" type="search" value="{{ $q }}" placeholder="Shop, owner, city, mobile or DLR no." class="field">
        </label>
        <div class="flex gap-2">
            <button type="submit" class="btn btn-ink shrink-0">Search</button>
            @if ($q !== '')
                <a href="{{ $status ? '/admin/dealers?status='.$status : '/admin/dealers' }}" class="btn btn-ghost shrink-0">Clear</a>
            @endif
        </div>
    </form>

    <nav aria-label="Filter by status" class="mt-4 flex gap-2 overflow-x-auto pb-1">
        @foreach ($tabs as $tab)
            <a href="{{ $tabHref($tab['value']) }}" @if ($tab['value'] === $status) aria-current="page" @endif
                class="min-h-10 shrink-0 rounded-lg border-[1.5px] px-3.5 py-2 text-sm font-semibold capitalize {{ $tab['value'] === $status ? 'border-ink bg-ink text-white' : 'border-line bg-white' }}">
                {{ $tab['label'] }} <span class="font-mono opacity-70">{{ $tab['count'] }}</span>
            </a>
        @endforeach
    </nav>

    @if ($applications->isEmpty())
        <p class="mt-6 rounded-xl border border-dashed border-line bg-white p-10 text-center text-muted">
            {{ $q !== '' ? 'No applications match this search.' : 'No dealer applications here yet.' }}
        </p>
    @else
        <ul class="mt-4 space-y-3">
            @foreach ($applications as $application)
                <li>
                    <a href="{{ route('admin.dealers.show', $application) }}" class="block rounded-xl border border-line bg-white p-5 transition-colors hover:border-ink">
                        <div class="flex flex-wrap items-start justify-between gap-3">
                            <div>
                                <p class="flex flex-wrap items-center gap-2">
                                    <span class="font-mono font-semibold">{{ $application->number() }}</span>
                                    <span class="eyebrow rounded px-1.5 py-0.5 !text-[0.65rem] {{ DealerApplication::STATUS_STYLES[$application->status] ?? 'bg-line' }}">{{ $application->status }}</span>
                                </p>
                                <p class="mt-1.5 text-lg font-bold">{{ $application->business_name }}</p>
                                <p class="text-sm text-muted">{{ $application->owner_name }} · {{ $application->business_type }} · {{ $application->city }}</p>
                            </div>
                            <div class="text-right text-sm">
                                <p class="font-mono">{{ $application->mobile }}</p>
                                <p class="text-muted">{{ $application->created_at->timezone('Asia/Kolkata')->format('j M Y, g:i a') }}</p>
                            </div>
                        </div>
                        <p class="mt-3 flex flex-wrap gap-1.5">
                            @foreach ($application->categoryLines() as $line)
                                <span class="rounded-md bg-paper px-2 py-0.5 text-xs font-semibold">{{ $line }}</span>
                            @endforeach
                        </p>
                    </a>
                </li>
            @endforeach
        </ul>
        @include('admin.partials.pager', ['page' => $applications])
    @endif
@endsection
