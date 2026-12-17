@extends('layouts.admin')

@section('title', 'Welcome')
@section('heading', 'Hello, '.$member->name)

@section('content')
    <div class="max-w-xl rounded-xl border border-line bg-white p-6">
        <p class="text-lg font-bold">You are signed in, but no section is open for you yet.</p>
        <p class="mt-2 text-muted">Ask the owner to give you access to the parts of the admin you work on, such as Orders or Products.</p>
    </div>
@endsection
