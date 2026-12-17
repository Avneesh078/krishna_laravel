{{--
  Customer account (mockup C1, C4–C7): a side menu and one section at a time, switched in the browser.
  Only real data: orders placed with this mobile number, the addresses used on them, and the
  stores and brands followed on this device.
--}}
@extends('layouts.market')

@use('App\Models\Order')

@section('title', 'My account')
@section('robots', 'noindex')

@php
    $application = $customer->dealerApplication();
    $isDealer = $customer->isDealer();
    $initials = collect(explode(' ', trim($customer->name)))->filter()->take(2)->map(fn ($word) => Str::upper(Str::substr($word, 0, 1)))->implode('');
    $date = fn ($value) => $value->timezone('Asia/Kolkata')->format('j M Y');

    $state = fn (Order $order) => in_array($order->status, ['new', 'confirmed'], true) ? 'active' : $order->status;
    $active = $orders->filter(fn ($order) => $state($order) === 'active')->values();
    $spent = $orders->where('status', '<>', 'cancelled')->sum('subtotal');
    $latest = $active->first();

    $badges = ['new' => ['Received', 'lo-b-amber'], 'confirmed' => ['Confirmed', 'lo-b-blue'], 'delivered' => ['Completed', 'lo-b-green'], 'cancelled' => ['Cancelled', 'lo-b-grey']];
    $steps = ['new' => 'Received', 'confirmed' => 'Confirmed', 'delivered' => 'Completed'];

    $addresses = $orders->filter(fn ($order) => $order->method !== 'pickup' && trim((string) $order->address) !== '')
        ->groupBy(fn ($order) => mb_strtolower(trim(preg_replace('/\s+/', ' ', $order->address))))
        ->values();

    $views = ['dashboard' => ['Dashboard', 'user'], 'orders' => ['My orders', 'box'], 'saved' => ['Saved', 'store'], 'addresses' => ['Addresses', 'pin'], 'settings' => ['Settings', 'lock']];
    // A form that came back with errors opens on its own section.
    $open = $errors->hasAny(['name', 'email', 'current_password', 'password']) ? 'settings' : null;
    $first = $open ?? 'dashboard';

    $orderItems = $orders->map(fn ($order) => [
        'state' => $state($order),
        'text' => mb_strtolower($order->number().' '.$order->items->pluck('product_name')->implode(' ')),
    ])->values();
@endphp

@section('content')
    <div class="lo-container lo-page sm-top"
        x-data="{
            view: @js($first),
            forced: @js($open),
            saved: [],
            q: '',
            filter: 'all',
            items: @js($orderItems),
            init() {
                const hash = location.hash.slice(1);
                if (! this.forced && @js(array_keys($views)).includes(hash)) this.view = hash;
                try { this.saved = Object.keys(localStorage).filter((key) => key.startsWith('follow') && localStorage.getItem(key) === '1') } catch {}
            },
            go(view) { this.view = view; history.replaceState(null, '', '#' + view); window.scrollTo({ top: 0 }); },
            shows(i) {
                const order = this.items[i];
                return (this.filter === 'all' || order.state === this.filter) && order.text.includes(this.q.trim().toLowerCase());
            },
            get found() { return this.items.filter((order, i) => this.shows(i)).length; },
        }">
        @if (session('status'))
            <p role="status" class="lo-status">{{ session('status') }}</p>
        @endif

        <div class="lo-acct">
            <aside class="lo-acct-side">
                <div class="who">
                    <span class="lo-avatar">{{ $initials }}</span>
                    <div class="lo-grow">
                        <b>{{ $customer->name }}</b>
                        <span>{{ $isDealer ? 'Approved dealer' : 'Customer' }} · +91 {{ $customer->phone }}</span>
                    </div>
                </div>
                <nav aria-label="Account">
                    @foreach ($views as $key => [$label, $icon])
                        <button type="button" class="{{ $key === $first ? 'on' : '' }}" :class="{ on: view === '{{ $key }}' }" @click="go('{{ $key }}')">
                            <x-icon :name="$icon" :size="17" /> {{ $label }}
                            @if ($key === 'orders' && $active->isNotEmpty())<span class="count">{{ $active->count() }}</span>@endif
                        </button>
                    @endforeach
                    <a href="{{ route('track') }}"><x-icon name="truck" :size="17" /> Track order</a>
                    @if ($isDealer)
                        <a href="{{ route('dealer.panel') }}"><x-icon name="store" :size="17" /> Dealer overview</a>
                        <a href="{{ route('dealer.prices') }}"><x-icon name="tag" :size="17" /> Dealer prices &amp; bulk order</a>
                        <a href="{{ route('dealer.orders') }}"><x-icon name="box" :size="17" /> Dealer orders</a>
                    @endif
                </nav>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit"><x-icon name="logout" :size="17" /> Logout</button>
                </form>
            </aside>

            <div>
                {{-- Dashboard --}}
                <section x-show="view === 'dashboard'" @if ($first !== 'dashboard') x-cloak @endif>
                    <div class="lo-row lo-between lo-pagehead">
                        <div>
                            <h1>Hello, {{ $customer->name }}</h1>
                            <p class="lo-muted">Your orders, deliveries and account in one place.</p>
                        </div>
                        <a href="/shop" class="lo-btn">Continue shopping</a>
                    </div>

                    <dl class="lo-stats">
                        <div><dt>Total orders</dt><dd>{{ $orders->count() }}</dd></div>
                        <div><dt>In progress</dt><dd>{{ $active->count() }}</dd></div>
                        <div><dt>Order value</dt><dd>{{ format_price($spent) }}</dd></div>
                        <div><dt>Saved stores &amp; brands</dt><dd x-text="saved.length">0</dd></div>
                    </dl>

                    @if ($latest)
                        <div class="lo-card lo-mt">
                            <div class="lo-row lo-between">
                                <h2>Order {{ $latest->number() }} is in progress</h2>
                                <a href="{{ $latest->trackUrl() }}" class="lo-btn lo-btn-navy lo-btn-sm">Track order</a>
                            </div>
                            @php($reached = array_search($latest->status, array_keys($steps), true))
                            <ol class="lo-steps" aria-label="Order progress">
                                @foreach ($steps as $key => $label)
                                    <li class="{{ $loop->index <= $reached ? 'done' : '' }}" @if ($latest->status === $key) aria-current="step" @endif>
                                        <i>{{ $loop->index <= $reached ? '✓' : $loop->iteration }}</i>{{ $label }}
                                    </li>
                                @endforeach
                            </ol>
                            <p class="lo-small lo-muted">{{ Order::STATUS_TEXT[$latest->status] }}</p>
                        </div>
                    @endif

                    <div class="lo-row lo-between lo-section">
                        <h2>Recent orders</h2>
                        @if ($orders->count() > 3)<button type="button" class="lo-link" @click="go('orders')">View all {{ $orders->count() }}</button>@endif
                    </div>
                    @forelse ($orders->take(3) as $order)
                        @include('market.order', ['order' => $order])
                    @empty
                        <div class="lo-card lo-empty lo-mt">
                            <h2>No orders yet</h2>
                            <p>Orders you place with +91 {{ $customer->phone }} will show here.</p>
                            <a href="/shop" class="lo-btn">Start shopping</a>
                        </div>
                    @endforelse

                    <div class="lo-card lo-mt lo-dealerbox">
                        <span class="lo-avatar amber"><x-icon name="store" :size="20" /></span>
                        <div class="lo-grow">
                            <b>Dealer account</b>
                            <p class="lo-small lo-muted">
                                @if ($isDealer)
                                    You are an approved dealer ({{ $application->number() }}). See dealer prices and place bulk orders.
                                @elseif ($application?->status === 'new')
                                    Application {{ $application->number() }} is being reviewed. The dealer panel opens here once it is approved.
                                @elseif ($application?->status === 'rejected')
                                    Application {{ $application->number() }} was not approved. You can apply again any time.
                                @else
                                    Own a shop or install CCTV? Apply with this mobile number to get dealer prices.
                                @endif
                            </p>
                        </div>
                        @if ($isDealer)
                            <a href="{{ route('dealer.panel') }}" class="lo-btn lo-btn-sm">Open dealer panel</a>
                        @elseif ($application?->status !== 'new')
                            <a href="{{ route('dealer') }}" class="lo-btn lo-btn-outline lo-btn-sm">{{ $application ? 'Apply again' : 'Become a dealer' }}</a>
                        @endif
                    </div>
                </section>

                {{-- Orders --}}
                <section x-show="view === 'orders'" x-cloak>
                    <div class="lo-row lo-between lo-pagehead">
                        <div>
                            <h1>My orders</h1>
                            <p class="lo-muted">All orders placed with +91 {{ $customer->phone }}.</p>
                        </div>
                        <div class="lo-search">
                            <x-icon name="search" :size="16" />
                            <input type="search" x-model="q" placeholder="Search order or product" aria-label="Search order or product">
                        </div>
                    </div>
                    <div class="lo-row lo-tabs">
                        @foreach (['all' => ['All', $orders->count()], 'active' => ['In progress', $active->count()], 'delivered' => ['Completed', $orders->where('status', 'delivered')->count()], 'cancelled' => ['Cancelled', $orders->where('status', 'cancelled')->count()]] as $key => [$label, $count])
                            <button type="button" class="lo-tab {{ $key === 'all' ? 'on' : '' }}" :class="{ on: filter === '{{ $key }}' }" @click="filter = '{{ $key }}'">{{ $label }} ({{ $count }})</button>
                        @endforeach
                    </div>
                    @foreach ($orders as $i => $order)
                        <div x-show="shows({{ $i }})">
                            @include('market.order', ['order' => $order])
                        </div>
                    @endforeach
                    <p class="lo-empty" x-show="found === 0">{{ $orders->isEmpty() ? 'No orders yet.' : 'No orders match.' }}</p>
                </section>

                {{-- Followed stores and brands --}}
                <section x-show="view === 'saved'" x-cloak>
                    <div class="lo-pagehead">
                        <h1>Saved stores and brands</h1>
                        <p class="lo-muted">The ones you follow on this phone or computer.</p>
                    </div>
                    <div class="lo-grid lo-g3">
                        @foreach ($stores as $store)
                            <div class="lo-card lo-saved" x-show="saved.includes('follow:{{ $store->slug }}')">
                                <span class="lo-avatar amber">{{ $store->initials }}</span>
                                <div class="lo-grow"><b>{{ $store->name }}</b><span class="lo-small lo-muted">{{ $store->products }} {{ Str::plural('product', $store->products) }}</span></div>
                                <a href="{{ route('store.page', $store->slug) }}" class="lo-btn lo-btn-outline lo-btn-sm" aria-label="Visit {{ $store->name }}">Visit</a>
                            </div>
                        @endforeach
                        @foreach ($brands as $brand)
                            <div class="lo-card lo-saved" x-show="saved.includes('follow-brand:{{ make_slug($brand) }}')">
                                <span class="lo-avatar purple">{{ Str::upper(Str::substr($brand, 0, 2)) }}</span>
                                <div class="lo-grow"><b>{{ $brand }}</b><span class="lo-small lo-muted">Brand</span></div>
                                <a href="{{ route('brand', make_slug($brand)) }}" class="lo-btn lo-btn-outline lo-btn-sm" aria-label="Visit {{ $brand }}">Visit</a>
                            </div>
                        @endforeach
                    </div>
                    <div class="lo-card lo-empty" x-show="saved.length === 0">
                        <p>You are not following any store or brand yet.</p>
                        <a href="{{ route('stores') }}" class="lo-btn">Find stores</a>
                        <a href="{{ route('brands') }}" class="lo-btn lo-btn-outline">See brands</a>
                    </div>
                </section>

                {{-- Addresses used on past orders --}}
                <section x-show="view === 'addresses'" x-cloak>
                    <div class="lo-pagehead">
                        <h1>Addresses</h1>
                        <p class="lo-muted">Delivery addresses from your past orders. To use a new one, type it at checkout.</p>
                    </div>
                    <div class="lo-grid lo-g3">
                        @foreach ($addresses as $group)
                            <div class="lo-card">
                                <div class="lo-row lo-between">
                                    <b>{{ $group->first()->customer_name }}</b>
                                    @if ($loop->first)<span class="lo-badge lo-b-amber">Last used</span>@endif
                                </div>
                                <p class="lo-address">{{ $group->first()->address }}</p>
                                <span class="lo-small lo-muted">Used on {{ $group->count() }} {{ Str::plural('order', $group->count()) }}</span>
                            </div>
                        @endforeach
                    </div>
                    @if ($addresses->isEmpty())
                        <div class="lo-card lo-empty"><p>No delivery address yet. It appears here after your first delivery order.</p></div>
                    @endif
                </section>

                {{-- Profile and password --}}
                <section x-show="view === 'settings'" @if ($first !== 'settings') x-cloak @endif>
                    <div class="lo-pagehead">
                        <h1>Settings</h1>
                        <p class="lo-muted">Your profile and login. Member since {{ $date($customer->created_at) }}.</p>
                    </div>
                    <div class="lo-settings">
                        <form method="POST" action="{{ route('account.profile') }}" class="lo-card">
                            @csrf
                            <h2>Profile</h2>
                            <div class="lo-field">
                                <label for="acct-name">Full name</label>
                                <input id="acct-name" name="name" required maxlength="100" value="{{ old('name', $customer->name) }}" @error('name') aria-invalid="true" @enderror>
                                @error('name') <p class="lo-error">{{ $message }}</p> @enderror
                            </div>
                            <div class="lo-field">
                                <label for="acct-email">Email (optional)</label>
                                <input id="acct-email" name="email" type="email" maxlength="150" value="{{ old('email', $customer->email) }}" @error('email') aria-invalid="true" @enderror>
                                @error('email') <p class="lo-error">{{ $message }}</p> @enderror
                            </div>
                            <div class="lo-field">
                                <label for="acct-phone">Mobile</label>
                                <input id="acct-phone" value="+91 {{ $customer->phone }}" disabled>
                                <p class="lo-small lo-muted lo-hint">This is your login and links your orders. To change it, message us on WhatsApp.</p>
                            </div>
                            @if ($customer->business_name)
                                <div class="lo-field">
                                    <label for="acct-business">Business</label>
                                    <input id="acct-business" value="{{ $customer->business_name }}" disabled>
                                </div>
                            @endif
                            <button type="submit" class="lo-btn">Save changes</button>
                        </form>

                        <form method="POST" action="{{ route('account.password') }}" class="lo-card">
                            @csrf
                            <h2>Change password</h2>
                            <div class="lo-field">
                                <label for="acct-current">Current password</label>
                                <input id="acct-current" name="current_password" type="password" required autocomplete="current-password">
                                @error('current_password') <p class="lo-error">{{ $message }}</p> @enderror
                            </div>
                            <div class="lo-field">
                                <label for="acct-new">New password</label>
                                <input id="acct-new" name="password" type="password" required minlength="8" autocomplete="new-password" placeholder="At least 8 characters">
                                @error('password') <p class="lo-error">{{ $message }}</p> @enderror
                            </div>
                            <div class="lo-field">
                                <label for="acct-again">New password again</label>
                                <input id="acct-again" name="password_confirmation" type="password" required minlength="8" autocomplete="new-password">
                            </div>
                            <button type="submit" class="lo-btn lo-btn-navy">Change password</button>
                        </form>
                    </div>
                </section>
            </div>
        </div>
    </div>
@endsection
