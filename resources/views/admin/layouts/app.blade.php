<!DOCTYPE html>
<html lang="en">

<head>
    <meta charset="UTF-8">

    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">

    <title>
        @yield('title', 'Dashboard') |
        {{ config('app.name', 'Real Estate Management') }}
    </title>

    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">

    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <style>
        :root {
            --sidebar-width: 250px;
            --sidebar-bg: #172033;
            --sidebar-text: #cbd5e1;
            --primary-color: #2563eb;
            --page-bg: #f4f6fa;
        }

        body {
            background: var(--page-bg);
            color: #1e293b;
            font-family: Arial, sans-serif;
        }

        .admin-sidebar {
            position: fixed;
            top: 0;
            left: 0;
            width: var(--sidebar-width);
            height: 100vh;
            background: var(--sidebar-bg);
            overflow-y: auto;
            z-index: 1030;
            transition: transform .25s ease;
        }

        .sidebar-brand {
            padding: 22px 20px;
            color: white;
            font-size: 19px;
            font-weight: 700;
            border-bottom: 1px solid #334155;
        }

        .sidebar-section {
            padding: 18px 18px 7px;
            color: #94a3b8;
            font-size: 11px;
            font-weight: 700;
            text-transform: uppercase;
        }

        .sidebar-link {
            display: flex;
            align-items: center;
            gap: 12px;
            padding: 11px 18px;
            color: var(--sidebar-text);
            text-decoration: none;
            font-size: 14px;
            transition: .2s;
        }

        .sidebar-link:hover,
        .sidebar-link.active {
            background: #263750;
            color: white;
        }

        .sidebar-link.active {
            border-left: 3px solid #60a5fa;
        }

        .sidebar-link i {
            font-size: 17px;
        }

        .admin-main {
            margin-left: var(--sidebar-width);
            min-height: 100vh;
        }

        .admin-header {
            height: 68px;
            background: white;
            border-bottom: 1px solid #e5e7eb;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 25px;
        }

        .admin-content {
            padding: 25px;
        }

        .stat-card {
            border: 0;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(15, 23, 42, .04);
        }

        .stat-icon {
            width: 46px;
            height: 46px;
            display: flex;
            align-items: center;
            justify-content: center;
            border-radius: 10px;
            font-size: 21px;
        }

        .content-card {
            background: white;
            border: 0;
            border-radius: 12px;
            box-shadow: 0 2px 12px rgba(15, 23, 42, .04);
        }

        .modal-dialog {
            max-width: min(var(--bs-modal-width, 500px), calc(100vw - 1rem));
        }

        .modal-content {
            max-height: calc(100vh - 1rem);
            max-height: calc(100dvh - 1rem);
        }

        .modal-content > form {
            display: flex;
            flex: 1 1 auto;
            flex-direction: column;
            min-height: 0;
            overflow: hidden;
        }

        .modal-body {
            flex: 1 1 auto;
            min-height: 0;
            overflow: auto;
            overscroll-behavior: contain;
            overflow-wrap: anywhere;
        }

        .modal-footer {
            flex-wrap: wrap;
            gap: .5rem;
        }

        .modal-footer > * {
            margin: 0 !important;
        }

        .modal-footer > .me-auto {
            margin-inline-end: auto !important;
        }

        .admin-pagination {
            flex-wrap: wrap;
            max-width: 100%;
        }

        .admin-pagination .page-link {
            min-width: 2.25rem;
            text-align: center;
        }

        @media (max-width: 575.98px) {
            .modal-dialog {
                margin: .5rem auto;
            }

            .modal-dialog-centered {
                min-height: calc(100% - 1rem);
            }

            .modal-header {
                gap: .75rem;
                align-items: flex-start;
            }

            .modal-title {
                overflow-wrap: anywhere;
            }

            .modal-body {
                padding: 1rem;
            }

            .modal-footer > .btn {
                flex: 1 1 8rem;
                min-width: 0;
                white-space: normal;
            }
        }

        @media (max-width: 991px) {
            .admin-sidebar {
                transform: translateX(-100%);
            }

            .admin-sidebar.show {
                transform: translateX(0);
            }

            .admin-main {
                margin-left: 0;
            }

            .admin-content {
                padding: 15px;
            }
        }
    </style>

    @stack('styles')
</head>

<body>

    @include('admin.layouts.sidebar')

    <div class="admin-main">

        @include('admin.layouts.header')

        <main class="admin-content">
            @yield('content')
        </main>

        @include('admin.layouts.footer')

    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    <script src="{{ asset('js/admin-ui.js') }}"></script>

    <script>
        document.getElementById('sidebarToggle')?.addEventListener('click', function () {
            document.getElementById('adminSidebar')?.classList.toggle('show');
        });
    </script>

    @stack('scripts')

</body>

</html>