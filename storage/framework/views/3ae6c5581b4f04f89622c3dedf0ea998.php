<!DOCTYPE html>
<html lang="<?php echo e(app()->getLocale()); ?>" dir="<?php echo e($locale_direction ?? 'ltr'); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="google" content="notranslate">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo $__env->yieldContent('title', __('app.app_name')); ?></title>
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
    <script>
        const __sidebarCollapsed = localStorage.getItem('sidebarCollapsed') === 'true';
        document.documentElement.classList.toggle('sidebar-collapsed', __sidebarCollapsed);
    </script>
    <link rel="preload" as="image" href="<?php echo e(asset('pala_logo.png')); ?>">
    <link rel="icon" type="image/png" href="<?php echo e(asset('pala_logo.png')); ?>">
    <link rel="apple-touch-icon" href="<?php echo e(asset('pala_logo.png')); ?>">
    <link rel="manifest" href="<?php echo e(asset('manifest.json')); ?>">
    <meta name="theme-color" content="#0f4c81">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        :root {
            --accent: #0f4c81; /* navy */
            --accent-2: #d6a203; /* gold */
            --sidebar-width: 240px;
            --sidebar-width-collapsed: 72px;
            --header-height: 56px;
        }
        body {
            background: #f5f7fb;
            color: #0f172a;
            transition: opacity 0.2s ease;
        }

        /* Page loading animation for all navigation */
        body.page-transition {
            opacity: 0.8;
        }

        body.page-transition::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--accent), var(--accent-2), var(--accent));
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
            z-index: 9999;
        }

        @keyframes loading {
            0% { background-position: 200% 0; }
            100% { background-position: -200% 0; }
        }

        /* Turbo loading states */
        body.page-loading {
            opacity: 0.9;
        }

        body.page-loading::before {
            content: '';
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: 3px;
            background: linear-gradient(90deg, var(--accent), var(--accent-2), var(--accent));
            background-size: 200% 100%;
            animation: loading 1.5s infinite;
            z-index: 9999;
        }

        /* Turbo progress bar */
        .turbo-progress-bar {
            height: 3px;
            background: linear-gradient(90deg, var(--accent), var(--accent-2));
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            z-index: 9999;
            transition: width 0.3s ease;
        }
        .layout-wrapper {
            min-height: 100vh;
            padding: 0;
        }
        
        /* Global Header */
        .global-header {
            position: fixed;
            top: 0;
            left: 0;
            right: 0;
            height: var(--header-height);
            background: #fff;
            border-bottom: 1px solid #e2e8f0;
            display: flex;
            align-items: center;
            justify-content: space-between;
            padding: 0 1.5rem;
            z-index: 1060;
            box-shadow: 0 1px 2px rgba(0,0,0,0.04);
        }
        .global-header-brand {
            display: flex;
            align-items: center;
            gap: 0.75rem;
            margin-right: 2rem;
        }
        .global-header-brand img {
            height: 32px;
            object-fit: contain;
            border-radius: 6px;
        }
        .global-header-brand-text {
            font-size: 0.95rem;
            font-weight: 700;
            color: #0f172a;
        }
        .global-header-search {
            flex: 1;
            max-width: 400px;
        }
        .global-header-search input {
            background: #f1f5f9;
            border: 1px solid transparent;
            border-radius: 6px;
            padding: 0.5rem 0.75rem 0.5rem 2.25rem;
            font-size: 0.875rem;
            width: 100%;
            transition: all 0.15s ease;
        }
        .global-header-search input:focus {
            background: #fff;
            border-color: var(--accent);
            outline: none;
            box-shadow: 0 0 0 3px rgba(15,76,129,0.1);
        }
        .global-header-search-wrapper {
            position: relative;
        }
        .global-header-search-wrapper i {
            position: absolute;
            left: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            color: #94a3b8;
            font-size: 0.875rem;
        }
        .global-header-right {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .global-header-icon-btn {
            background: none;
            border: none;
            padding: 0.5rem;
            border-radius: 6px;
            color: #64748b;
            cursor: pointer;
            transition: all 0.15s ease;
            position: relative;
        }
        .global-header-icon-btn:hover {
            background: #f1f5f9;
            color: #0f172a;
        }
        .global-header-icon-btn .badge {
            position: absolute;
            top: 0.25rem;
            right: 0.25rem;
            width: 8px;
            height: 8px;
            background: #ef4444;
            border-radius: 50%;
            border: 2px solid #fff;
        }
        
        /* Sidebar */
        .sidebar {
            position: fixed;
            inset: var(--header-height) auto 0 0;
            width: var(--sidebar-width);
            background: #fff;
            background-image: 
                linear-gradient(rgba(148, 163, 184, 0.04) 1px, transparent 1px),
                linear-gradient(90deg, rgba(148, 163, 184, 0.04) 1px, transparent 1px);
            background-size: 40px 40px;
            color: #1e293b;
            display: flex;
            flex-direction: column;
            transition: transform 0.3s ease, width 0.2s ease;
            overflow-y: auto;
            box-shadow: 2px 0 12px rgba(0,0,0,0.06);
            border-right: 1px solid #e2e8f0;
            z-index: 1050;
            padding-top: 1rem;
        }
        .sidebar.collapsed, .sidebar-collapsed .sidebar { width: var(--sidebar-width-collapsed); }
        .sidebar a {
            color: #475569;
            text-decoration: none;
            display: block;
            padding: 0.65rem 0.85rem;
            border-radius: 6px;
            margin: 0.15rem 0.5rem;
            display: flex;
            align-items: center;
            gap: 0.6rem;
            font-size: 0.875rem;
            font-weight: 500;
            transition: all 0.15s ease;
        }
        .sidebar a.active, .sidebar a:hover {
            background: #0f4c81;
            color: #fff;
            box-shadow: 0 1px 2px rgba(15,76,129,0.2);
        }
        .content {
            padding: calc(var(--header-height) + 1.5rem) clamp(1.25rem, 2vw + 0.5rem, 2.5rem) clamp(1.25rem, 2vw + 0.5rem, 2.5rem);
            flex: 1;
            transition: margin-left 0.2s ease;
            margin-left: var(--sidebar-width);
        }
        .sidebar-collapsed .content { margin-left: var(--sidebar-width-collapsed); }
        .content .card { border: 1px solid #e2e8f0; border-radius: 12px; background: #fff; }
        .badge.text-bg-success { background: #198754 !important; }
        .btn-primary { background: var(--accent); border-color: var(--accent); }
        .btn-primary:hover { background: #1a63a3; border-color: #1a63a3; }
        .sidebar.collapsed .sidebar-label, .sidebar-collapsed .sidebar-label { display: none; }
        .sidebar-submenu-toggle {
            color: #475569;
            text-decoration: none;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.65rem 0.85rem;
            border-radius: 6px;
            margin: 0.15rem 0.5rem;
            cursor: pointer;
            background: none;
            border: none;
            width: calc(100% - 1rem);
            text-align: left;
            font-size: 0.875rem;
            font-weight: 500;
            justify-content: space-between;
            transition: all 0.15s ease;
        }
        .sidebar-submenu-toggle:hover {
            background: #0f4c81;
            color: #fff;
            box-shadow: 0 1px 2px rgba(15,76,129,0.2);
        }
        .sidebar-submenu-toggle.open {
            background: #f1f5f9;
            color: #0f172a;
        }
        .sidebar-submenu-toggle.open.active-submenu,
        .sidebar-submenu-toggle.active-submenu {
            background: #0f4c81;
            color: #fff;
            box-shadow: 0 1px 2px rgba(15,76,129,0.2);
        }
        .sidebar-submenu-toggle .toggle-left {
            display: flex;
            align-items: center;
            gap: 0.5rem;
        }
        .sidebar-submenu-toggle .chevron {
            transition: transform 0.2s ease;
            flex-shrink: 0;
            opacity: 0.6;
        }
        .sidebar-submenu-toggle.open .chevron { transform: rotate(180deg); }
        .sidebar-collapsed .sidebar-submenu-toggle .chevron,
        .sidebar.collapsed .sidebar-submenu-toggle .chevron { display: none; }
        /* Center the icon when collapsed, match regular link alignment */
        .sidebar-collapsed .sidebar-submenu-toggle,
        .sidebar.collapsed .sidebar-submenu-toggle {
            justify-content: center;
            padding: 0.65rem 0;
            width: calc(100% - 1rem);
            color: #0f4c81;
        }
        .sidebar-collapsed .sidebar-submenu-toggle.active-submenu,
        .sidebar.collapsed .sidebar-submenu-toggle.active-submenu {
            color: #fff;
        }
        .sidebar-collapsed .sidebar-submenu-toggle:hover,
        .sidebar.collapsed .sidebar-submenu-toggle:hover {
            background: #0f4c81;
            color: #fff;
        }
        .sidebar-collapsed .sidebar-submenu-toggle .toggle-left,
        .sidebar.collapsed .sidebar-submenu-toggle .toggle-left {
            justify-content: center;
        }
        .sidebar-submenu {
            overflow: hidden;
            max-height: 0;
            transition: max-height 0.25s ease;
        }
        .sidebar-submenu.open { max-height: var(--submenu-height, 400px); }
        .sidebar-submenu a {
            padding: 0.5rem 0.85rem 0.5rem 2.5rem;
            font-size: 0.85rem;
            color: #64748b;
        }
        .sidebar-submenu a:hover, .sidebar-submenu a.active {
            color: #fff;
        }
        .sidebar-collapsed .sidebar-submenu,
        .sidebar.collapsed .sidebar-submenu { display: none; }
        .sidebar .toggle-btn { color: #0f172a; }

        /* ── Flyout submenus (collapsed sidebar) ────────────────────────── */
        .sidebar-flyout {
            position: fixed;
            left: var(--sidebar-width-collapsed);
            top: 0;
            min-width: 180px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-left: none;
            border-radius: 0 6px 6px 0;
            box-shadow: 3px 0 8px rgba(15,23,42,0.06);
            z-index: 1049;
            padding: 0.25rem 0;
            pointer-events: none;
            opacity: 0;
            transform: translateX(-4px);
            transition: opacity 0.12s ease, transform 0.12s ease;
        }
        .sidebar-flyout.visible {
            pointer-events: auto;
            opacity: 1;
            transform: translateX(0);
        }
        .sidebar-flyout-label {
            padding: 0.4rem 0.75rem 0.3rem;
            font-size: 0.68rem;
            font-weight: 700;
            text-transform: uppercase;
            letter-spacing: 0.06em;
            color: #0f4c81;
        }
        .sidebar-flyout a {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            padding: 0.45rem 0.75rem;
            margin-left: 1.5rem !important;
            margin-right: 0.5rem;
            font-size: 0.85rem;
            font-weight: 500;
            color: #64748b;
            text-decoration: none;
            transition: color 0.1s;
            white-space: nowrap;
            border-radius: 6px;
            position: relative;
        }
        .sidebar-flyout a::before {
            content: '';
            position: absolute;
            inset: 0;
            background: #0f4c81;
            opacity: 0;
            border-radius: 6px;
            transition: opacity 0.1s;
            z-index: -1;
        }
        .sidebar-flyout a:hover::before, .sidebar-flyout a.active::before {
            opacity: 1;
        }
        .sidebar-flyout a:hover, .sidebar-flyout a.active {
            color: #fff;
        }
        .sidebar-flyout a.active::before {
            box-shadow: 0 1px 2px rgba(15,76,129,0.2);
        }
        .sidebar-flyout a.active {
            font-weight: 600;
        }
        /* Override global sidebar a.active background for flyout */
        .sidebar-flyout a.active {
            background: transparent !important;
            box-shadow: none !important;
        }
        /* Safe-triangle bridge */
        .sidebar-flyout::before {
            content: '';
            position: absolute;
            left: -12px;
            top: 0;
            width: 12px;
            height: 100%;
        }
        .sidebar .logout-form {
            border-top: 1px solid #e2e8f0;
            padding: 1rem 0.5rem 0.75rem;
            margin-top: 0.75rem;
        }
        .sidebar .sidebar-links {
            flex: 1;
            display: flex;
            flex-direction: column;
            gap: 0.15rem;
        }
        .sidebar .logout-btn {
            border-color: #cbd5e1;
            color: #475569;
            background: #fff;
        }
        .sidebar .logout-btn:hover {
            background: #f1f5f9;
            color: #0f172a;
            border-color: #94a3b8;
        }
        .sidebar-collapsed .logout-btn {
            justify-content: center;
        }
        .sidebar-collapsed .logout-btn .sidebar-label { display: none; }
        .content-header {
            position: sticky;
            top: var(--header-height);
            z-index: 100;
            background: #f5f7fb;
            padding-top: 0.75rem;
        }
        .breadcrumb {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            font-size: 0.875rem;
            color: #6b7280;
            margin-bottom: 0.5rem;
        }
        .breadcrumb a { color: #6b7280; text-decoration: none; }
        .breadcrumb a:hover { color: var(--accent); }
        .breadcrumb .active { color: #374151; font-weight: 500; }
        .breadcrumb .separator { color: #9ca3af; }
        .lang-dropdown-item.active { background: var(--accent); color: #fff; }
        /* User dropdown polish */
        #userMenu { font-size: 0.875rem; }
        #userMenu .dropdown-menu { border: 1px solid #e2e8f0; border-radius: 8px; box-shadow: 0 4px 16px rgba(15,23,42,0.08); }
        .user-info-header { padding: 0.6rem 1rem; border-bottom: 1px solid #f1f5f9; }
        .user-info-header .fw-semibold { font-size: 0.875rem; }
        .user-info-header small { color: #94a3b8; }

        /* Mobile responsive styles */
        @media (max-width: 992px) {
            .sidebar {
                transform: translateX(-100%);
                inset: var(--header-height) auto 0 0;
            }
            .sidebar.mobile-open {
                transform: translateX(0);
            }
            .content {
                margin-left: 0 !important;
                padding-top: calc(var(--header-height) + 1.5rem);
            }
            .sidebar-overlay {
                display: none;
                position: fixed;
                inset: 0;
                background: rgba(0, 0, 0, 0.5);
                z-index: 1040;
            }
            .sidebar-overlay.active {
                display: block;
            }
            .global-header-search {
                display: none;
            }
            #sidebarToggle {
                display: inline-flex !important;
            }
        }

        @media (max-width: 768px) {
            .content { padding: calc(var(--header-height) + 1rem) 1rem 1rem; }
            .content-header {
                flex-direction: column-reverse !important;
                align-items: flex-start !important;
                gap: 0.75rem;
            }
            #header-title { width: 100%; order: 2 !important; }
            #header-actions { width: 100%; flex-wrap: wrap; justify-content: flex-end; gap: 0.5rem !important; order: 1 !important; }
            .global-header-brand-text { display: none; }
            .content-header h1 { font-size: 1.25rem; }
            .breadcrumb { font-size: 0.8rem; }
            .table-responsive { overflow-x: auto; -webkit-overflow-scrolling: touch; }
            .admin-table, .worker-table { min-width: 600px; }
        }
        @media (max-width: 576px) {
            .content { padding: calc(var(--header-height) + 0.75rem) 0.75rem 0.75rem; }
            .content-header { flex-direction: column !important; align-items: flex-start !important; padding: 0.5rem 0 !important; gap: 0.5rem !important; border-bottom: none !important; }
            .content-header > div:first-child { width: 100%; order: 2; }
            .content-header > div:last-child { width: 100%; display: flex; justify-content: flex-end; gap: 0.25rem !important; order: 1; }
            .content-header h1 { font-size: 1.25rem; margin-bottom: 0; }
            .breadcrumb { display: none; }
            .content-header .btn { font-size: 0.75rem; padding: 0.25rem 0.5rem; }
            .btn-sm { font-size: 0.75rem; padding: 0.25rem 0.5rem; }
            #sidebarToggle { width: 26px !important; height: 26px !important; padding: 0.2rem; }
            #sidebarToggle svg { width: 12px; height: 12px; }
        }
    </style>
</head>
<body>
<div class="layout-wrapper">
    <!-- Global Header -->
    <header class="global-header">
        <div class="global-header-brand">
            <img src="<?php echo e(asset('pala_logo.png')); ?>" alt="PUMP" />
        </div>
        
        <div class="global-header-search">
            <div class="global-header-search-wrapper">
                <i class="bi bi-search"></i>
                <input type="text" placeholder="Search..." />
            </div>
        </div>
        
        <div class="global-header-right">
            
            <button class="global-header-icon-btn" title="Notifications">
                <i class="bi bi-bell fs-5"></i>
                <span class="badge"></span>
            </button>
            
            
            <div class="dropdown">
                <button class="global-header-icon-btn dropdown-toggle d-flex align-items-center gap-1" type="button" id="langDropdown" data-bs-toggle="dropdown" aria-expanded="false">
                    <?php if(app()->getLocale() === 'en'): ?>
                        <img src="<?php echo e(asset('flags/us.svg')); ?>" alt="US" class="rounded-1" style="width:20px;height:14px;object-fit:cover;">
                    <?php else: ?>
                        <img src="<?php echo e(asset('flags/et.svg')); ?>" alt="ET" class="rounded-1" style="width:20px;height:14px;object-fit:cover;">
                    <?php endif; ?>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="langDropdown">
                    <li>
                        <form method="POST" action="<?php echo e(route('locale.switch')); ?>" class="m-0">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="locale" value="en">
                            <button type="submit" class="dropdown-item lang-dropdown-item d-flex align-items-center gap-2 <?php echo e(app()->getLocale() === 'en' ? 'active' : ''); ?>">
                                <img src="<?php echo e(asset('flags/us.svg')); ?>" alt="US" class="rounded-1" style="width:24px;height:16px;object-fit:cover;"> English
                            </button>
                        </form>
                    </li>
                    <li>
                        <form method="POST" action="<?php echo e(route('locale.switch')); ?>" class="m-0">
                            <?php echo csrf_field(); ?>
                            <input type="hidden" name="locale" value="am">
                            <button type="submit" class="dropdown-item lang-dropdown-item d-flex align-items-center gap-2 <?php echo e(app()->getLocale() === 'am' ? 'active' : ''); ?>">
                                <img src="<?php echo e(asset('flags/et.svg')); ?>" alt="ET" class="rounded-1" style="width:24px;height:16px;object-fit:cover;"> አማርኛ
                            </button>
                        </form>
                    </li>
                </ul>
            </div>

            <?php if(auth()->guard()->check()): ?>
            <?php
                $accountRoute = null;
                if (auth()->user()->hasRole('super-admin') && Route::has('super.account.edit')) {
                    $accountRoute = route('super.account.edit');
                } elseif (auth()->user()->hasRole('admin') && Route::has('account.edit')) {
                    $accountRoute = route('account.edit');
                }
            ?>
            <div class="dropdown">
                <button class="global-header-icon-btn dropdown-toggle d-flex align-items-center gap-1" type="button" id="userMenu" data-bs-toggle="dropdown" aria-expanded="false" title="<?php echo e(auth()->user()->name); ?>">
                    <i class="bi bi-person-circle fs-5"></i>
                </button>
                <ul class="dropdown-menu dropdown-menu-end" aria-labelledby="userMenu" id="userMenu">
                    <li class="user-info-header">
                        <div class="text-muted small mb-1"><?php echo e(__('app.nav.signed_in_as')); ?></div>
                        <div class="fw-semibold text-dark"><?php echo e(auth()->user()->name); ?></div>
                        <div class="text-muted small"><?php echo e(auth()->user()->email); ?></div>
                        <?php if(auth()->user()->roles->isNotEmpty()): ?>
                            <div class="mt-1">
                                <span class="badge bg-secondary" style="font-size:0.7rem;">
                                    <?php echo e(ucfirst(str_replace('-', ' ', auth()->user()->roles->first()->name))); ?>

                                </span>
                            </div>
                        <?php endif; ?>
                    </li>
                    <?php if($accountRoute): ?>
                        <li><a class="dropdown-item" href="<?php echo e($accountRoute); ?>"><?php echo e(__('app.nav.account')); ?></a></li>
                    <?php endif; ?>
                    <?php if(auth()->user()->hasRole('super-admin')): ?>
                        <li><a class="dropdown-item" href="<?php echo e(route('super.mfa.setup')); ?>"><?php echo e(__('app.nav.manage_mfa')); ?></a></li>
                    <?php endif; ?>
                    <li><hr class="dropdown-divider"></li>
                    <li>
                        <form method="POST" action="<?php echo e(route('logout')); ?>" class="px-3 py-1">
                            <?php echo csrf_field(); ?>
                            <button type="submit" class="btn btn-sm btn-outline-danger w-100"><?php echo e(__('app.nav.logout')); ?></button>
                        </form>
                    </li>
                </ul>
            </div>
            <?php endif; ?>
        </div>
    </header>
    
    <!-- Mobile sidebar overlay -->
    <div class="sidebar-overlay" id="sidebarOverlay"></div>
    <nav class="sidebar" id="sidebar">
        <div class="px-2 d-flex flex-column h-100">
            <div class="sidebar-links">
                <?php echo $__env->make('layouts._sidebar', array_diff_key(get_defined_vars(), ['__data' => 1, '__path' => 1]))->render(); ?>
            </div>
            <form method="POST" action="<?php echo e(route('logout')); ?>" class="logout-form">
                <?php echo csrf_field(); ?>
                <button type="submit" class="logout-btn btn w-100 d-flex align-items-center justify-content-center gap-2" title="Logout" data-bs-toggle="tooltip" data-bs-placement="right" aria-label="Logout">
                    <i class="bi bi-box-arrow-right"></i>
                    <span class="sidebar-label"><?php echo e(__('app.nav.logout')); ?></span>
                </button>
            </form>
        </div>
    </nav>
    <main class="content" id="main-content">
        <?php if (! (View::hasSection('hide-page-header'))): ?>
        <div class="content-header d-flex justify-content-between flex-wrap flex-md-nowrap align-items-center pb-2 mb-3 border-bottom">
            <div id="header-title">
                <?php echo $__env->yieldContent('breadcrumb'); ?>
                <h1 class="h4 mb-0"><?php echo $__env->yieldContent('page-title', 'Dashboard'); ?></h1>
            </div>
            <div class="d-flex align-items-center gap-1" id="header-actions">

                
                <button class="btn btn-outline-secondary btn-sm p-1 d-flex align-items-center justify-content-center" id="sidebarToggle" type="button" aria-label="Toggle sidebar" title="Toggle sidebar" style="width:32px;height:32px;">
                    <svg xmlns="http://www.w3.org/2000/svg" width="16" height="16" viewBox="0 0 16 16" id="sidebarToggleIcon">
                        <path fill="none" stroke="currentColor" stroke-width="1.5" d="M1 1h3v14H1a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1zm4 0h10a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H5V1z"/><rect x="1" y="1" width="3" height="14" fill="currentColor"/>
                    </svg>
                </button>

                <?php echo $__env->yieldContent('actions'); ?>
            </div>
        </div>
        <?php endif; ?>

        <?php if(session('status')): ?>
            <div style="display:flex;align-items:center;gap:0.6rem;background:#dcfce7;border:1px solid #bbf7d0;border-radius:8px;padding:0.65rem 1rem;font-size:0.85rem;color:#166534;margin-bottom:1rem;">
                <i class="bi bi-check-circle-fill"></i>
                <div><?php echo e(session('status')); ?></div>
            </div>
        <?php endif; ?>
        <?php if(session('portal_url')): ?>
            <div style="display:flex;align-items:center;gap:0.75rem;background:#eff6ff;border:1px solid #bfdbfe;border-radius:8px;padding:0.65rem 1rem;font-size:0.85rem;color:#1e40af;margin-bottom:1rem;">
                <i class="bi bi-globe2 flex-shrink-0"></i>
                <div>
                    Portal is live at
                    <a href="<?php echo e(session('portal_url')); ?>" target="_blank"
                       style="color:#1d4ed8;font-weight:600;text-decoration:none;display:inline-flex;align-items:center;gap:0.3rem;">
                        <?php echo e(session('portal_label')); ?>

                        <i class="bi bi-arrow-up-right-circle" style="font-size:0.9rem;"></i>
                    </a>
                </div>
            </div>
        <?php endif; ?>
        <?php if(!isset($hideGlobalErrors) && isset($errors) && $errors->any()): ?>
            <div class="alert-danger-custom d-flex align-items-start gap-3 mb-4" style="background-color: #fef2f2; border: 1px solid #fecaca; color: #991b1b; border-radius: 8px; padding: 1rem; box-shadow: 0 1px 2px rgba(0,0,0,0.05);">
                <i class="bi bi-exclamation-circle-fill" style="font-size: 1.1rem; line-height: 1; margin-top: 0.1rem;"></i>
                <div style="flex: 1;">
                    <?php if($errors->count() === 1): ?>
                        <div style="font-weight: 500; font-size: 0.9rem;"><?php echo $errors->first(); ?></div>
                    <?php else: ?>
                        <div style="font-weight: 600; font-size: 0.9rem; margin-bottom: 0.4rem;">
                            <?php echo e(__('app.messages.multiple_errors') ?? 'Please correct the following errors:'); ?>

                        </div>
                        <ul class="mb-0" style="padding-left: 1.25rem; font-size: 0.875rem; display: flex; flex-direction: column; gap: 0.25rem;">
                            <?php $__currentLoopData = $errors->all(); $__env->addLoop($__currentLoopData); foreach($__currentLoopData as $error): $__env->incrementLoopIndices(); $loop = $__env->getLastLoop(); ?>
                                <li><?php echo $error; ?></li>
                            <?php endforeach; $__env->popLoop(); $loop = $__env->getLastLoop(); ?>
                        </ul>
                    <?php endif; ?>
                </div>
            </div>
        <?php endif; ?>
        <?php echo $__env->yieldContent('content'); ?>
    </main>
</div>
<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<?php echo app('Illuminate\Foundation\Vite')(['resources/js/utils.js', 'resources/js/toast.js', 'resources/js/httpClient.js', 'resources/js/formHandler.js']); ?>
<script>
    const sidebar = document.getElementById('sidebar');
    const toggle = document.getElementById('sidebarToggle');
    const toggleIcon = document.getElementById('sidebarToggleIcon');
    const sidebarOverlay = document.getElementById('sidebarOverlay');
    const STORAGE_KEY = 'sidebarCollapsed';

    // Check if mobile
    const isMobile = () => window.innerWidth <= 992;

    // Icons for expanded and collapsed states
    // Expanded: Left panel filled, with partition line
    const iconExpanded = '<path fill="none" stroke="currentColor" stroke-width="1.5" d="M1 1h3v14H1a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1zm4 0h10a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H5V1z"/><rect x="1" y="1" width="3" height="14" fill="currentColor"/>';
    // Collapsed: Both panels empty, with partition line
    const iconCollapsed = '<path fill="none" stroke="currentColor" stroke-width="1.5" d="M1 1h3v14H1a1 1 0 0 1-1-1V2a1 1 0 0 1 1-1zm4 0h10a1 1 0 0 1 1 1v12a1 1 0 0 1-1 1H5V1z"/>';

    // apply initial state from storage (also set on <html> before paint)
    const initialCollapsed = document.documentElement.classList.contains('sidebar-collapsed');
    if (initialCollapsed && !isMobile()) {
        sidebar.classList.add('collapsed');
        toggleIcon.innerHTML = iconCollapsed;
    }

    // Mobile sidebar toggle
    const toggleMobileSidebar = () => {
        if (isMobile()) {
            sidebar.classList.toggle('mobile-open');
            sidebarOverlay?.classList.toggle('active');
        } else {
            const collapsed = sidebar.classList.toggle('collapsed');
            toggleIcon.innerHTML = collapsed ? iconCollapsed : iconExpanded;
            localStorage.setItem(STORAGE_KEY, collapsed);
            document.documentElement.classList.toggle('sidebar-collapsed', collapsed);
            refreshTooltips(collapsed);
            // Update active-submenu classes based on new collapsed state
            document.querySelectorAll('.sidebar-submenu-toggle').forEach(toggle => {
                const submenuId = toggle.id.replace('Toggle', 'Submenu');
                const submenu = document.getElementById(submenuId);
                if (submenu) {
                    const hasActiveChild = submenu.querySelector('a.active') !== null;
                    if (hasActiveChild) {
                        toggle.classList.toggle('active-submenu', collapsed || !toggle.classList.contains('open'));
                    }
                }
            });
        }
    };

    // Close mobile sidebar when clicking overlay
    sidebarOverlay?.addEventListener('click', () => {
        sidebar.classList.remove('mobile-open');
        sidebarOverlay.classList.remove('active');
    });

    // Close mobile sidebar when clicking a link
    sidebar.querySelectorAll('a').forEach(link => {
        link.addEventListener('click', () => {
            if (isMobile()) {
                sidebar.classList.remove('mobile-open');
                sidebarOverlay?.classList.remove('active');
            }
        });
    });

    toggle?.addEventListener('click', toggleMobileSidebar);

    // Handle window resize
    window.addEventListener('resize', () => {
        if (!isMobile()) {
            sidebar.classList.remove('mobile-open');
            sidebarOverlay?.classList.remove('active');
        }
    });

    // Apply icons to sidebar links based on label text
    const iconMap = {
        'dashboard': 'bi-speedometer2',
        'customers': 'bi-people',
        'bills': 'bi-receipt',
        'inventory': 'bi-box-seam',
        'meter readings': 'bi-speedometer',
        'payments': 'bi-credit-card',
        'reports': 'bi-bar-chart',
        'audits': 'bi-shield-check',
        'billers': 'bi-buildings',
        'users': 'bi-person-badge',
        'customer lookup': 'bi-search',
        'assign bill': 'bi-plus-circle',
        'settings': 'bi-gear',
    };

    const links = document.querySelectorAll('#sidebar a');

    links.forEach(link => {
        const label = link.textContent.trim();
        const iconClass = iconMap[label.toLowerCase()];
        if (iconClass && !link.querySelector('i')) {
            const icon = document.createElement('i');
            icon.className = `bi ${iconClass}`;
            const text = document.createElement('span');
            text.className = 'sidebar-label';
            text.textContent = label;
            link.textContent = '';
            link.appendChild(icon);
            link.appendChild(text);
        }
        link.setAttribute('title', label);
        link.setAttribute('data-bs-toggle', 'tooltip');
        link.setAttribute('data-bs-placement', 'right');
    });

    let tooltips = [];
    const initTooltips = () => {
        // Only add tooltips to standalone links (not submenu toggles — they get flyouts)
        // Only active when sidebar is collapsed
        tooltips = Array.from(document.querySelectorAll('#sidebar a[data-bs-toggle="tooltip"]'))
            .map(el => new bootstrap.Tooltip(el, { trigger: 'hover' }));
    };
    const disposeTooltips = () => {
        tooltips.forEach(t => { try { t.dispose(); } catch(e) {} });
        tooltips = [];
    };
    const refreshTooltips = (collapsed) => {
        disposeTooltips();
        if (collapsed) initTooltips();
    };

    refreshTooltips(initialCollapsed);

    // ── Flyout panel ──────────────────────────────────────────────────────
    // Build flyout from structured data, not scraped HTML
    const flyout = document.createElement('div');
    flyout.className = 'sidebar-flyout';
    flyout.setAttribute('role', 'menu');
    flyout.setAttribute('aria-hidden', 'true');
    document.body.appendChild(flyout);

    let flyoutHideTimer  = null;
    let activeFlyoutToggle = null;

    const isCollapsed = () =>
        sidebar.classList.contains('collapsed') ||
        document.documentElement.classList.contains('sidebar-collapsed');

    const positionFlyout = (toggleEl) => {
        const rect = toggleEl.getBoundingClientRect();
        const flyoutH = flyout.offsetHeight;
        const viewportH = window.innerHeight;
        // Align top of flyout to top of the trigger; flip up if it overflows
        let top = rect.top;
        if (top + flyoutH > viewportH - 8) top = Math.max(8, viewportH - flyoutH - 8);
        flyout.style.top = top + 'px';
    };

    const showFlyout = (toggleEl, submenuEl) => {
        clearTimeout(flyoutHideTimer);

        const label = toggleEl.querySelector('.sidebar-label')?.textContent.trim() || '';

        // Build from actual DOM links — read href, icon class, label text, active state
        const items = Array.from(submenuEl.querySelectorAll('a')).map(a => ({
            href:   a.getAttribute('href') || '#',
            icon:   a.querySelector('i')?.className || '',
            label:  a.querySelector('.sidebar-label')?.textContent.trim() || a.textContent.trim(),
            active: a.classList.contains('active'),
        }));

        flyout.innerHTML =
            `<div class="sidebar-flyout-label" aria-hidden="true">${label}</div>` +
            items.map(item =>
                `<a href="${item.href}" role="menuitem" class="${item.active ? 'active' : ''}" style="margin-left: 1.5rem; margin-right: 0.5rem;">` +
                (item.icon ? `<i class="${item.icon}" aria-hidden="true"></i>` : '') +
                `<span>${item.label}</span></a>`
            ).join('');

        flyout.setAttribute('aria-hidden', 'false');
        flyout.classList.add('visible');
        activeFlyoutToggle = toggleEl;

        // Position after rendering so offsetHeight is accurate
        requestAnimationFrame(() => positionFlyout(toggleEl));
    };

    const hideFlyout = (immediate = false) => {
        if (immediate) {
            flyout.classList.remove('visible');
            flyout.setAttribute('aria-hidden', 'true');
            activeFlyoutToggle = null;
        } else {
            flyoutHideTimer = setTimeout(() => {
                flyout.classList.remove('visible');
                flyout.setAttribute('aria-hidden', 'true');
                activeFlyoutToggle = null;
            }, 120);
        }
    };

    flyout.addEventListener('mouseenter', () => clearTimeout(flyoutHideTimer));
    flyout.addEventListener('mouseleave', () => hideFlyout());

    // Reposition on scroll (fixes drift when page is scrolled)
    window.addEventListener('scroll', () => {
        if (activeFlyoutToggle && flyout.classList.contains('visible')) {
            positionFlyout(activeFlyoutToggle);
        }
    }, { passive: true });

    // Keyboard: Escape closes flyout
    document.addEventListener('keydown', (e) => {
        if (e.key === 'Escape') hideFlyout(true);
    });

    // ── Wire up each submenu ──────────────────────────────────────────────
    const submenus = [
        { toggle: 'managementToggle',    submenu: 'managementSubmenu',    key: 'managementSubmenuOpen' },
        { toggle: 'settingsToggle',     submenu: 'settingsSubmenu',     key: 'settingsSubmenuOpen' },
        { toggle: 'clientServicesToggle', submenu: 'clientServicesSubmenu', key: 'clientServicesSubmenuOpen' },
        { toggle: 'propertiesToggle',    submenu: 'propertiesSubmenu',    key: 'propertiesSubmenuOpen' },
        { toggle: 'hrPayrollToggle',     submenu: 'hrPayrollSubmenu',     key: 'hrPayrollSubmenuOpen' },
        { toggle: 'billingToggle',       submenu: 'billingSubmenu',       key: 'billingSubmenuOpen' },
        { toggle: 'financeToggle',       submenu: 'financeSubmenu',       key: 'financeSubmenuOpen' },
    ];

    submenus.forEach(({ toggle: toggleId, submenu: submenuId, key }) => {
        const toggleEl  = document.getElementById(toggleId);
        const submenuEl = document.getElementById(submenuId);
        if (!toggleEl || !submenuEl) return;

        // Set actual content height as CSS custom property for smooth animation
        const setSubmenuHeight = () => {
            submenuEl.style.setProperty('--submenu-height', submenuEl.scrollHeight + 'px');
        };

        const isOpen = localStorage.getItem(key) === 'true'
            || submenuEl.querySelector('a.active') !== null;

        if (isOpen) {
            setSubmenuHeight();
            submenuEl.classList.add('open');
            toggleEl.classList.add('open');
        }

        const hasActiveChild = submenuEl.querySelector('a.active') !== null;
        if (hasActiveChild && (!toggleEl.classList.contains('open') || isCollapsed())) {
            toggleEl.classList.add('active-submenu');
        }

        // Hover → flyout (collapsed mode only)
        toggleEl.addEventListener('mouseenter', () => {
            if (isCollapsed() && !isMobile()) showFlyout(toggleEl, submenuEl);
        });
        toggleEl.addEventListener('mouseleave', () => {
            if (isCollapsed() && !isMobile()) hideFlyout();
        });

        // Click → accordion (expanded mode only)
        toggleEl.addEventListener('click', () => {
            if (isCollapsed() && !isMobile()) return;
            setSubmenuHeight();
            const opening = !submenuEl.classList.contains('open');
            
            // Close all other submenus when opening one
            if (opening) {
                submenus.forEach(({ toggle: otherToggleId, submenu: otherSubmenuId, key: otherKey }) => {
                    if (otherToggleId === toggleId) return; // Skip current submenu
                    const otherToggleEl = document.getElementById(otherToggleId);
                    const otherSubmenuEl = document.getElementById(otherSubmenuId);
                    if (otherToggleEl && otherSubmenuEl && otherSubmenuEl.classList.contains('open')) {
                        otherSubmenuEl.classList.remove('open');
                        otherToggleEl.classList.remove('open');
                        localStorage.setItem(otherKey, false);
                        // Update active-submenu for closed submenu
                        const otherHasActiveChild = otherSubmenuEl.querySelector('a.active') !== null;
                        if (otherHasActiveChild) {
                            otherToggleEl.classList.add('active-submenu');
                        }
                    }
                });
            }
            
            submenuEl.classList.toggle('open', opening);
            toggleEl.classList.toggle('open', opening);
            localStorage.setItem(key, opening);
            // Add/remove active-submenu based on open state when there's an active child
            const hasActiveChild = submenuEl.querySelector('a.active') !== null;
            if (hasActiveChild) {
                toggleEl.classList.toggle('active-submenu', !opening);
            }
        });
    });

    // Add accordion behavior to standalone links with smooth transition
    sidebar.querySelectorAll('a').forEach(link => {
        link.addEventListener('click', () => {
            // Close all open submenus when clicking a standalone link (accordion behavior)
            if (!link.closest('.sidebar-submenu')) {
                // Use setTimeout to allow the click to register before closing submenus
                setTimeout(() => {
                    submenus.forEach(({ toggle: otherToggleId, submenu: otherSubmenuId, key: otherKey }) => {
                        const otherToggleEl = document.getElementById(otherToggleId);
                        const otherSubmenuEl = document.getElementById(otherSubmenuId);
                        if (otherToggleEl && otherSubmenuEl && otherSubmenuEl.classList.contains('open')) {
                            otherSubmenuEl.classList.remove('open');
                            otherToggleEl.classList.remove('open');
                            localStorage.setItem(otherKey, false);
                            // Update active-submenu for closed submenu
                            const otherHasActiveChild = otherSubmenuEl.querySelector('a.active') !== null;
                            if (otherHasActiveChild) {
                                otherToggleEl.classList.add('active-submenu');
                            }
                        }
                    });
                }, 100);
            }
        });
    });

    // Hide flyout when clicking outside
    document.addEventListener('click', (e) => {
        if (!flyout.contains(e.target) && !sidebar.contains(e.target)) hideFlyout(true);
    });

    // Hide flyout on sidebar expand/collapse
    toggle?.addEventListener('click', () => hideFlyout(true));

    // Register PWA Service Worker
    if ('serviceWorker' in navigator) {
        window.addEventListener('load', () => {
            navigator.serviceWorker.register('/sw.js')
                .then(reg => console.log('Service Worker registered:', reg.scope))
                .catch(err => console.error('Service Worker registration failed:', err));
        });
    }

    // Custom PWA Install Prompt
    let deferredPrompt;
    const installContainer = document.getElementById('pwaInstallContainer');
    const installBtn = document.getElementById('pwaInstallBtn');

    window.addEventListener('beforeinstallprompt', (e) => {
        // Prevent Chrome 67 and earlier from automatically showing the prompt
        e.preventDefault();
        // Stash the event so it can be triggered later.
        deferredPrompt = e;
        // Update UI notify the user they can install the PWA
        if (installContainer) installContainer.style.display = 'block';
    });

    installBtn?.addEventListener('click', async () => {
        if (!deferredPrompt) return;
        // Show the install prompt
        deferredPrompt.prompt();
        // Wait for the user to respond to the prompt
        const { outcome } = await deferredPrompt.userChoice;
        console.log(`User response to the install prompt: ${outcome}`);
        // We've used the prompt, and can't use it again, throw it away
        deferredPrompt = null;
        // Hide the install button
        if (installContainer) installContainer.style.display = 'none';
    });

    window.addEventListener('appinstalled', (event) => {
        console.log('App was installed.');
        if (installContainer) installContainer.style.display = 'none';
    });
</script>
<?php echo $__env->yieldPushContent('scripts'); ?>

<?php if(auth()->guard()->check()): ?>
<?php if(auth()->user()->can('view_meter_readings') && !auth()->user()->hasRole('super-admin')): ?>

<style>
    .qr-fab {
        position: fixed;
        bottom: 1.75rem;
        right: 1.75rem;
        z-index: 1050;
        width: 3.5rem;
        height: 3.5rem;
        border-radius: 50%;
        background: #0f4c81;
        color: #fff;
        border: none;
        box-shadow: 0 4px 16px rgba(15,76,129,0.35);
        display: flex;
        align-items: center;
        justify-content: center;
        font-size: 1.5rem;
        cursor: pointer;
        transition: background 0.18s, transform 0.18s, box-shadow 0.18s;
    }
    @media (max-width: 767.98px) {
        .qr-fab {
            right: 50%;
            transform: translateX(50%);
        }
        .qr-fab:hover { transform: translateX(50%) scale(1.08); }
        .qr-fab:active { transform: translateX(50%) scale(0.96); }
    }
    .qr-fab:hover { background: #0a3660; transform: scale(1.08); box-shadow: 0 6px 20px rgba(15,76,129,0.45); }
    .qr-fab:active { transform: scale(0.96); }
    .qr-fab-tooltip {
        position: fixed;
        bottom: 5.75rem;
        right: 1.75rem;
        background: #1e293b;
        color: #fff;
        font-size: 0.75rem;
        font-weight: 600;
        padding: 0.3rem 0.7rem;
        border-radius: 6px;
        white-space: nowrap;
        pointer-events: none;
        opacity: 0;
        transform: translateY(4px);
        transition: opacity 0.15s, transform 0.15s;
        z-index: 1049;
    }
    .qr-fab:hover + .qr-fab-tooltip { opacity: 1; transform: translateY(0); }
    @media (max-width: 767.98px) {
        .qr-fab-tooltip {
            right: 50%;
            transform: translateX(50%) translateY(4px);
        }
        .qr-fab:hover + .qr-fab-tooltip { transform: translateX(50%) translateY(0); }
    }

    #qrScanModal .modal-content {
        border-radius: 8px;
        overflow: hidden;
        border: 1px solid #d1d5db;
        box-shadow: 0 1px 3px rgba(0,0,0,0.1), 0 1px 2px rgba(0,0,0,0.06);
    }
    #qrScanModal .modal-header {
        background: #ffffff;
        color: #111827;
        border: none;
        padding: 16px 20px;
        border-bottom: 1px solid #e5e7eb;
    }
    #qrScanModal .modal-header .modal-title {
        font-size: 14px;
        font-weight: 600;
        letter-spacing: -0.01em;
        line-height: 20px;
    }
    #qrScanModal .modal-header .btn-close {
        opacity: 0.6;
    }
    #qrScanModal .modal-header .btn-close:hover {
        opacity: 1;
    }
    #qrScanModal .modal-body {
        padding: 12px;
        background: #ffffff;
    }
    #qr-video-container {
        position: relative;
        width: 100%;
        aspect-ratio: 4/3;
        background: #000000;
        border-radius: 6px;
        overflow: hidden;
        border: 1px solid #d1d5db;
    }
    #qr-video {
        width: 100%;
        height: 100%;
        object-fit: cover;
        display: block;
    }
    .qr-crosshair {
        position: absolute;
        inset: 0;
        display: flex;
        align-items: center;
        justify-content: center;
        pointer-events: none;
    }
    .qr-crosshair::before {
        content: '';
        width: 70%;
        aspect-ratio: 1;
        border: 2px solid #ffffff;
        border-radius: 4px;
        box-shadow: 0 0 0 9999px rgba(0,0,0,0.6);
    }
    #qr-status {
        margin-top: 16px;
        text-align: center;
        font-size: 13px;
        color: #6b7280;
        font-weight: 400;
        line-height: 18px;
        min-height: 18px;
    }
    #qr-status.success {
        color: #059669;
        font-weight: 500;
    }
    #qr-status.error {
        color: #dc2626;
        font-weight: 500;
    }
</style>

<button class="qr-fab" id="qrFabBtn" title="Scan Customer QR" aria-label="Scan Customer QR">
    <i class="bi bi-upc-scan"></i>
</button>
<div class="qr-fab-tooltip">Scan Customer QR</div>

<div class="modal fade" id="qrScanModal" tabindex="-1" aria-labelledby="qrScanModalLabel" aria-hidden="true">
    <div class="modal-dialog modal-dialog-centered mx-auto" style="max-width:280px;width:calc(100% - 3rem);">
        <div class="modal-content">
            <div class="modal-header">
                <h6 class="modal-title fw-bold mb-0" id="qrScanModalLabel">
                    <i class="bi bi-qr-code-scan me-2"></i>Scan QR
                </h6>
                <button type="button" class="btn-close" data-bs-dismiss="modal" aria-label="Close"></button>
            </div>
            <div class="modal-body">
                <div id="qr-video-container">
                    <video id="qr-video" autoplay playsinline muted></video>
                    <div class="qr-crosshair"></div>
                </div>
                <div id="qr-status">Point camera at QR code</div>
            </div>
        </div>
    </div>
</div>

<script src="https://cdn.jsdelivr.net/npm/jsqr@1.4.0/dist/jsQR.min.js"></script>
<script>
(function () {
    const fab      = document.getElementById('qrFabBtn');
    const modal    = document.getElementById('qrScanModal');
    const video    = document.getElementById('qr-video');
    const status   = document.getElementById('qr-status');
    const bsModal  = new bootstrap.Modal(modal);

    let stream     = null;
    let rafId      = null;
    let canvas     = document.createElement('canvas');
    let ctx        = canvas.getContext('2d');
    let scanning   = false;

    fab.addEventListener('click', () => {
        bsModal.show();
    });

    modal.addEventListener('shown.bs.modal', startCamera);
    modal.addEventListener('hidden.bs.modal', stopCamera);

    async function startCamera() {
        setStatus('Starting camera…', '');
        scanning = true;
        try {
            stream = await navigator.mediaDevices.getUserMedia({
                video: { facingMode: { ideal: 'environment' }, width: { ideal: 640 }, height: { ideal: 640 } }
            });
            video.srcObject = stream;
            video.addEventListener('loadedmetadata', tick);
        } catch (e) {
            setStatus('Camera access denied. Please allow camera permission.', 'error');
        }
    }

    function stopCamera() {
        scanning = false;
        if (rafId) { cancelAnimationFrame(rafId); rafId = null; }
        if (stream) { stream.getTracks().forEach(t => t.stop()); stream = null; }
        video.srcObject = null;
        setStatus('Point camera at a customer QR code', '');
    }

    function tick() {
        if (!scanning) return;
        if (video.readyState === video.HAVE_ENOUGH_DATA) {
            canvas.width  = video.videoWidth;
            canvas.height = video.videoHeight;
            ctx.drawImage(video, 0, 0);
            const imageData = ctx.getImageData(0, 0, canvas.width, canvas.height);
            const code = jsQR(imageData.data, imageData.width, imageData.height, {
                inversionAttempts: 'dontInvert',
            });
            if (code && code.data) {
                handleResult(code.data);
                return;
            }
        }
        rafId = requestAnimationFrame(tick);
    }

    function handleResult(data) {
        scanning = false;
        // Validate it looks like a URL from this app
        try {
            const url = new URL(data);
            if (url.searchParams.has('token') && url.searchParams.has('signature')) {
                setStatus('QR found — redirecting…', 'success');
                stopCamera();
                bsModal.hide();
                window.location.href = data;
            } else {
                setStatus('Invalid QR code. Not a customer QR.', 'error');
                setTimeout(() => { scanning = true; rafId = requestAnimationFrame(tick); setStatus('Point camera at a customer QR code', ''); }, 2000);
            }
        } catch (e) {
            setStatus('Could not read QR code.', 'error');
            setTimeout(() => { scanning = true; rafId = requestAnimationFrame(tick); setStatus('Point camera at a customer QR code', ''); }, 2000);
        }
    }

    function setStatus(msg, cls) {
        status.textContent = msg;
        status.className   = cls || '';
    }
})();
</script>
<?php endif; ?>
<?php endif; ?>
<?php echo $__env->yieldPushContent('scripts'); ?>
</body>
</html>
<?php /**PATH C:\Projects\palabapay\resources\views/layouts/app.blade.php ENDPATH**/ ?>