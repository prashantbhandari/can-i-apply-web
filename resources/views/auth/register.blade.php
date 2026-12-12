<x-layouts.guest title="Create account">
    <form method="POST" action="{{ route('register') }}" class="space-y-4">
        @csrf
        <x-form.input name="name" label="Name" required autofocus autocomplete="name" />
        <x-form.input name="email" label="Email" type="email" required autocomplete="username" />
        <x-form.input name="password" label="Password" type="password" required autocomplete="new-password" hint="At least 8 characters." />
        <x-form.input name="password_confirmation" label="Confirm password" type="password" required autocomplete="new-password" />
        <button type="submit" class="btn-primary w-full">Register</button>
    </form>

    <p class="mt-5 text-center text-sm text-ink-muted">
        Already registered? <a href="{{ route('login') }}" class="font-medium text-primary hover:underline">Log in</a>
    </p>
</x-layouts.guest>
