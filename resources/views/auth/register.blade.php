<x-layouts.app title="Register">

    <x-page-header
        title="Register"
        description="Create an account to start tracking tasks" />

    <div class="card auth-card">

        <form action="{{ route('register.store') }}" method="POST">

            @csrf

            <x-form.input
                label="Full Name"
                name="name"
                required
                autofocus />

            <x-form.input
                label="Email Address"
                name="email"
                type="email"
                required />

            <x-form.input
                label="Password"
                name="password"
                type="password"
                required />

            <x-form.input
                label="Confirm Password"
                name="password_confirmation"
                type="password"
                required />

            <div class="actions">
                <x-button type="submit">
                    Register
                </x-button>

                <a href="{{ route('login') }}" class="btn btn-secondary">
                    Already have an account?
                </a>
            </div>

        </form>

    </div>

</x-layouts.app>
