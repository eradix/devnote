@extends('layouts.app')
@section('title', 'Register — devnotes')

@section('content')
<div class="mx-auto max-w-sm">
    <h1 class="mb-6 text-2xl font-semibold tracking-tight">Create an account</h1>

    <form method="POST" action="{{ route('register') }}" class="card space-y-4 p-6">
        @csrf

        <div>
            <label for="name" class="mb-1 block text-sm font-medium">Name</label>
            <input id="name" name="name" type="text" value="{{ old('name') }}" required autofocus class="input w-full">
        </div>

        <div>
            <label for="email" class="mb-1 block text-sm font-medium">Email</label>
            <input id="email" name="email" type="email" value="{{ old('email') }}" required class="input w-full">
        </div>

        <div>
            <label for="password" class="mb-1 block text-sm font-medium">Password</label>
            <input id="password" name="password" type="password" required class="input w-full">
        </div>

        <div>
            <label for="password_confirmation" class="mb-1 block text-sm font-medium">Confirm password</label>
            <input id="password_confirmation" name="password_confirmation" type="password" required class="input w-full">
        </div>

        <button class="btn btn-primary w-full">Register</button>
    </form>

    <p class="muted mt-4 text-center text-sm">
        Already have one? <a href="{{ route('login') }}" class="btn-quiet font-medium underline">Log in</a>
    </p>
</div>
@endsection
