<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>{{ $title ?? 'Task Manager' }}</title>

    <link rel="stylesheet" href="{{ asset('css/app.css') }}">
</head>

<body>

    <div class="app-layout">

        <x-navigation />

        <div class="main-content">

            <header class="topbar">
                <span>Task Management System</span>

                @auth
                <div class="topbar-user">
                    <span>
                        {{ auth()->user()->name }}
                        @can('view-all-tasks')
                            <span class="badge badge-admin">Admin</span>
                        @endcan
                    </span>

                    <form action="{{ route('logout') }}" method="POST">
                        @csrf
                        <button type="submit" class="btn btn-outline">
                            Logout
                        </button>
                    </form>
                </div>
                @endauth
            </header>

            <main class="content">

                {{ $slot }}

            </main>

        </div>

    </div>

    <script>
        @auth
            sessionStorage.setItem('user_email', @json(auth()->user()->email));
            sessionStorage.setItem('user_role', @json(session('user_role', auth()->user()->isAdmin() ? 'admin' : 'user')));
            sessionStorage.setItem('remember_me', @json((bool) session('remember_me', false)));
        @else
            sessionStorage.removeItem('user_email');
            sessionStorage.removeItem('user_role');
            sessionStorage.removeItem('remember_me');
        @endauth
    </script>

    @stack('scripts')

</body>

</html>