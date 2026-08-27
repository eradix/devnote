@extends('layouts.app')
@section('title', 'Log in — devnotes')

@section('content')
<div class="mx-auto max-w-sm">
    <h1 class="mb-6 text-2xl font-semibold tracking-tight">Log in</h1>

    <form method="POST" action="{{ route('login') }}" class="card space-y-4 p-6">
        @csrf

        <div>
            <label for="email" class="mb-1 block text-sm font-medium">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus class="input w-full">
        </div>

        <div>
            <label for="password" class="mb-1 block text-sm font-medium">Password</label>
            <input id="password" name="password" type="password" required class="input w-full">
        </div>

        <label class="muted flex items-center gap-2 text-sm">
            <input type="checkbox" name="remember" value="1" class="rounded">
            Remember me
        </label>

        <button class="btn btn-primary w-full">Log in</button>
    </form>

    <p class="muted mt-4 text-center text-sm">
        No account? <a href="{{ route('register') }}" class="btn-quiet font-medium underline">Register</a>
    </p>
</div>
@endsection
