@extends(request()->is('admin', 'admin/*') ? 'layouts.admin-bare' : 'layouts.market', ['classic' => true])

@section('title', 'Page not found')

@section('content')
    <div class="wrap grid min-h-[60vh] place-content-center py-16 text-center">
        <p class="eyebrow text-muted">No signal</p>
        <h1 class="display mt-3 text-4xl">We could not find that page</h1>
        <a href="{{ request()->is('admin', 'admin/*') ? '/admin' : '/shop' }}" class="btn btn-ink mx-auto mt-6">
            {{ request()->is('admin', 'admin/*') ? 'Back to admin' : 'Go to the shop' }}
        </a>
    </div>
@endsection
