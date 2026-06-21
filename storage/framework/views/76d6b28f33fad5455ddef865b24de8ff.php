<!DOCTYPE html>
<html lang="<?php echo e(app()->getLocale()); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo e(__('app.app_name')); ?> - <?php echo e(__('app.tagline')); ?></title>
    <link rel="preload" as="image" href="<?php echo e(asset('pala_logo.png')); ?>">
    <link rel="icon" type="image/png" href="<?php echo e(asset('pala_logo.png')); ?>">
    <link rel="apple-touch-icon" href="<?php echo e(asset('pala_logo.png')); ?>">
    <link rel="manifest" href="<?php echo e(asset('manifest.json')); ?>">
    <meta name="theme-color" content="#f8fafc">
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Inter:wght@400;500;600;700;800&display=swap" rel="stylesheet">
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

        @keyframes fadeInUp {
            from {
                opacity: 0;
                transform: translateY(20px);
            }
            to {
                opacity: 1;
                transform: translateY(0);
            }
        }

        .animate-fade-in-up {
            animation: fadeInUp 0.6s ease-out forwards;
            opacity: 0;
        }

        .delay-100 { animation-delay: 0.1s; }
        .delay-200 { animation-delay: 0.2s; }
        .delay-300 { animation-delay: 0.3s; }
        .delay-400 { animation-delay: 0.4s; }
        .delay-500 { animation-delay: 0.5s; }

        .enterprise-header {
            padding: 1.25rem 8rem;
            display: flex;
            align-items: center;
            justify-content: space-between;
            background: #fff;
            border-bottom: 1px solid #e2e8f0;
            position: sticky;
            top: 0;
            z-index: 100;
        }

        .mobile-menu-toggle {
            display: none;
            background: none;
            border: none;
            font-size: 1.5rem;
            color: #0f172a;
            cursor: pointer;
            padding: 0.5rem;
        }

        .brand-link {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            text-decoration: none;
        }

        .brand-link img { height: 32px; }
        .brand-link span {
            font-weight: 700;
            font-size: 1.1rem;
            color: #0f172a;
            letter-spacing: -0.02em;
        }

        .nav-links {
            display: flex;
            gap: 2rem;
        }

        .nav-links a {
            color: #64748b;
            text-decoration: none;
            font-size: 0.9rem;
            font-weight: 500;
            transition: color 0.2s;
        }

        .nav-links a:hover {
            color: #0f4c81;
        }

        .hero-section {
            padding: 8rem 2rem 6rem;
            max-width: 1100px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 1.2fr 0.8fr;
            gap: 4rem;
            align-items: center;
        }

        .hero-content {
            text-align: left;
        }

        .hero-badge {
            display: inline-block;
            background: #f1f5f9;
            color: #0f4c81;
            padding: 0.4rem 0.8rem;
            font-size: 0.75rem;
            font-weight: 600;
            letter-spacing: 0.05em;
            text-transform: uppercase;
            margin-bottom: 2rem;
        }

        .hero-title {
            font-size: clamp(2.5rem, 5vw, 3.5rem);
            font-weight: 700;
            color: #0f172a;
            letter-spacing: -0.02em;
            line-height: 1.2;
            margin-bottom: 1.5rem;
        }

        .hero-title em {
            font-style: normal;
            color: #0f4c81;
        }

        #rotating-word {
            display: inline-block;
            min-width: 140px;
            min-height: 1.2em;
            text-align: left;
            vertical-align: bottom;
        }

        .hero-subtitle {
            font-size: 1.1rem;
            color: #64748b;
            line-height: 1.7;
            margin-bottom: 2.5rem;
            max-width: 500px;
        }

        .hero-visual {
            position: relative;
            display: flex;
            align-items: center;
            justify-content: center;
        }

        .hero-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 16px;
            padding: 2.5rem;
            box-shadow: 0 4px 20px rgba(0,0,0,0.08);
            position: relative;
            width: 100%;
            transition: transform 0.3s ease-out, box-shadow 0.3s ease-out;
        }

        .hero-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 30px rgba(0,0,0,0.12);
        }

        .hero-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: #0f4c81;
            border-radius: 16px 16px 0 0;
        }

        .hero-card h3 {
            font-size: 0.9rem;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 0.75rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .hero-card p {
            font-size: 0.9rem;
            color: #64748b;
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        .url-list {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .url-list li {
            padding: 0.75rem 0;
            border-bottom: 1px solid #f1f5f9;
            font-family: 'Courier New', monospace;
            font-size: 0.9rem;
            color: #0f4c81;
        }

        .url-list li:last-child {
            border-bottom: none;
        }

        .url-list li strong {
            color: #0f4c81;
            font-weight: 700;
        }

        .access-card p {
            font-size: 0.95rem;
            color: #64748b;
            margin-bottom: 1.5rem;
            line-height: 1.6;
        }

        .url-example {
            display: flex;
            align-items: center;
            background: linear-gradient(135deg, #f8fafc 0%, #f1f5f9 100%);
            border: 1px solid #e2e8f0;
            border-radius: 10px;
            padding: 1rem 1.25rem;
            font-family: 'SF Mono', 'Fira Code', 'Courier New', monospace;
            font-size: 0.9rem;
            color: #0f4c81;
            gap: 0.75rem;
            margin-bottom: 1rem;
            word-break: break-all;
            transition: all 0.2s ease;
        }

        .url-example:hover {
            border-color: #0f4c81;
            box-shadow: 0 2px 8px rgba(15, 76, 129, 0.1);
        }

        .url-example i { flex-shrink: 0; }
        .url-subdomain { color: #0f4c81; font-weight: 700; }

        .features-section {
            padding: 5rem 2rem;
            max-width: 800px;
            margin: 0 auto;
        }

        .section-title {
            font-size: 1.75rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 1rem;
            letter-spacing: -0.02em;
        }

        .features-list {
            margin-top: 2rem;
        }

        .feature-row {
            display: flex;
            gap: 2rem;
            padding: 2rem 0;
            border-bottom: 1px solid #e2e8f0;
            transition: background 0.3s ease-out, transform 0.3s ease-out;
        }

        .feature-row:hover {
            background: #f8fafc;
            transform: translateX(8px);
        }

        .feature-row:last-child {
            border-bottom: none;
        }

        .feature-number {
            font-size: 3rem;
            font-weight: 800;
            color: #0f4c81;
            line-height: 1;
            min-width: 60px;
        }

        .feature-content h3 {
            font-size: 1.1rem;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 0.5rem;
        }

        .feature-content p {
            font-size: 0.95rem;
            color: #64748b;
            line-height: 1.6;
            margin: 0;
        }

        .clients-section {
            padding: 4rem 0;
            overflow: hidden;
            background: linear-gradient(135deg, #f8fafc 0%, #e2e8f0 100%);
            border-top: 1px solid #cbd5e1;
            border-bottom: 1px solid #cbd5e1;
        }

        .clients-section h2 {
            text-align: center;
            font-size: 1.25rem;
            font-weight: 600;
            color: #0f4c81;
            margin-bottom: 2rem;
            letter-spacing: 0.05em;
            text-transform: uppercase;
        }

        .marquee-container {
            display: flex;
            overflow: hidden;
            width: 100%;
        }

        .marquee-content {
            display: flex;
            animation: marquee 30s linear infinite;
        }

        .marquee-item {
            flex-shrink: 0;
            padding: 0 3rem;
            display: flex;
            align-items: center;
            gap: 0.75rem;
            opacity: 0.9;
            transition: opacity 0.2s;
        }

        .marquee-item:hover {
            opacity: 1;
        }

        .marquee-logo {
            width: 32px;
            height: 32px;
            background: #f1f5f9;
            border-radius: 6px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 0.75rem;
            font-weight: 700;
            color: #0f4c81;
        }

        .marquee-name {
            font-size: 0.9rem;
            font-weight: 500;
            color: #475569;
            white-space: nowrap;
        }

        @keyframes marquee {
            0% { transform: translateX(0); }
            100% { transform: translateX(-50%); }
        }

        .faq-section {
            padding: 5rem 2rem;
            max-width: 900px;
            margin: 0 auto;
            min-width: 900px;
        }

        .faq-section h2 {
            font-size: 1.75rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 2rem;
            letter-spacing: -0.02em;
        }

        .faq-item {
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            margin-bottom: 1rem;
            overflow: hidden;
            background: #fff;
            transition: all 0.2s ease;
            width: 100%;
        }

        .faq-item:hover {
            border-color: #0f4c81;
            box-shadow: 0 2px 8px rgba(15, 76, 129, 0.08);
        }

        .faq-question {
            padding: 1.5rem 2rem;
            cursor: pointer;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-weight: 600;
            color: #0f172a;
            font-size: 1.05rem;
            transition: background 0.2s;
        }

        .faq-question:hover {
            background: #f8fafc;
        }

        .faq-question::after {
            content: '+';
            font-size: 1.75rem;
            color: #0f4c81;
            font-weight: 700;
            flex-shrink: 0;
        }

        .faq-answer {
            padding: 0 2rem 1.5rem;
            color: #64748b;
            line-height: 1.7;
            display: none;
            font-size: 1rem;
        }

        .faq-item.active .faq-answer {
            display: block;
        }

        .faq-item.active .faq-question::after {
            content: '−';
        }

        .security-section {
            padding: 5rem 2rem;
            max-width: 1000px;
            margin: 0 auto;
        }

        .security-section h2 {
            font-size: 1.75rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 0.5rem;
            letter-spacing: -0.02em;
        }

        .security-section p {
            color: #64748b;
            margin-bottom: 3rem;
        }

        .security-grid {
            display: grid;
            grid-template-columns: repeat(2, 1fr);
            gap: 1.5rem;
        }

        .security-item {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 2rem;
            display: flex;
            gap: 1.5rem;
            align-items: flex-start;
            transition: all 0.2s ease;
        }

        .security-item:hover {
            border-color: #0f4c81;
            box-shadow: 0 4px 12px rgba(15, 76, 129, 0.08);
        }

        .security-icon {
            width: 48px;
            height: 48px;
            background: linear-gradient(135deg, #0f4c81 0%, #1a63a3 100%);
            border-radius: 10px;
            display: flex;
            align-items: center;
            justify-content: center;
            font-size: 1.25rem;
            color: #fff;
            flex-shrink: 0;
        }

        .security-content h3 {
            font-size: 1rem;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 0.5rem;
        }

        .security-content p {
            font-size: 0.9rem;
            color: #64748b;
            margin: 0;
            line-height: 1.5;
        }

        .contact-section {
            padding: 5rem 2rem;
            max-width: 1000px;
            margin: 0 auto;
        }

        .contact-section h2 {
            text-align: center;
            font-size: 1.75rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 0.5rem;
            letter-spacing: -0.02em;
        }

        .contact-section p {
            text-align: center;
            color: #64748b;
            margin-bottom: 3rem;
        }

        .contact-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(280px, 1fr));
            gap: 1.5rem;
        }

        .contact-card {
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 12px;
            padding: 2rem;
            position: relative;
            overflow: hidden;
            transition: transform 0.3s ease-out, box-shadow 0.3s ease-out;
        }

        .contact-card:hover {
            transform: translateY(-4px);
            box-shadow: 0 8px 20px rgba(0,0,0,0.08);
        }

        .contact-card::before {
            content: '';
            position: absolute;
            top: 0;
            left: 0;
            width: 4px;
            height: 100%;
            background: linear-gradient(180deg, #0f4c81 0%, #1a63a3 100%);
        }

        .contact-card h3 {
            font-size: 1rem;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 1rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .contact-card p {
            text-align: left;
            color: #64748b;
            margin: 0;
            line-height: 1.6;
        }

        .contact-card .highlight {
            color: #0f4c81;
            font-weight: 600;
        }

        .stats-section {
            background: linear-gradient(135deg, #0f4c81 0%, #1a63a3 100%);
            padding: 4rem 2rem;
            color: #fff;
        }

        .stats-grid {
            display: grid;
            grid-template-columns: repeat(auto-fit, minmax(200px, 1fr));
            gap: 2rem;
            max-width: 1000px;
            margin: 0 auto;
        }

        .stat-item {
            text-align: center;
            transition: transform 0.3s ease-out;
        }

        .stat-item:hover {
            transform: translateY(-4px);
        }

        .stat-number {
            font-size: 3rem;
            font-weight: 800;
            margin-bottom: 0.5rem;
            background: linear-gradient(135deg, #fff 0%, #e0e7ff 100%);
            -webkit-background-clip: text;
            -webkit-text-fill-color: transparent;
            background-clip: text;
        }

        .stat-label {
            font-size: 0.95rem;
            font-weight: 500;
            opacity: 0.9;
        }

        footer {
            background: #fff;
            border-top: 1px solid #e2e8f0;
            padding: 4rem 2rem 2rem;
        }

        .footer-content {
            max-width: 1200px;
            margin: 0 auto;
            display: grid;
            grid-template-columns: 2fr 1fr 1fr 1fr;
            gap: 3rem;
            margin-bottom: 3rem;
        }

        .footer-brand h3 {
            font-size: 1.25rem;
            font-weight: 700;
            color: #0f172a;
            margin-bottom: 0.75rem;
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }

        .footer-brand h3 img {
            height: 28px;
        }

        .footer-brand p {
            font-size: 0.9rem;
            color: #64748b;
            line-height: 1.6;
            margin-bottom: 1rem;
        }

        .footer-brand .tagline {
            font-size: 0.85rem;
            color: #94a3b8;
        }

        .footer-column h4 {
            font-size: 0.9rem;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 1rem;
            text-transform: uppercase;
            letter-spacing: 0.05em;
        }

        .footer-column ul {
            list-style: none;
            padding: 0;
            margin: 0;
        }

        .footer-column li {
            margin-bottom: 0.6rem;
        }

        .footer-column a {
            font-size: 0.9rem;
            color: #64748b;
            text-decoration: none;
            transition: color 0.2s;
        }

        .footer-column a:hover {
            color: #0f4c81;
        }

        .footer-bottom {
            max-width: 1200px;
            margin: 0 auto;
            padding-top: 2rem;
            border-top: 1px solid #e2e8f0;
            display: flex;
            justify-content: space-between;
            align-items: center;
            font-size: 0.85rem;
            color: #94a3b8;
        }

        .footer-bottom-links {
            display: flex;
            gap: 1.5rem;
        }

        .footer-bottom-links a {
            color: #64748b;
            text-decoration: none;
            transition: color 0.2s;
        }

        .footer-bottom-links a:hover {
            color: #0f4c81;
        }

        @media (max-width: 1024px) {
            .enterprise-header { padding: 1.25rem 4rem; }
            .hero-section { padding: 6rem 2rem 4rem; }
            .features-section { padding: 4rem 2rem; }
            .security-section { padding: 4rem 2rem; }
            .contact-section { padding: 4rem 2rem; }
            .faq-section { padding: 4rem 2rem; min-width: auto; }
            .footer-content { gap: 2rem; }
        }

        @media (max-width: 768px) {
            .mobile-menu-toggle { display: block; }
            .nav-links {
                display: none;
                position: absolute;
                top: 100%;
                left: 0;
                right: 0;
                background: #fff;
                flex-direction: column;
                padding: 1rem;
                gap: 1rem;
                border-bottom: 1px solid #e2e8f0;
                box-shadow: 0 4px 12px rgba(0,0,0,0.1);
            }
            .nav-links.active { display: flex; }
            .hero-title { font-size: 2.25rem; }
            .hero-subtitle { font-size: 1rem; }
            #rotating-word {
                font-weight: 700;
                font-size: 1.1em;
            }
            .enterprise-header { padding: 1rem; }
            .hero-section {
                padding: 4rem 1.5rem 3rem;
                grid-template-columns: 1fr;
                gap: 2rem;
                text-align: center;
            }
            .hero-content {
                text-align: center;
            }
            .hero-subtitle {
                max-width: 100%;
            }
            .hero-section::before {
                width: 300px;
                height: 300px;
                top: -10%;
                right: -5%;
            }
            .features-section { padding: 3rem 1.5rem; }
            .stat-number { font-size: 2.25rem; }
            .security-grid {
                grid-template-columns: 1fr;
            }
            .footer-content {
                grid-template-columns: 1fr;
                gap: 2rem;
            }
            .footer-bottom {
                flex-direction: column;
                gap: 1rem;
                text-align: center;
            }
            .stats-grid {
                grid-template-columns: repeat(2, 1fr);
                gap: 1.5rem;
            }
            .contact-grid {
                grid-template-columns: 1fr;
            }
            .faq-question {
                font-size: 0.95rem;
                padding: 1.25rem 1.5rem;
            }
            .faq-answer {
                padding: 0 1.5rem 1.25rem;
                font-size: 0.95rem;
            }
        }

        @media (max-width: 480px) {
            .hero-title { font-size: 1.75rem; }
            .hero-subtitle { font-size: 0.9rem; }
            .hero-badge {
                font-size: 0.65rem;
                padding: 0.3rem 0.6rem;
            }
            .hero-card { padding: 1.5rem; }
            .url-list li { font-size: 0.8rem; }
            .section-title { font-size: 1.5rem; }
            .feature-number { font-size: 2.5rem; min-width: 50px; }
            .feature-content h3 { font-size: 1rem; }
            .feature-content p { font-size: 0.85rem; }
            .stat-number { font-size: 1.75rem; }
            .stat-label { font-size: 0.85rem; }
            .security-item { padding: 1.5rem; }
            .security-icon { width: 40px; height: 40px; font-size: 1rem; }
            .contact-card { padding: 1.5rem; }
            .footer-brand h3 { font-size: 1.1rem; }
            .footer-brand p { font-size: 0.85rem; }
            .footer-column h4 { font-size: 0.85rem; }
            .footer-column a { font-size: 0.85rem; }
        }
    </style>
</head>
<body>

    <!-- Header -->
    <div class="enterprise-header">
        <a href="<?php echo e(url('/')); ?>" class="brand-link">
            <img src="<?php echo e(asset('pala_logo.png')); ?>" alt="PUMP">
        </a>
        <button class="mobile-menu-toggle" onclick="toggleMobileMenu()">
            <i class="bi bi-list"></i>
        </button>
        <div class="nav-links" id="navLinks">
            <a href="#features" onclick="closeMobileMenu()">Features</a>
            <a href="#security" onclick="closeMobileMenu()">Security</a>
            <a href="#faq" onclick="closeMobileMenu()">FAQ</a>
            <a href="#contact" onclick="closeMobileMenu()">Contact</a>
        </div>
    </div>

    <!-- Hero Section -->
    <main class="hero-section">
        <div class="hero-content">
            <div class="hero-badge animate-on-scroll">Palaba Water Utility Management Platform</div>
            <h1 class="hero-title animate-on-scroll delay-100">Manage your water utility<br><em><span id="rotating-word">efficiently.</span></em></h1>
            <p class="hero-subtitle animate-on-scroll delay-200">
                PUMP helps water utility organizations across Ethiopia manage bills, assets, meter readings, and customer accounts in one unified platform.
            </p>
        </div>

        <div class="hero-visual">
            <div class="hero-card animate-on-scroll delay-300">
                <h3>How to access your portal</h3>
                <p>Each water utility has its own secure subdomain. Enter your town's name in the address bar:</p>
                <ul class="url-list">
                    <li><strong>bahirdar</strong>.<?php echo e(config('app.domain')); ?></li>
                    <li><strong>gondar</strong>.<?php echo e(config('app.domain')); ?></li>
                    <li><strong>hawassa</strong>.<?php echo e(config('app.domain')); ?></li>
                </ul>
            </div>
        </div>
    </main>

    <!-- Stats Section -->
    <section class="stats-section">
        <div class="stats-grid">
            <div class="stat-item animate-on-scroll delay-400">
                <div class="stat-number" data-target="20" data-suffix="+">0</div>
                <div class="stat-label">Water Utilities</div>
            </div>
            <div class="stat-item animate-on-scroll delay-400">
                <div class="stat-number" data-target="90" data-suffix="K+">0</div>
                <div class="stat-label">Active Customers</div>
            </div>
            <div class="stat-item animate-on-scroll delay-400">
                <div class="stat-number" data-target="99.9" data-suffix="%">0</div>
                <div class="stat-label">System Uptime</div>
            </div>
            <div class="stat-item animate-on-scroll delay-400">
                <div class="stat-number" data-target="24" data-suffix="/7">0</div>
                <div class="stat-label">Support Available</div>
            </div>
        </div>
    </section>

    <!-- Features Section -->
    <section class="features-section" id="features">
        <h2 class="section-title animate-on-scroll">Why Choose PUMP?</h2>

        <div class="features-list">
            <div class="feature-row animate-on-scroll delay-100">
                <div class="feature-number">01</div>
                <div class="feature-content">
                    <h3>Isolated Data</h3>
                    <p>Each utility's data is fully separated and secure with multi-tenant architecture</p>
                </div>
            </div>
            <div class="feature-row animate-on-scroll delay-200">
                <div class="feature-number">02</div>
                <div class="feature-content">
                    <h3>Telebirr Payments</h3>
                    <p>Pay instantly via Telebirr mobile money integration</p>
                </div>
            </div>
            <div class="feature-row animate-on-scroll delay-300">
                <div class="feature-number">03</div>
                <div class="feature-content">
                    <h3>Real-time Reports</h3>
                    <p>Live billing and collection dashboards for informed decision-making</p>
                </div>
            </div>
            <div class="feature-row animate-on-scroll delay-400">
                <div class="feature-number">04</div>
                <div class="feature-content">
                    <h3>QR Billing</h3>
                    <p>Scan-to-pay QR codes for field workers and on-site collections</p>
                </div>
            </div>
            <div class="feature-row animate-on-scroll delay-500">
                <div class="feature-number">05</div>
                <div class="feature-content">
                    <h3>Instant Processing</h3>
                    <p>Fast bill generation and payment processing with minimal latency</p>
                </div>
            </div>
            <div class="feature-row animate-on-scroll">
                <div class="feature-number">06</div>
                <div class="feature-content">
                    <h3>Bilingual Support</h3>
                    <p>Full support for English and Amharic languages</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Clients Section -->
    <section class="clients-section">
        <h2 class="animate-on-scroll">Trusted by Water Utilities</h2>
        <div class="marquee-container animate-on-scroll delay-100">
            <div class="marquee-content">
                <div class="marquee-item">
                    <div class="marquee-logo">BW</div>
                    <span class="marquee-name">Bahirdar Water Utility</span>
                </div>
                <div class="marquee-item">
                    <div class="marquee-logo">GW</div>
                    <span class="marquee-name">Gondar Water Utility</span>
                </div>
                <div class="marquee-item">
                    <div class="marquee-logo">HW</div>
                    <span class="marquee-name">Hawassa Water Utility</span>
                </div>
                <div class="marquee-item">
                    <div class="marquee-logo">MW</div>
                    <span class="marquee-name">Mekelle Water Utility</span>
                </div>
                <div class="marquee-item">
                    <div class="marquee-logo">DD</div>
                    <span class="marquee-name">Dire Dawa Water Utility</span>
                </div>
                <div class="marquee-item">
                    <div class="marquee-logo">AW</div>
                    <span class="marquee-name">Adama Water Utility</span>
                </div>
                <div class="marquee-item">
                    <div class="marquee-logo">JW</div>
                    <span class="marquee-name">Jimma Water Utility</span>
                </div>
                <div class="marquee-item">
                    <div class="marquee-logo">DW</div>
                    <span class="marquee-name">Dessie Water Utility</span>
                </div>
                <!-- Duplicate for seamless loop -->
                <div class="marquee-item">
                    <div class="marquee-logo">BW</div>
                    <span class="marquee-name">Bahirdar Water Utility</span>
                </div>
                <div class="marquee-item">
                    <div class="marquee-logo">GW</div>
                    <span class="marquee-name">Gondar Water Utility</span>
                </div>
                <div class="marquee-item">
                    <div class="marquee-logo">HW</div>
                    <span class="marquee-name">Hawassa Water Utility</span>
                </div>
                <div class="marquee-item">
                    <div class="marquee-logo">MW</div>
                    <span class="marquee-name">Mekelle Water Utility</span>
                </div>
                <div class="marquee-item">
                    <div class="marquee-logo">DD</div>
                    <span class="marquee-name">Dire Dawa Water Utility</span>
                </div>
                <div class="marquee-item">
                    <div class="marquee-logo">AW</div>
                    <span class="marquee-name">Adama Water Utility</span>
                </div>
                <div class="marquee-item">
                    <div class="marquee-logo">JW</div>
                    <span class="marquee-name">Jimma Water Utility</span>
                </div>
                <div class="marquee-item">
                    <div class="marquee-logo">DW</div>
                    <span class="marquee-name">Dessie Water Utility</span>
                </div>
            </div>
        </div>
    </section>

    <!-- FAQ Section -->
    <section class="faq-section" id="faq">
        <h2 class="animate-on-scroll">Frequently Asked Questions</h2>
        <div class="faq-item animate-on-scroll delay-100">
            <div class="faq-question">How do I access my utility's portal?</div>
            <div class="faq-answer">Enter your town's name as a subdomain (e.g., bahirdar.yourdomain.com) to access your utility's dedicated portal.</div>
        </div>
        <div class="faq-item animate-on-scroll delay-200">
            <div class="faq-question">What payment methods are available?</div>
            <div class="faq-answer">You can pay instantly using Telebirr mobile money integration. Additional payment methods may be available depending on your utility.</div>
        </div>
        <div class="faq-item animate-on-scroll delay-300">
            <div class="faq-question">How do I register for an account?</div>
            <div class="faq-answer">Visit your utility's portal and click on "Register" to create an account. You'll need your customer ID and other details from your water utility.</div>
        </div>
        <div class="faq-item animate-on-scroll delay-400">
            <div class="faq-question">Is my payment information secure?</div>
            <div class="faq-answer">Yes, PUMP uses bank-grade encryption and multi-tenant architecture to ensure your data and payment information is fully secure and isolated.</div>
        </div>
        <div class="faq-item animate-on-scroll delay-500">
            <div class="faq-question">Can I view my payment history?</div>
            <div class="faq-answer">Yes, once logged in, you can view your complete payment history, download receipts, and track your billing status in real-time.</div>
        </div>
    </section>

    <!-- Security Section -->
    <section class="security-section" id="security">
        <h2 class="animate-on-scroll">Enterprise-Grade Security</h2>
        <p class="animate-on-scroll delay-100">Your data is protected with industry-leading security measures</p>
        <div class="security-grid">
            <div class="security-item animate-on-scroll delay-200">
                <div class="security-icon"><i class="bi bi-shield-lock"></i></div>
                <div class="security-content">
                    <h3>Data Encryption</h3>
                    <p>All data encrypted in transit and at rest using AES-256</p>
                </div>
            </div>
            <div class="security-item animate-on-scroll delay-300">
                <div class="security-icon"><i class="bi bi-diagram-3"></i></div>
                <div class="security-content">
                    <h3>Multi-Tenant Isolation</h3>
                    <p>Each utility's data is fully separated and secure</p>
                </div>
            </div>
            <div class="security-item animate-on-scroll delay-400">
                <div class="security-icon"><i class="bi bi-check-circle"></i></div>
                <div class="security-content">
                    <h3>Compliance Ready</h3>
                    <p>Built to meet regulatory compliance standards</p>
                </div>
            </div>
            <div class="security-item animate-on-scroll delay-500">
                <div class="security-icon"><i class="bi bi-clock-history"></i></div>
                <div class="security-content">
                    <h3>24/7 Monitoring</h3>
                    <p>Continuous security monitoring and threat detection</p>
                </div>
            </div>
        </div>
    </section>

    <!-- Contact Section -->
    <section class="contact-section" id="contact">
        <h2 class="animate-on-scroll">Need Help?</h2>
        <p class="animate-on-scroll delay-100">Our support team is here to assist you</p>
        <div class="contact-grid">
            <div class="contact-card animate-on-scroll delay-200">
                <h3><i class="bi bi-envelope"></i> Email Support</h3>
                <p>Contact us at <span class="highlight">support@pump.et</span> for any questions or assistance with your account.</p>
            </div>
            <div class="contact-card animate-on-scroll delay-300">
                <h3><i class="bi bi-telephone"></i> Phone Support</h3>
                <p>Call us at <span class="highlight">0955886709</span> during business hours for immediate assistance.</p>
            </div>
            <div class="contact-card animate-on-scroll delay-400">
                <h3><i class="bi bi-clock"></i> Working Hours</h3>
                <p>Monday - Friday: <span class="highlight">8:00 AM - 6:00 PM</span><br>Saturday: <span class="highlight">9:00 AM - 1:00 PM</span></p>
            </div>
        </div>
    </section>

    <!-- Footer -->
    <footer>
        <div class="footer-content">
            <div class="footer-brand">
                <h3>
                    <img src="<?php echo e(asset('pala_logo.png')); ?>" alt="PUMP">
                </h3>
                <p>An innovative and reliable water utility management platform built for efficiency and reliability across Ethiopia.</p>
                <p class="tagline"><?php echo e(__('app.tagline')); ?></p>
            </div>
            <div class="footer-column">
                <h4>Product</h4>
                <ul>
                    <li><a href="#">Features</a></li>
                    <li><a href="#">Pricing</a></li>
                    <li><a href="#">Security</a></li>
                    <li><a href="#">Integrations</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h4>Company</h4>
                <ul>
                    <li><a href="#">About Us</a></li>
                    <li><a href="#">Careers</a></li>
                    <li><a href="#">Blog</a></li>
                    <li><a href="#">Partners</a></li>
                </ul>
            </div>
            <div class="footer-column">
                <h4>Support</h4>
                <ul>
                    <li><a href="#">Help Center</a></li>
                    <li><a href="#">Documentation</a></li>
                    <li><a href="#">Contact Us</a></li>
                    <li><a href="#">Status</a></li>
                </ul>
            </div>
        </div>
        <div class="footer-bottom">
            <p>&copy; <?php echo e(date('Y')); ?> <?php echo e(__('app.app_name')); ?>. All rights reserved.</p>
            <div class="footer-bottom-links">
                <a href="#">Privacy Policy</a>
                <a href="#">Terms of Service</a>
                <a href="#">Cookie Policy</a>
            </div>
        </div>
    </footer>

    <script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
    <script>
        function toggleMobileMenu() {
            const navLinks = document.getElementById('navLinks');
            navLinks.classList.toggle('active');
        }

        function closeMobileMenu() {
            const navLinks = document.getElementById('navLinks');
            navLinks.classList.remove('active');
        }

        document.querySelectorAll('.faq-question').forEach(question => {
            question.addEventListener('click', () => {
                const item = question.parentElement;
                item.classList.toggle('active');
            });
        });

        // Count-up animation for stat numbers
        function animateCountUp(element, target, suffix, duration) {
            const startTime = performance.now();
            const isDecimal = target % 1 !== 0;

            // Ease-out function for smooth animation
            function easeOut(t) {
                return 1 - Math.pow(1 - t, 3);
            }

            function update(currentTime) {
                const elapsed = currentTime - startTime;
                const progress = Math.min(elapsed / duration, 1);
                const easedProgress = easeOut(progress);
                const current = target * easedProgress;

                if (progress < 1) {
                    element.textContent = isDecimal ? current.toFixed(1) + suffix : Math.floor(current) + suffix;
                    requestAnimationFrame(update);
                } else {
                    element.textContent = isDecimal ? target.toFixed(1) + suffix : Math.floor(target) + suffix;
                }
            }

            requestAnimationFrame(update);
        }

        // Intersection Observer for scroll-triggered animations
        const observerOptions = {
            root: null,
            rootMargin: '0px',
            threshold: 0.1
        };

        const animationObserver = new IntersectionObserver((entries) => {
            entries.forEach(entry => {
                if (entry.isIntersecting) {
                    entry.target.classList.add('animate-fade-in-up');
                    animationObserver.unobserve(entry.target);
                }
            });
        }, observerOptions);

        // Initialize animations on page load
        function initializeAnimations() {
            // Observe all elements with animate-on-scroll class
            document.querySelectorAll('.animate-on-scroll').forEach(el => {
                animationObserver.observe(el);
            });

            // Initialize count-up animations when stats section comes into view
            const statsSection = document.querySelector('.stats-section');
            const statsObserver = new IntersectionObserver((entries) => {
                entries.forEach(entry => {
                    if (entry.isIntersecting) {
                        const statNumbers = document.querySelectorAll('.stat-number[data-target]');
                        statNumbers.forEach(stat => {
                            const target = parseFloat(stat.getAttribute('data-target'));
                            const suffix = stat.getAttribute('data-suffix') || '';
                            const duration = 2000; // 2 seconds
                            animateCountUp(stat, target, suffix, duration);
                        });
                        statsObserver.unobserve(entry.target);
                    }
                });
            }, observerOptions);

            if (statsSection) {
                statsObserver.observe(statsSection);
            }

            // Rotating word animation for hero title
            const rotatingWord = document.getElementById('rotating-word');
            if (rotatingWord) {
                const words = ['efficiently.', 'securely.', 'seamlessly.', 'effectively.', 'reliably.'];
                let wordIndex = 0;
                let charIndex = 0;
                let isDeleting = false;
                const typingSpeed = 100;
                const deletingSpeed = 50;
                const pauseDuration = 2000;

                function typeWord() {
                    const currentWord = words[wordIndex];

                    if (isDeleting) {
                        rotatingWord.textContent = currentWord.substring(0, charIndex - 1);
                        charIndex--;
                    } else {
                        rotatingWord.textContent = currentWord.substring(0, charIndex + 1);
                        charIndex++;
                    }

                    let speed = isDeleting ? deletingSpeed : typingSpeed;

                    if (!isDeleting && charIndex === currentWord.length) {
                        speed = pauseDuration;
                        isDeleting = true;
                    } else if (isDeleting && charIndex === 0) {
                        isDeleting = false;
                        wordIndex = (wordIndex + 1) % words.length;
                    }

                    setTimeout(typeWord, speed);
                }

                // Start the typing animation after a delay
                setTimeout(typeWord, 1000);
            }
        }

        // Initialize on both standard load and turbo load
        if (document.readyState === 'loading') {
            document.addEventListener('DOMContentLoaded', initializeAnimations);
        } else {
            initializeAnimations();
        }

        // Also listen for turbo:load if Turbo is being used
        document.addEventListener('turbo:load', initializeAnimations);
    </script>
</body>
</html>
<?php /**PATH C:\Projects\palabapay\resources\views/public/landing.blade.php ENDPATH**/ ?>