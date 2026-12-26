<header class="admin-header">

    <div class="d-flex align-items-center gap-3">

        <button type="button" class="btn btn-light d-lg-none" id="sidebarToggle">
            <i class="bi bi-list fs-5"></i>
        </button>

        <h6 class="mb-0 fw-semibold">
            @yield('page-heading', 'Dashboard')
        </h6>

    </div>

    <div class="dropdown">

        <button class="btn btn-light dropdown-toggle" type="button" data-bs-toggle="dropdown">
            <i class="bi bi-person-circle me-1"></i>
            {{ auth()->user()->name }}
        </button>

        <ul class="dropdown-menu dropdown-menu-end">

            <li>
                <span class="dropdown-item-text text-muted">
                    {{ auth()->user()->email }}
                </span>
            </li>

            <li>
                <hr class="dropdown-divider">
            </li>

            <li>
                <form method="POST" action="{{ route('admin.logout') }}">
                    @csrf

                    <button class="dropdown-item text-danger" type="submit">
                        <i class="bi bi-box-arrow-right me-2"></i>
                        Logout
                    </button>
                </form>
            </li>

        </ul>

    </div>

</header>