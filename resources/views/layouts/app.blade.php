<!DOCTYPE html>
<html lang="id" dir="ltr">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@hasSection('title') @yield('title') - @endif Rumah Gas & Galon</title>
    
    <!-- Favicon -->
    <link rel="icon" type="image/x-icon" href="{{ asset('favicon.ico') }}">
    
    <!-- Preload Fonts -->
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/@coreui/coreui@4.3.0/dist/css/coreui.min.css" as="style">
    <link rel="preload" href="https://cdn.jsdelivr.net/npm/@coreui/icons@3.0.1/css/all.min.css" as="style">
    <link rel="preload" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css" as="style">
    
    <!-- CoreUI CSS -->
    <link href="https://cdn.jsdelivr.net/npm/@coreui/coreui@4.3.0/dist/css/coreui.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/@coreui/icons@3.0.1/css/all.min.css" rel="stylesheet">
    <link rel="stylesheet" href="https://cdnjs.cloudflare.com/ajax/libs/font-awesome/6.4.0/css/all.min.css">
    
    <!-- Custom Styles -->
    <style>
        :root {
            --sidebar-bg: linear-gradient(180deg, #173f35 0%, #1f6f50 100%);
            --sidebar-hover: rgba(255, 255, 255, 0.12);
            --sidebar-active: rgba(255, 255, 255, 0.22);
            --primary-color: #1f7a53;
            --secondary-color: #173f35;
            --surface-bg: #f4f7f5;
            --text-main: #1e293b;
            --text-muted: #475569;
            --transition-speed: 0.3s;
        }
        
        html,
        body {
            overflow-x: hidden;
            font-size: 16px;
            line-height: 1.55;
            color: var(--text-main);
            -webkit-font-smoothing: antialiased;
        }

        body {
            font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', Roboto, 'Helvetica Neue', Arial, sans-serif;
            background-color: var(--surface-bg);
        }
        
        /* Sidebar Styling */
        #sidebar.sidebar {
            position: fixed;
            inset: 0 auto 0 0;
            z-index: 1030;
            display: flex;
            flex-direction: column;
            width: 16rem;
            background: var(--sidebar-bg);
            box-shadow: 2px 0 12px rgba(15, 23, 42, 0.08);
            transition: width var(--transition-speed) ease, transform var(--transition-speed) ease;
        }

        #sidebar .sidebar-nav {
            min-height: 0;
            overflow-y: auto;
            padding-bottom: 0.75rem;
        }

        .wrapper {
            width: calc(100% - 16rem);
            margin-left: 16rem;
            min-height: 100vh;
            background: var(--surface-bg);
            transition: width var(--transition-speed) ease, margin-left var(--transition-speed) ease;
        }
        
        .sidebar-brand {
            display: flex !important;
            align-items: center;
            min-height: 4.5rem;
            background-color: rgba(0, 0, 0, 0.22);
            padding: 1rem;
            border-bottom: 1px solid rgba(255, 255, 255, 0.14);
        }
        
        .sidebar-brand-full {
            font-weight: 700;
            font-size: 1.05rem;
            letter-spacing: 0.3px;
        }
        
        .sidebar-brand-narrow {
            display: none;
            font-weight: 700;
            font-size: 1.2rem;
        }

        .sidebar .nav-icon {
            width: 1.25rem;
            text-align: center;
            flex-shrink: 0;
        }
        
        .sidebar .nav-link {
            display: flex;
            align-items: center;
            min-height: 44px;
            color: rgba(255, 255, 255, 0.92);
            font-weight: 500;
            transition: all 0.2s ease;
            border-radius: 0.5rem;
            margin: 0.15rem 0.625rem;
            padding: 0.625rem 0.875rem;
        }
        
        .sidebar .nav-link:hover {
            color: #ffffff;
            background-color: var(--sidebar-hover);
            transform: translateX(3px);
        }
        
        .sidebar .nav-link.active {
            color: #ffffff;
            background-color: var(--sidebar-active);
            font-weight: 600;
            box-shadow: 0 2px 6px rgba(0, 0, 0, 0.14);
        }
        
        .sidebar .nav-title {
            color: rgba(255, 255, 255, 0.78);
            font-size: 0.75rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            padding: 1.25rem 1.125rem 0.4rem;
        }
        
        .sidebar .nav-group-items {
            padding-left: 0.5rem;
        }

        .sidebar-overlay {
            display: none;
            padding: 0;
            border: 0;
            background: rgba(15, 23, 42, 0.52);
            cursor: pointer;
        }

        body.sidebar-minimized #sidebar {
            width: 4.75rem;
        }

        body.sidebar-minimized .wrapper {
            width: calc(100% - 4.75rem);
            margin-left: 4.75rem;
        }

        body.sidebar-minimized .sidebar-brand {
            justify-content: center;
            padding: 1rem 0.5rem;
        }

        body.sidebar-minimized .sidebar-brand-full,
        body.sidebar-minimized .sidebar .nav-label,
        body.sidebar-minimized .sidebar .nav-title,
        body.sidebar-minimized .sidebar .badge,
        body.sidebar-minimized .sidebar .nav-group-items {
            display: none !important;
        }

        body.sidebar-minimized .sidebar-brand-narrow {
            display: block;
        }

        body.sidebar-minimized .sidebar .nav-link {
            justify-content: center;
            padding-right: 0.5rem;
            padding-left: 0.5rem;
        }

        body.sidebar-minimized .sidebar .nav-icon {
            margin-right: 0 !important;
        }

        body.sidebar-minimized .sidebar .nav-group-toggle::after {
            display: none;
        }

        .sidebar-toggler {
            flex: 0 0 auto;
            position: static;
            width: 100%;
            min-height: 44px;
            border: 0;
            border-top: 1px solid rgba(255, 255, 255, 0.18);
            color: rgba(255, 255, 255, 0.88);
            background: transparent;
            cursor: pointer;
            transition: background-color 0.2s ease, color 0.2s ease;
        }

        .sidebar-toggler:hover {
            color: #ffffff;
            background: rgba(255, 255, 255, 0.12);
        }
        
        /* Badge Styling */
        .badge {
            font-size: 0.75rem;
            padding: 0.3em 0.6em;
            font-weight: 600;
            border-radius: 999px;
        }
        
        /* Header & Navigation */
        .header {
            background: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
            padding: 0.625rem 0;
            z-index: 1020;
        }

        .header-toggler {
            min-width: 44px;
            min-height: 44px;
            border: 1px solid #e2e8f0;
            border-radius: 0.625rem;
            background: #ffffff;
            color: var(--text-main);
            display: inline-flex;
            align-items: center;
            justify-content: center;
            transition: all 0.2s ease;
        }

        .header-toggler:hover {
            background: #f8fafc;
            border-color: #cbd5e1;
            color: var(--primary-color);
        }

        .user-menu-btn {
            min-height: 44px;
            border-radius: 0.625rem;
            text-decoration: none !important;
            color: var(--text-main) !important;
            font-weight: 500;
            padding: 0.375rem 0.75rem;
            border: 1px solid transparent;
            transition: all 0.2s ease;
        }

        .user-menu-btn:hover,
        .user-menu-btn:focus {
            background: #f1f5f9;
            border-color: #e2e8f0;
        }
        
        .breadcrumb {
            margin-bottom: 0;
            background: transparent;
            padding: 0;
            font-size: 0.875rem;
        }
        
        .breadcrumb-item.active {
            color: var(--primary-color);
            font-weight: 600;
        }

        /* Global UI Consistency */
        .body {
            padding-top: 1.5rem;
            padding-bottom: 2rem;
        }

        .card {
            border: 1px solid #e2e8f0;
            border-radius: 0.875rem;
            box-shadow: 0 1px 3px rgba(15, 23, 42, 0.04);
        }

        .card-header {
            background-color: #ffffff;
            border-bottom: 1px solid #e2e8f0;
            border-top-left-radius: 0.875rem;
            border-top-right-radius: 0.875rem;
        }

        .alert {
            border: 0;
            border-radius: 0.75rem;
            box-shadow: 0 2px 6px rgba(15, 23, 42, 0.06);
        }

        .form-control,
        .form-select {
            min-height: 44px;
            border-radius: 0.5rem;
            border-color: #cbd5e1;
            font-size: 1rem;
        }

        textarea.form-control {
            min-height: 100px;
        }

        .form-control:focus,
        .form-select:focus {
            border-color: var(--primary-color);
            box-shadow: 0 0 0 0.2rem rgba(31, 122, 83, 0.16);
        }

        .form-label {
            font-weight: 600;
            color: var(--text-main);
            margin-bottom: 0.4rem;
        }

        .btn:not(.btn-sm):not(.btn-xs) {
            min-height: 44px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.375rem;
            border-radius: 0.5rem;
            font-weight: 500;
        }

        .btn-sm {
            min-height: 36px;
            display: inline-flex;
            align-items: center;
            justify-content: center;
            gap: 0.25rem;
            border-radius: 0.45rem;
            font-weight: 500;
        }

        .table {
            vertical-align: middle;
        }

        .table thead th {
            font-size: 0.8125rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.03em;
            color: var(--text-muted);
            background-color: #f8fafc;
            border-bottom-width: 1px;
        }
        
        /* Footer */
        .footer {
            background: #ffffff;
            border-top: 1px solid #e2e8f0;
            padding: 1rem 0;
            font-size: 0.875rem;
            color: var(--text-muted);
        }
        
        /* Loading Indicator */
        .loading-overlay {
            display: none;
            position: fixed;
            top: 0;
            left: 0;
            width: 100%;
            height: 100%;
            background: rgba(255, 255, 255, 0.82);
            z-index: 9999;
            justify-content: center;
            align-items: center;
        }
        
        .spinner {
            width: 48px;
            height: 48px;
            border: 4px solid #e2e8f0;
            border-top: 4px solid var(--primary-color);
            border-radius: 50%;
            animation: spin 0.9s linear infinite;
        }
        
        @keyframes spin {
            0% { transform: rotate(0deg); }
            100% { transform: rotate(360deg); }
        }
        
        /* Responsive */
        @media (max-width: 768px) {
            #sidebar.sidebar {
                width: min(17.5rem, 86vw);
                transform: translateX(-100%);
                box-shadow: 0 0 24px rgba(15, 23, 42, 0.25);
            }

            body.sidebar-mobile-open #sidebar.sidebar {
                transform: translateX(0);
            }

            .wrapper,
            body.sidebar-minimized .wrapper {
                width: 100%;
                margin-left: 0;
            }

            body.sidebar-minimized #sidebar.sidebar {
                width: min(17.5rem, 86vw);
            }

            body.sidebar-minimized .sidebar-brand-full,
            body.sidebar-minimized .sidebar .nav-label,
            body.sidebar-minimized .sidebar .nav-title,
            body.sidebar-minimized .sidebar .badge {
                display: initial !important;
            }

            body.sidebar-minimized .sidebar-brand-full {
                display: block !important;
            }

            body.sidebar-minimized .sidebar-brand-narrow {
                display: none;
            }

            body.sidebar-minimized .sidebar .nav-group-items {
                display: block !important;
            }

            body.sidebar-minimized .sidebar .nav-link {
                justify-content: flex-start;
                padding: 0.625rem 0.875rem;
            }

            body.sidebar-minimized .sidebar .nav-icon {
                margin-right: 0.5rem !important;
            }

            body.sidebar-minimized .sidebar .nav-group-toggle::after {
                display: block;
            }

            .sidebar-overlay {
                position: fixed;
                inset: 0;
                z-index: 1025;
                background: rgba(15, 23, 42, 0.52);
            }

            body.sidebar-mobile-open .sidebar-overlay {
                display: block;
            }

            body.sidebar-mobile-open {
                overflow: hidden;
            }
            
            .sidebar-brand-full {
                font-size: 1rem;
            }
            
            .header {
                position: sticky;
                top: 0;
            }

            .body {
                padding-top: 1rem;
            }
        }
        
        /* Print Styles */
        @media print {
            .sidebar, .header, .footer, .breadcrumb {
                display: none !important;
            }
            
            .wrapper {
                width: 100% !important;
                margin-left: 0 !important;
            }

            .body {
                margin: 0;
                padding: 0;
            }
        }
    </style>

    @stack('styles')
</head>

<body>
    <!-- Loading Overlay -->
    <div id="loadingOverlay" class="loading-overlay">
        <div class="spinner"></div>
    </div>

    <!-- Sidebar -->
    <div class="sidebar sidebar-dark sidebar-fixed" id="sidebar"
         @if(Auth::user()?->hasRole('kurir')) style="--sidebar-bg: linear-gradient(180deg, #b45309 0%, #78350f 100%)" @endif>
        <div class="sidebar-brand">
            <div class="sidebar-brand-full px-3 text-white fw-bold">
                <i class="fas fa-fire me-2"></i> Rumah Gas & Galon
            </div>
            <div class="sidebar-brand-narrow text-white fw-bold">R&G</div>
        </div>

        <ul class="sidebar-nav" data-coreui="navigation" data-simplebar>
            <!-- Dashboard -->
            <li class="nav-item">
                <a class="nav-link {{ Request::routeIs('dashboard') ? 'active' : '' }}"
                   href="{{ route('dashboard') }}">
                    <i class="nav-icon fas fa-tachometer-alt me-2"></i><span class="nav-label">Dashboard</span>
                </a>
            </li>

            @if(Auth::user()?->hasRole('kurir'))
                <li class="nav-title">Pengantaran</li>

                <!-- Rute Pengantaran -->
                <li class="nav-item">
                    <a class="nav-link {{ Request::routeIs('kurir.rute') ? 'active' : '' }}"
                       href="{{ route('kurir.rute') }}">
                        <i class="nav-icon fas fa-map-marked-alt me-2"></i><span class="nav-label">Rute Pengantaran</span>
                    </a>
                </li>
            @endif

            <li class="nav-title">Transaksi</li>

            <!-- Halaman Kasir (POS) -->
            <li class="nav-item">
                <a class="nav-link {{ Request::routeIs('kasir.*') ? 'active' : '' }}"
                   href="{{ route('kasir.index') }}">
                    <i class="nav-icon fas fa-store me-2"></i><span class="nav-label">Kasir</span>
                </a>
            </li>

            <!-- Pesanan Kasir -->
            <li class="nav-item">
                <a class="nav-link {{ Request::routeIs('pesanan.*') ? 'active' : '' }}"
                   href="{{ route('pesanan.index') }}">
                    <i class="nav-icon fas fa-cash-register me-2"></i><span class="nav-label">Pesanan Kasir</span>
                </a>
            </li>

            <li class="nav-title">Inventory</li>

            <!-- Barang -->
            <li class="nav-item">
                <a class="nav-link {{ Request::routeIs('barang.*') ? 'active' : '' }}"
                   href="{{ route('barang.index') }}">
                    <i class="nav-icon fas fa-box me-2"></i><span class="nav-label">Barang</span>
                </a>
            </li>

            <!-- Kelola Stok -->
            <li class="nav-group {{ Request::routeIs('stok.*') ? 'show' : '' }}">
                <a class="nav-link nav-group-toggle" href="#">
                    <i class="nav-icon fas fa-warehouse me-2"></i><span class="nav-label">Kelola Stok</span>
                    @php
                        $stokCount = \App\Models\StokMasuk::count() + \App\Models\StokKeluar::count();
                    @endphp
                    @if($stokCount > 0)
                        <span class="badge bg-info ms-auto">{{ $stokCount }}</span>
                    @endif
                </a>
                <ul class="nav-group-items">
                    <li class="nav-item">
                        <a class="nav-link {{ Request::routeIs('stok.masuk.*') ? 'active' : '' }}"
                           href="{{ route('stok.masuk.index') }}">
                            <i class="nav-icon fas fa-arrow-down me-2"></i><span class="nav-label">Stok Masuk</span>
                            @php
                                $stokMasukCount = \App\Models\StokMasuk::count();
                            @endphp
                            @if($stokMasukCount > 0)
                                <span class="badge bg-success ms-auto">{{ $stokMasukCount }}</span>
                            @endif
                        </a>
                    </li>
                    <li class="nav-item">
                        <a class="nav-link {{ Request::routeIs('stok.keluar.*') ? 'active' : '' }}"
                           href="{{ route('stok.keluar.index') }}">
                            <i class="nav-icon fas fa-arrow-up me-2"></i><span class="nav-label">Stok Keluar</span>
                            @php
                                $stokKeluarCount = \App\Models\StokKeluar::count();
                            @endphp
                            @if($stokKeluarCount > 0)
                                <span class="badge bg-danger ms-auto">{{ $stokKeluarCount }}</span>
                            @endif
                        </a>
                    </li>
                    <li class="nav-item">
                        <div class="nav-link">
                            <i class="nav-icon fas fa-gas-pump me-2"></i><span class="nav-label">Stok Gas</span>
                            @php
                                $stokGas = \App\Models\Barang::where('jenis', 'gas')->sum('stok');
                            @endphp
                            <span class="badge {{ $stokGas < 10 ? 'bg-danger' : 'bg-warning' }} ms-auto">
                                {{ $stokGas }}
                            </span>
                        </div>
                    </li>
                    <li class="nav-item">
                        <div class="nav-link">
                            <i class="nav-icon fas fa-water me-2"></i><span class="nav-label">Stok Galon</span>
                            @php
                                $stokGalon = \App\Models\Barang::where('jenis', 'galon')->sum('stok');
                            @endphp
                            <span class="badge {{ $stokGalon < 10 ? 'bg-danger' : 'bg-primary' }} ms-auto">
                                {{ $stokGalon }}
                            </span>
                        </div>
                    </li>
                </ul>
            </li>

            @if(Auth::check() && Auth::user()->role === \App\Models\User::ROLE_PENGELOLA)
                <li class="nav-title">Laporan</li>

                <!-- Laporan Penjualan -->
                <li class="nav-item">
                    <a class="nav-link {{ Request::routeIs('laporan.*') ? 'active' : '' }}"
                       href="{{ route('laporan.index') }}">
                        <i class="nav-icon fas fa-file-invoice-dollar me-2"></i><span class="nav-label">Laporan Penjualan</span>
                    </a>
                </li>

                <li class="nav-title">Pengantaran</li>

                <!-- Peta Kurir -->
                <li class="nav-item">
                    <a class="nav-link {{ Request::routeIs('kurir.peta*') ? 'active' : '' }}"
                       href="{{ route('kurir.peta') }}">
                        <i class="nav-icon fas fa-map-location-dot me-2"></i><span class="nav-label">Peta Kurir</span>
                    </a>
                </li>

                <li class="nav-title">Pengaturan</li>

                <!-- Kelola Pengguna -->
                <li class="nav-item">
                    <a class="nav-link {{ Request::routeIs('pengguna.*') ? 'active' : '' }}"
                       href="{{ route('pengguna.index') }}">
                        <i class="nav-icon fas fa-users me-2"></i><span class="nav-label">Kelola Pengguna</span>
                    </a>
                </li>
            @endif

        </ul>

        <button class="sidebar-toggler" type="button" onclick="toggleSidebar()" aria-label="Minimize navigation" title="Minimize navigation">
            <i class="fas fa-angle-left"></i>
        </button>
    </div>
    <button class="sidebar-overlay" type="button" onclick="closeMobileSidebar()" aria-label="Close navigation"></button>

    <!-- Main Wrapper -->
    <div class="wrapper d-flex flex-column min-vh-100">
        <header class="header header-sticky">
            <div class="container-fluid">
                <div class="d-flex align-items-center">
                    <button class="header-toggler me-3" type="button"
                            onclick="toggleSidebar()"
                            aria-label="Toggle navigation" aria-controls="sidebar" aria-expanded="false">
                        <i class="fas fa-bars"></i>
                    </button>
                    
                    <!-- User Dropdown -->
                    @auth
                    <div class="ms-auto d-flex align-items-center gap-2">
                    <div class="dropdown">
                        <button class="btn btn-link user-menu-btn dropdown-toggle d-flex align-items-center" 
                                type="button" 
                                data-coreui-toggle="dropdown" 
                                aria-expanded="false">
                            <i class="fas fa-user-circle me-2"></i>
                            {{ Auth::user()->name }}
                        </button>
                        <ul class="dropdown-menu dropdown-menu-end">
                            <li>
                                <a class="dropdown-item" href="{{ route('profile.index') }}">
                                    <i class="fas fa-user me-2"></i> Profile
                                </a>
                            </li>
                            <li><hr class="dropdown-divider"></li>
                            <li>
                                <form method="POST" action="{{ route('logout') }}" class="logout-form">
                                    @csrf
                                    <button type="submit" class="dropdown-item text-danger">
                                        <i class="fas fa-sign-out-alt me-2"></i> Logout
                                    </button>
                                </form>
                            </li>
                        </ul>
                    </div>
                    </div>
                    @endauth
                </div>
            </div>

            <!-- Breadcrumb -->
            <div class="container-fluid mt-2">
                <nav aria-label="breadcrumb">
                    <ol class="breadcrumb">
                        <li class="breadcrumb-item">
                            <a href="{{ route('dashboard') }}">
                                <i class="fas fa-home"></i>
                            </a>
                        </li>
                        @hasSection('breadcrumb-items')
                            @yield('breadcrumb-items')
                        @else
                            @hasSection('breadcrumb')
                                <li class="breadcrumb-item active">@yield('breadcrumb')</li>
                            @else
                                @hasSection('title')
                                    <li class="breadcrumb-item active">@yield('title')</li>
                                @else
                                    <li class="breadcrumb-item active">{{ $breadcrumb ?? 'Dashboard' }}</li>
                                @endif
                            @endif
                        @endif
                    </ol>
                </nav>
            </div>
        </header>

        <!-- Main Content -->
        <div class="body flex-grow-1 px-3">
            <div class="container-lg">
                <!-- Flash Messages -->
                @if($errors->any())
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <strong><i class="fas fa-exclamation-circle me-2"></i>Periksa kembali data:</strong>
                        <ul class="mb-0 mt-2">
                            @foreach($errors->all() as $error)
                                <li>{{ $error }}</li>
                            @endforeach
                        </ul>
                        <button type="button" class="btn-close" data-coreui-dismiss="alert" aria-label="Close"></button>
                    </div>
                @endif

                @if(session('success'))
                    <div class="alert alert-success alert-dismissible fade show" role="alert">
                        <i class="fas fa-check-circle me-2"></i>
                        {{ session('success') }}
                        <button type="button" class="btn-close" data-coreui-dismiss="alert"></button>
                    </div>
                @endif
                
                @if(session('error'))
                    <div class="alert alert-danger alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-circle me-2"></i>
                        {{ session('error') }}
                        <button type="button" class="btn-close" data-coreui-dismiss="alert"></button>
                    </div>
                @endif
                
                @if(session('warning'))
                    <div class="alert alert-warning alert-dismissible fade show" role="alert">
                        <i class="fas fa-exclamation-triangle me-2"></i>
                        {{ session('warning') }}
                        <button type="button" class="btn-close" data-coreui-dismiss="alert"></button>
                    </div>
                @endif
                
                <!-- Page Content -->
                @yield('content')
            </div>
        </div>

        <!-- Footer -->
        <footer class="footer mt-auto py-3">
            <div class="container-fluid">
                <div class="row align-items-center">
                    <div class="col-md-6">
                        <strong>Gas & Galon</strong> &copy; {{ date('Y') }}
                    </div>
                    <div class="col-md-6 text-md-end">
                        <small class="text-muted">
                            <i class="fas fa-code me-1"></i> Powered by Laravel v{{ Illuminate\Foundation\Application::VERSION }}
                        </small>
                    </div>
                </div>
            </div>
        </footer>
    </div>

    <!-- CoreUI JS -->
    <script src="https://cdn.jsdelivr.net/npm/@coreui/coreui@4.3.0/dist/js/coreui.bundle.min.js"></script>
    
    <!-- Custom Scripts -->
    <script>
        const sidebarMobileQuery = window.matchMedia('(max-width: 768px)');

        function toggleSidebar() {
            if (sidebarMobileQuery.matches) {
                document.body.classList.toggle('sidebar-mobile-open');
            } else {
                document.body.classList.toggle('sidebar-minimized');
                localStorage.setItem(
                    'sidebarState',
                    document.body.classList.contains('sidebar-minimized') ? 'minimized' : 'expanded'
                );
            }
            updateSidebarControls();
        }

        function closeMobileSidebar() {
            document.body.classList.remove('sidebar-mobile-open');
            updateSidebarControls();
        }

        function updateSidebarControls() {
            const isMobile = sidebarMobileQuery.matches;
            const isExpanded = isMobile
                ? document.body.classList.contains('sidebar-mobile-open')
                : !document.body.classList.contains('sidebar-minimized');
            const headerToggle = document.querySelector('.header-toggler');
            const sidebarToggle = document.querySelector('.sidebar-toggler');

            if (headerToggle) {
                headerToggle.setAttribute('aria-expanded', String(isExpanded));
                headerToggle.setAttribute('aria-label', isMobile
                    ? (isExpanded ? 'Tutup navigasi' : 'Buka navigasi')
                    : (isExpanded ? 'Perkecil navigasi' : 'Perbesar navigasi'));
            }

            if (sidebarToggle) {
                sidebarToggle.setAttribute('aria-label', isExpanded ? 'Perkecil navigasi' : 'Perbesar navigasi');
                sidebarToggle.setAttribute('title', isExpanded ? 'Perkecil navigasi' : 'Perbesar navigasi');
                sidebarToggle.innerHTML = isExpanded
                    ? '<i class="fas fa-angle-left"></i>'
                    : '<i class="fas fa-angle-right"></i>';
            }
        }
        
        // Loading overlay management
        window.addEventListener('beforeunload', function() {
            showLoading();
        });
        
        window.addEventListener('load', function() {
            hideLoading();
        });
        
        function showLoading() {
            document.getElementById('loadingOverlay').style.display = 'flex';
        }
        
        function hideLoading() {
            document.getElementById('loadingOverlay').style.display = 'none';
        }
        
        // Auto-hide alerts after 5 seconds
        document.addEventListener('DOMContentLoaded', function() {
            setTimeout(() => {
                const alerts = document.querySelectorAll('.alert');
                alerts.forEach(alert => {
                    const bsAlert = new coreui.Alert(alert);
                    bsAlert.close();
                });
            }, 5000);
            
            // Initialize tooltips
            const tooltips = document.querySelectorAll('[data-coreui-toggle="tooltip"]');
            tooltips.forEach(tooltip => {
                new coreui.Tooltip(tooltip);
            });
            
            // Handle logout confirmation
            document.querySelectorAll('.logout-form').forEach(function(logoutForm) {
                logoutForm.addEventListener('submit', function(e) {
                    if (!confirm('Apakah Anda yakin ingin logout?')) {
                        e.preventDefault();
                    }
                });
            });
            
            const sidebar = document.getElementById('sidebar');
            const savedState = localStorage.getItem('sidebarState');
            if (sidebar && savedState === 'minimized' && !sidebarMobileQuery.matches) {
                document.body.classList.add('sidebar-minimized');
            }
            updateSidebarControls();

            if (sidebar) {
                sidebar.querySelectorAll('.nav-link').forEach(link => {
                    const label = link.querySelector('.nav-label');
                    if (label) {
                        const text = label.textContent.trim();
                        link.setAttribute('aria-label', text);
                        link.setAttribute('title', text);
                    }
                });

                sidebar.querySelectorAll('.nav-link:not(.nav-group-toggle)').forEach(link => {
                    link.addEventListener('click', () => {
                        if (sidebarMobileQuery.matches) {
                            closeMobileSidebar();
                        }
                    });
                });
            }

            sidebarMobileQuery.addEventListener('change', () => {
                document.body.classList.remove('sidebar-mobile-open');
                updateSidebarControls();
            });
            
            // Keyboard shortcuts
            document.addEventListener('keydown', function(e) {
                // Ctrl/Cmd + S for save
                if ((e.ctrlKey || e.metaKey) && e.key === 's') {
                    e.preventDefault();
                    const saveButton = document.querySelector('button[type="submit"]');
                    if (saveButton) {
                        saveButton.click();
                    }
                }
                
                // Escape to close modals
                if (e.key === 'Escape') {
                    closeMobileSidebar();
                    const modals = document.querySelectorAll('.modal.show');
                    modals.forEach(modal => {
                        const modalInstance = coreui.Modal.getInstance(modal);
                        if (modalInstance) {
                            modalInstance.hide();
                        }
                    });
                }
            });
        });
        
        // Performance monitoring
        window.addEventListener('load', function() {
            const timing = performance.timing;
            const loadTime = timing.loadEventEnd - timing.navigationStart;
            console.log(`Page loaded in ${loadTime}ms`);
            
            // Log slow assets
            performance.getEntriesByType("resource").forEach(function(resource) {
                if (resource.duration > 1000) {
                    console.warn(`Slow resource: ${resource.name} took ${resource.duration}ms`);
                }
            });
        });
    </script>

    @stack('scripts')
</body>
</html>