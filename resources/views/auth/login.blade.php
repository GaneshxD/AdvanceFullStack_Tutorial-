<x-layouts.app title="Login">

    <x-page-header
        title="Login"
        description="Sign in to manage your tasks" />

    @if(session('success'))
    <x-alert type="success">
        {{ session('success') }}
    </x-alert>
    @endif

    @if(session('error'))
    <x-alert type="error">
        {{ session('error') }}
    </x-alert>
    @endif

    <div class="card auth-card">

        <form action="{{ route('login.attempt') }}" method="POST">

            @csrf

            <x-form.input
                label="Email Address"
                name="email"
                type="email"
                required
                autofocus />

            <x-form.input
                label="Password"
                name="password"
                type="password"
                required />

            <div class="form-group checkbox-group">
                <label class="checkbox-label" for="remember">
                    <input
                        type="checkbox"
                        name="remember"
                        id="remember"
                        value="1"
                        {{ old('remember') ? 'checked' : '' }}>
                    <span>Remember me</span>
                </label>
            </div>

            <div class="actions">
                <x-button type="submit">
                    Login
                </x-button>

                <a href="{{ route('register') }}" class="btn btn-secondary">
                    Create an Account
                </a>
            </div>

        </form>

    </div>

</x-layouts.app>
