@php
    $locale = $currentLocale ?? app()->getLocale();
    $rtl = $isRtl ?? ($locale === 'ar');
    $theme = $currentTheme ?? 'light';
    $servicesBrandName = \App\Models\AcademySetting::servicesBrandName($locale, $academySettings ?? null);
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $rtl ? 'rtl' : 'ltr' }}" data-bs-theme="{{ $theme }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="color-scheme" content="{{ $theme }}">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>@yield('title', $servicesBrandName) — {{ $servicesBrandName }}</title>

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Cairo:wght@400;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700;800&display=swap" rel="stylesheet">
    @if ($rtl)
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.rtl.min.css" rel="stylesheet" crossorigin="anonymous">
    @else
        <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/css/bootstrap.min.css" rel="stylesheet" crossorigin="anonymous">
    @endif
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.min.css" rel="stylesheet" crossorigin="anonymous">
    <link href="{{ asset('css/mash-academy.css') }}" rel="stylesheet">
</head>
<body class="d-flex flex-column min-vh-100 ma-services-theme">
    <header class="ma-navbar sticky-top">
        <nav class="navbar navbar-expand-lg py-2" aria-label="Services Hub Navigation">
            <div class="container">
                <a class="navbar-brand py-1" href="{{ route('services.index') }}">
                    @include('partials.services-brand', ['nameClass' => 'fs-5'])
                </a>

                <button class="navbar-toggler" type="button" data-bs-toggle="collapse" data-bs-target="#servicesNavbar" aria-controls="servicesNavbar" aria-expanded="false" aria-label="Toggle navigation">
                    <span class="navbar-toggler-icon"></span>
                </button>

                <div class="collapse navbar-collapse" id="servicesNavbar">
                    <div class="d-flex align-items-center my-2 my-lg-0 ms-lg-3">
                        @include('partials.mode-switcher', ['activeMode' => 'services'])
                    </div>

                    <ul class="navbar-nav me-auto mb-2 mb-lg-0 ms-lg-3">
                        <li class="nav-item">
                            <a class="nav-link {{ request()->routeIs('services.index', 'services.show') ? 'active fw-semibold' : '' }}" href="{{ route('services.index') }}">
                                {{ __('messages.explore_services') }}
                            </a>
                        </li>
                        @auth
                            <li class="nav-item">
                                <a class="nav-link {{ request()->routeIs('services.orders.*') ? 'active fw-semibold' : '' }}" href="{{ route('services.orders.index') }}">
                                    <i class="bi bi-bag-check me-1" aria-hidden="true"></i>{{ __('messages.my_service_orders') }}
                                </a>
                            </li>
                        @endauth
                    </ul>

                    <div class="d-flex flex-wrap align-items-center gap-2">
                        @include('partials.preferences-controls')

                        @auth
                            @if (auth()->user()->isStaff())
                                <a href="{{ route('admin.services.index') }}" class="btn btn-sv-primary btn-sm px-3">
                                    <i class="bi bi-speedometer2 me-1" aria-hidden="true"></i>{{ __('messages.admin_panel') }}
                                </a>
                            @else
                                <a href="{{ route('student.dashboard') }}" class="btn btn-ma-dark btn-sm px-3">
                                    <i class="bi bi-mortarboard me-1" aria-hidden="true"></i>{{ __('messages.student_portal') }}
                                </a>
                            @endif
                            <form method="POST" action="{{ route('logout') }}" class="d-inline">
                                @csrf
                                <button type="submit" class="btn btn-sv-outline btn-sm px-3">{{ __('messages.sign_out') }}</button>
                            </form>
                        @else
                            <a href="{{ route('login') }}" class="btn btn-sv-outline btn-sm px-3">{{ __('messages.sign_in') }}</a>
                            <a href="{{ route('register') }}" class="btn btn-sv-primary btn-sm px-3">{{ __('messages.student_sign_up') }}</a>
                        @endauth
                    </div>
                </div>
            </div>
        </nav>
    </header>

    <main class="flex-grow-1">
        @yield('content')
    </main>

    <footer class="ma-footer py-4 mt-auto">
        <div class="container">
            <div class="row gy-3 align-items-center">
                <div class="col-md-6">
                    <div class="d-flex align-items-center gap-2 mb-1">
                        @include('partials.services-brand', ['nameClass' => 'fs-6'])
                    </div>
                    <p class="mb-0 small text-muted">
                        {{ $locale === 'ar' ? 'تنفيذ المشاريع البرمجية والتصميم والاستشارات التقنية بإشراف فريق أكاديمية ماش.' : 'Professional software engineering, design, and consulting delivered by the Mash Academy team.' }}
                    </p>
                </div>
                <div class="col-md-6 text-md-end small">
                    <a href="{{ route('services.index') }}" class="text-decoration-none text-muted me-3">{{ __('messages.services_hub') }}</a>
                    <a href="{{ route('home') }}" class="text-decoration-none text-muted me-3">{{ __('messages.academic_mode') }}</a>
                    <a href="{{ route('policy.show') }}" class="text-decoration-none text-muted me-3">{{ __('messages.platform_policy') }}</a>
                    <span>&copy; {{ date('Y') }} {{ $servicesBrandName }}.</span>
                </div>
            </div>
        </div>
    </footer>

    @include('partials.support-chat-widget')

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.3/dist/js/bootstrap.bundle.min.js" crossorigin="anonymous"></script>
    <script src="{{ asset('js/mash-academy.js') }}"></script>
    @stack('scripts')
</body>
</html>
