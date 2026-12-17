@extends('layouts.admin')

@use('App\Models\DealerApplication')

@section('title', 'Dealer '.$application->number())
@section('eyebrow', 'Dealer application')
@section('heading', $application->number())
@section('actions')
    <a href="/admin/dealers" class="btn btn-ghost">← All applications</a>
@endsection

@section('content')
    <div class="grid items-start gap-6 lg:grid-cols-[1.4fr_1fr]">
        <section class="rounded-xl border border-line bg-white p-5 sm:p-6">
            <div class="flex flex-wrap items-start justify-between gap-3">
                <div>
                    <span class="eyebrow rounded px-1.5 py-0.5 !text-[0.7rem] {{ DealerApplication::STATUS_STYLES[$application->status] ?? 'bg-line' }}">{{ $application->status }}</span>
                    <h2 class="mt-2 text-2xl font-bold">{{ $application->business_name }}</h2>
                    <p class="text-sm text-muted">Sent {{ $application->created_at->timezone('Asia/Kolkata')->format('j M Y, g:i a') }}</p>
                </div>
                <div class="flex flex-wrap gap-2">
                    <a href="tel:+91{{ $application->mobile }}" class="btn btn-ghost"><x-icon name="phone" :size="16" /> Call</a>
                    <a href="{{ $application->whatsappTo($application->statusMessage((bool) $account)) }}" target="_blank" rel="noreferrer" class="btn btn-wa"><x-icon name="whatsapp" :size="16" /> WhatsApp</a>
                </div>
            </div>

            <dl class="mt-6 grid gap-x-6 gap-y-4 text-sm sm:grid-cols-2">
                @foreach ([
                    'Owner' => $application->owner_name,
                    'Business type' => $application->business_type,
                    'GST number' => $application->gstin ?: '—',
                    'Mobile' => $application->mobile,
                    'WhatsApp' => $application->whatsapp ?: 'Same as mobile',
                    'Email' => $application->email,
                    'City' => $application->city,
                ] as $label => $value)
                    <div>
                        <dt class="text-muted">{{ $label }}</dt>
                        <dd class="mt-0.5 font-semibold {{ preg_match('/^[0-9A-Z]{10,15}$/', $value) ? 'font-mono' : '' }}">{{ $value }}</dd>
                    </div>
                @endforeach
                <div class="sm:col-span-2">
                    <dt class="text-muted">Shop address</dt>
                    <dd class="mt-0.5 whitespace-pre-line font-semibold">{{ $application->address }}</dd>
                </div>
                <div class="sm:col-span-2">
                    <dt class="text-muted">Categories and monthly volume</dt>
                    <dd class="mt-1.5 flex flex-wrap gap-1.5">
                        @foreach ($application->categoryLines() as $line)
                            <span class="rounded-md bg-paper px-2 py-1 text-xs font-semibold">{{ $line }}</span>
                        @endforeach
                    </dd>
                </div>
            </dl>

            <h3 class="mt-7 border-t border-line pt-5 font-bold">Documents</h3>
            <ul class="mt-3 grid gap-3 sm:grid-cols-2">
                @foreach (DealerApplication::DOCUMENTS as $field => $label)
                    <li class="rounded-lg border border-line p-3 text-sm">
                        <p class="font-semibold">{{ $label }}</p>
                        @if ($application->hasDocument($field))
                            <a href="{{ route('admin.dealers.document', [$application, $field]) }}" class="mt-1 inline-flex items-center gap-1 font-semibold text-ink-3 underline">Download</a>
                        @else
                            <p class="mt-1 text-muted">Not attached</p>
                        @endif
                    </li>
                @endforeach
            </ul>
        </section>

        <form method="POST" action="{{ route('admin.dealers.update', $application) }}" class="rounded-xl border border-line bg-white p-5 sm:p-6">
            @csrf
            <h2 class="font-bold">Decision</h2>
            @if (session('saved'))
                <p role="status" class="mt-2 text-sm font-semibold text-wa">{{ session('saved') }}</p>
            @endif
            <fieldset class="mt-4 grid grid-cols-3 gap-2">
                <legend class="sr-only">Status</legend>
                @foreach (DealerApplication::STATUSES as $value)
                    <label class="cursor-pointer">
                        <input type="radio" name="status" value="{{ $value }}" @checked($application->status === $value) class="peer sr-only">
                        <span class="flex min-h-11 items-center justify-center rounded-lg border-[1.5px] border-line text-sm font-semibold capitalize peer-checked:border-ink peer-checked:bg-ink peer-checked:text-white peer-focus-visible:ring-2 peer-focus-visible:ring-signal">{{ $value }}</span>
                    </label>
                @endforeach
            </fieldset>
            @error('status')<p class="mt-1 text-xs font-semibold text-rec">{{ $message }}</p>@enderror
            <label class="mt-4 block">
                <span class="mb-1 block text-sm font-semibold">Note <span class="font-normal text-muted">(only you see this)</span></span>
                <textarea name="admin_note" rows="4" maxlength="2000" placeholder="e.g. Called on 16 Dec, sending price list" class="field">{{ old('admin_note', $application->admin_note) }}</textarea>
            </label>
            @error('admin_note')<p class="mt-1 text-xs font-semibold text-rec">{{ $message }}</p>@enderror
            <button type="submit" class="btn btn-ink mt-4 w-full">Save</button>

            <div class="mt-5 border-t border-line pt-4 text-sm">
                <p class="font-semibold">Dealer panel login</p>
                @if ($account)
                    <p class="mt-1 text-muted">Has a store account ({{ $account->name }}, +91 {{ $account->phone }}).
                        {{ $application->isApproved() ? 'They can open the dealer panel now.' : 'The dealer panel opens for them once you approve.' }}</p>
                @else
                    <p class="mt-1 text-muted">No store account with +91 {{ $application->mobile }} yet. Once approved, they register at the store login with this mobile number and the dealer panel opens.</p>
                    @if ($application->isApproved())
                        <a href="{{ $application->whatsappTo($application->statusMessage(false)) }}"
                            target="_blank" rel="noreferrer" class="btn btn-wa mt-3 w-full text-sm"><x-icon name="whatsapp" :size="16" /> Send login link on WhatsApp</a>
                    @endif
                @endif
            </div>
        </form>
    </div>
@endsection
