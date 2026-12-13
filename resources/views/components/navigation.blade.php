<aside class="sidebar">
    <div class="logo">
        Task Manager
    </div>
    <nav>
        @auth
        <a href="{{ route('tasks.index') }}"
            class="nav-link {{ request()->routeIs('tasks.index') ? 'active' : '' }}">
            @can('view-all-tasks')
                All Tasks
            @else
                My Tasks
            @endcan
        </a>

        <a href="{{ route('tasks.create') }}"
            class="nav-link {{ request()->routeIs('tasks.create') ? 'active' : '' }}">
            Create Task
        </a>
        @else
        <a href="{{ route('login') }}"
            class="nav-link {{ request()->routeIs('login') ? 'active' : '' }}">
            Login
        </a>

        <a href="{{ route('register') }}"
            class="nav-link {{ request()->routeIs('register') ? 'active' : '' }}">
            Register
        </a>
        @endauth
    </nav>

</aside>