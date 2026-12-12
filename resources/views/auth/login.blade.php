<x-layouts.guest title="Log in">
    <form method="POST" action="{{ route('login') }}" class="space-y-4">
        @csrf
        <x-form.input name="email" label="Email" type="email" required autofocus autocomplete="username" />
        <x-form.input name="password" label="Password" type="password" required autocomplete="current-password" />
        <x-form.check name="remember" label="Remember me" />
        <button type="submit" class="btn-primary w-full">Log in</button>
    </form>

    <p class="mt-5 text-center text-sm text-ink-muted">
        No account? <a href="{{ route('register') }}" class="font-medium text-primary hover:underline">Register</a>
    </p>
</x-layouts.guest>
