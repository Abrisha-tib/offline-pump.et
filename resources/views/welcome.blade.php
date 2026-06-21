<!DOCTYPE html>
<html lang="{{ app()->getLocale() }}">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ __('app.app_name') }} - {{ __('app.tagline') }}</title>
    <link rel="preload" as="image" href="{{ asset('pala_logo.png') }}">
    <link rel="icon" type="image/png" href="{{ asset('pala_logo.png') }}">
    <link rel="apple-touch-icon" href="{{ asset('pala_logo.png') }}">
    <link rel="manifest" href="{{ asset('manifest.json') }}">
    <meta name="theme-color" content="#f8fafc">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700&display=swap" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        * { box-sizing: border-box; }

        body {
            min-height: 100vh;
            display: flex;
            flex-direction: column;
            background: #f8fafc;
            background-image: 
                linear-gradient(rgba(148, 163, 184, 0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(148, 163, 184, 0.04) 1px, transparent 1px);
            background-size: 40px 40px;
            color: #1e293b;
            font-family: "Inter", system-ui, -apple-system, sans-serif;
        }

        .enterprise-header {
            padding: 1rem 2rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #fff;
            border-bottom: 1px solid #e2e8f0;
        }

        .brand-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
        }

        .brand-link img { height: 28px; }
        .brand-link span {
            font-weight: 600;
            font-size: 0.95rem;
            color: #0f172a;
            letter-spacing: -0.01em;
        }

        .nav-link-custom {
            color: #475569;
            font-size: 0.875rem;
            font-weight: 500;
            padding: 0.5rem 1rem;
            text-decoration: none;
            transition: all 0.15s ease;
        }

        .nav-link-custom:hover {
            color: #0f4c81;
        }

        .hero-section {
            padding: 5rem 1rem;
            text-align: center;
        }

        .hero-title {
            font-size: 2.5rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 1rem;
            letter-spacing: -0.02em;
        }

        .hero-subtitle {
            font-size: 1.125rem;
            color: #64748b;
            max-width: 600px;
            margin: 0 auto 2rem;
            line-height: 1.6;
        }

        .hero-buttons {
            display: flex;
            gap: 1rem;
            justify-content: center;
            flex-wrap: wrap;
        }

        .btn-primary-custom {
            background: #0f4c81;
            border: none;
            border-radius: 6px;
            color: #fff;
            font-weight: 500;
            font-size: 0.9rem;
            padding: 0.65rem 1.5rem;
            cursor: pointer;
            transition: background 0.15s;
            text-decoration: none;
        }

        .btn-primary-custom:hover { background: #1a63a3; }
        .btn-primary-custom:active { background: #0d3d68; }

        .btn-secondary-custom {
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            color: #475569;
            font-weight: 500;
            font-size: 0.9rem;
            padding: 0.65rem 1.5rem;
            cursor: pointer;
            transition: all 0.15s;
            text-decoration: none;
        }

        .btn-secondary-custom:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
            color: #1e293b;
        }

        .feature-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 2rem;
            height: 100%;
            transition: all 0.15s ease;
        }

        .feature-card:hover {
            box-shadow: 0 4px 12px rgba(0,0,0,0.06);
            border-color: #cbd5e1;
        }

        .feature-icon {
            width: 48px;
            height: 48px;
            background: #f1f5f9;
            border-radius: 8px;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0f4c81;
            font-size: 1.25rem;
            margin-bottom: 1rem;
        }

        .feature-title {
            font-size: 1rem;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 0.5rem;
        }

        .feature-desc {
            font-size: 0.875rem;
            color: #64748b;
            line-height: 1.5;
        }

        .stat-number {
            font-size: 2rem;
            font-weight: 700;
            color: #0f4c81;
        }

        .stat-label {
            font-size: 0.875rem;
            color: #64748b;
        }

        .cta-section {
            background: #fff;
            border-top: 1px solid #e2e8f0;
            border-bottom: 1px solid #e2e8f0;
            padding: 4rem 1rem;
            text-align: center;
        }

        .cta-title {
            font-size: 1.75rem;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 0.75rem;
        }

        .cta-subtitle {
            font-size: 1rem;
            color: #64748b;
            margin-bottom: 2rem;
        }

        .footer {
            text-align: center;
            padding: 1.5rem;
            color: #94a3b8;
            font-size: 0.75rem;
            background: #fff;
            border-top: 1px solid #e2e8f0;
        }

        @media (max-width: 768px) {
            .hero-title { font-size: 2rem; }
            .hero-subtitle { font-size: 1rem; }
            .enterprise-header { padding: 0.75rem 1rem; }
            .feature-card { padding: 1.5rem; }
        }
    </style>
</head>
<body>
    <!-- Header -->
    <div class="enterprise-header">
        <a href="{{ url('/') }}" class="brand-link">
            <img src="{{ asset('pala_logo.png') }}" alt="PUMP">
            <span>{{ __('app.app_name') }}</span>
        </a>
        <div>
            @if (Route::has('login'))
                @auth
                    <a href="{{ url('/dashboard') }}" class="nav-link-custom">{{ __('app.nav.dashboard') }}</a>
                @else
                    <a href="{{ route('login') }}" class="nav-link-custom">{{ __('app.nav.login') }}</a>
                    @if (Route::has('register'))
                        <a href="{{ route('register') }}" class="nav-link-custom">{{ __('app.nav.register') }}</a>
                    @endif
                @endauth
            @endif
        </div>
    </div>

    <!-- Hero Section -->
    <div class="hero-section">
        <div class="container">
            <h1 class="hero-title">{{ __('app.app_name') }}</h1>
            <p class="hero-subtitle">{{ __('app.tagline') }} — Streamline your water utility operations with our comprehensive billing and customer management system.</p>
            <div class="hero-buttons">
                @if (Route::has('login'))
                    @auth
                        <a href="{{ url('/dashboard') }}" class="btn-primary-custom">
                            <i class="bi bi-speedometer2 me-1"></i> Go to Dashboard
                        </a>
                    @else
                        <a href="{{ route('login') }}" class="btn-primary-custom">
                            <i class="bi bi-box-arrow-in-right me-1"></i> {{ __('app.nav.login') }}
                        </a>
                        @if (Route::has('register'))
                            <a href="{{ route('register') }}" class="btn-secondary-custom">
                                <i class="bi bi-person-plus me-1"></i> {{ __('app.nav.register') }}
                            </a>
                        @endif
                    @endif
                @endif
            </div>
        </div>
    </div>

    <!-- Stats Section -->
    <div class="container py-5">
        <div class="row g-4">
            <div class="col-md-3 col-6">
                <div class="text-center">
                    <div class="stat-number">10K+</div>
                    <div class="stat-label">Active Customers</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="text-center">
                    <div class="stat-number">99.9%</div>
                    <div class="stat-label">Uptime</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="text-center">
                    <div class="stat-number">24/7</div>
                    <div class="stat-label">Support</div>
                </div>
            </div>
            <div class="col-md-3 col-6">
                <div class="text-center">
                    <div class="stat-number">50+</div>
                    <div class="stat-label">Features</div>
                </div>
            </div>
        </div>
    </div>

    <!-- Features Section -->
    <div class="container py-5">
        <div class="text-center mb-5">
            <h2 style="font-size: 1.75rem; font-weight: 600; color: #0f172a; margin-bottom: 0.5rem;">Powerful Features</h2>
            <p style="color: #64748b; font-size: 0.875rem;">Everything you need to manage your water utility business</p>
        </div>
        <div class="row g-4">
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-people"></i>
                    </div>
                    <div class="feature-title">Customer Management</div>
                    <div class="feature-desc">Easily manage customer accounts, contact information, and service history in one centralized system.</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-receipt"></i>
                    </div>
                    <div class="feature-title">Bill Generation</div>
                    <div class="feature-desc">Automated bill generation based on meter readings with flexible pricing and tariff structures.</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-credit-card"></i>
                    </div>
                    <div class="feature-title">Payment Processing</div>
                    <div class="feature-desc">Multiple payment options with real-time tracking and automated receipt generation.</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-speedometer"></i>
                    </div>
                    <div class="feature-title">Meter Readings</div>
                    <div class="feature-desc">Track meter readings efficiently with flagging for anomalies and consumption analysis.</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-bar-chart"></i>
                    </div>
                    <div class="feature-title">Reports & Analytics</div>
                    <div class="feature-desc">Comprehensive reporting and analytics to make data-driven decisions for your business.</div>
                </div>
            </div>
            <div class="col-md-4">
                <div class="feature-card">
                    <div class="feature-icon">
                        <i class="bi bi-shield-check"></i>
                    </div>
                    <div class="feature-title">Audit Trail</div>
                    <div class="feature-desc">Complete audit logging for all system activities to ensure transparency and accountability.</div>
                </div>
            </div>
        </div>
    </div>

    <!-- CTA Section -->
    <div class="cta-section">
        <div class="container">
            <div class="cta-title">Ready to Get Started?</div>
            <div class="cta-subtitle">Join hundreds of water utilities already using PUMP to streamline their operations.</div>
            @if (Route::has('login'))
                @auth
                    <a href="{{ url('/dashboard') }}" class="btn-primary-custom">
                        <i class="bi bi-speedometer2 me-1"></i> Access Your Dashboard
                    </a>
                @else
                    <a href="{{ route('register') }}" class="btn-primary-custom">
                        <i class="bi bi-person-plus me-1"></i> Create Account
                    </a>
                    <a href="{{ route('login') }}" class="btn-secondary-custom ms-2">
                        <i class="bi bi-box-arrow-in-right me-1"></i> {{ __('app.nav.login') }}
                    </a>
                @endif
            @endif
        </div>
    </div>

    <!-- Footer -->
    <div class="footer">
        &copy; {{ date('Y') }} {{ __('app.app_name') }} &nbsp;·&nbsp; {{ __('app.tagline') }}
    </div>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
</body>
</html>
