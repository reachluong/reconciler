<!DOCTYPE html>
<html lang="vi">

<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', 'Reconciler - PNC & QuickBooks')</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet">
    <script defer src="https://cdn.jsdelivr.net/npm/alpinejs@3.14.1/dist/cdn.min.js"></script>
    <style>
        body {
            background-color: #f4f6f9;
            font-size: 0.92rem;
        }

        .table-sm td,
        .table-sm th {
            vertical-align: middle;
            padding: 0.45rem 0.5rem;
        }

        .row-near-match {
            background-color: #fff8e1 !important;
        }

        .row-approved {
            background-color: #f0fdf4 !important;
        }

        .inline-input {
            border: 1px solid transparent;
            background: transparent;
            transition: all 0.15s;
        }

        .inline-input:hover,
        .inline-input:focus {
            border-color: #86b7fe;
            background: #fff;
            box-shadow: none;
        }
    </style>
</head>

<body>
    <nav class="navbar navbar-expand-lg navbar-dark bg-dark shadow-sm mb-3">
        <div class="container-fluid px-4">
            <a class="navbar-brand fw-bold" href="{{ route('dashboard') }}">
                <i class="bi bi-check2-square text-info me-1"></i> Reconciler
            </a>
            <div class="navbar-nav me-auto">
                <a class="nav-link {{ request()->routeIs('dashboard') ? 'active fw-semibold' : '' }}"
                    href="{{ route('dashboard') }}"
                >
                    Bàn đối soát
                </a>
                <a class="nav-link {{ request()->routeIs('merchants.*') ? 'active fw-semibold' : '' }}"
                    href="{{ route('merchants.index') }}"
                >
                    Merchant Directory
                </a>
                <a class="nav-link {{ request()->routeIs('categories.*') ? 'active fw-semibold' : '' }}"
                    href="{{ route('categories.index') }}"
                >
                    Categories
                </a>
            </div>
        </div>
    </nav>

    <div class="container-fluid px-4 pb-5">
        @if (session('success'))
            <div class="alert alert-success alert-dismissible fade show py-2" role="alert">
                <i class="bi bi-check-circle me-1"></i> {{ session('success') }}
                <button
                    type="button"
                    class="btn-close py-2"
                    data-bs-dismiss="alert"
                ></button>
            </div>
        @endif

        @if ($errors->any())
            <div class="alert alert-danger alert-dismissible fade show py-2" role="alert">
                <ul class="mb-0 ps-3">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
                <button
                    type="button"
                    class="btn-close py-2"
                    data-bs-dismiss="alert"
                ></button>
            </div>
        @endif

        @yield('content')
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js"></script>
    @stack('scripts')
</body>

</html>
