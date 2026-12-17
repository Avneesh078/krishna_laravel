@extends('layouts.market', ['classic' => true])

@section('title', 'Product not available')
@section('robots', 'noindex')

@section('content')
    <div class="wrap grid min-h-[50vh] place-content-center py-16 text-center">
        <p class="eyebrow text-muted">Not available</p>
        <h1 class="display mt-3 text-3xl">This product is no longer in our store</h1>
        <p class="mt-2 text-muted">It may be out of range now. Browse the shop or ask us for an alternative.</p>
        <a href="/shop" class="btn btn-ink mx-auto mt-6">Go to the shop</a>
    </div>
@endsection
