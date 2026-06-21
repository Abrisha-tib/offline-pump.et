<!DOCTYPE html>
<html lang="<?php echo e(app()->getLocale()); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title><?php echo e($biller?->name ?? 'PUMP'); ?> — Sign In</title>
    <link rel="preload" as="image" href="<?php echo e(asset('pala_logo.png')); ?>">
    <link rel="icon" type="image/png" href="<?php echo e(asset('pala_logo.png')); ?>">
    <link rel="apple-touch-icon" href="<?php echo e(asset('pala_logo.png')); ?>">
    <link rel="manifest" href="<?php echo e(asset('manifest.json')); ?>">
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

        /* ── Header ── */
        .enterprise-header {
            padding: 1rem 8rem;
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
        .lang-btn {
            background: #fff;
            border: 1px solid #cbd5e1;
            color: #475569;
            border-radius: 6px;
            padding: 0.4rem 0.85rem;
            font-size: 0.8rem;
            font-weight: 500;
            display: flex;
            align-items: center;
            gap: 0.5rem;
            cursor: pointer;
            transition: all 0.15s ease;
        }
        .lang-btn:hover {
            background: #f1f5f9;
            border-color: #94a3b8;
            color: #1e293b;
        }
        .dropdown-menu {
            border: 1px solid #e2e8f0;
            background: #fff;
            border-radius: 6px;
            box-shadow: 0 4px 12px rgba(0,0,0,0.08);
        }
        .dropdown-item {
            color: #475569;
            font-size: 0.875rem;
            padding: 0.5rem 1rem;
        }
        .dropdown-item:hover, .dropdown-item.active {
            background: #f1f5f9;
            color: #0f172a;
        }

        /* ── Main layout ── */
        .login-wrapper {
            flex: 1;
            display: flex;
            align-items: center;
            justify-content: center;
            padding: 3rem 1rem;
        }

        /* ── Enterprise Card ── */
        .login-card {
            width: 100%;
            max-width: 400px;
            background: #fff;
            border: 1px solid #e2e8f0;
            border-radius: 8px;
            padding: 2.5rem;
            box-shadow: 0 1px 3px rgba(0,0,0,0.06), 0 8px 24px rgba(0,0,0,0.04);
        }

        /* ── Biller info ── */
        .biller-info {
            display: flex;
            align-items: center;
            gap: 0.5rem;
            color: #64748b;
            font-size: 0.8rem;
            font-weight: 500;
            margin-bottom: 1.5rem;
            padding-bottom: 1rem;
            border-bottom: 1px solid #f1f5f9;
        }
        .biller-info i { color: #0f4c81; }

        /* ── Heading ── */
        .login-title {
            font-size: 1.25rem;
            font-weight: 600;
            color: #0f172a;
            margin-bottom: 0.25rem;
        }
        .login-subtitle {
            font-size: 0.875rem;
            color: #64748b;
            margin-bottom: 1.75rem;
        }

        /* ── Form ── */
        .form-label {
            font-size: 0.8rem;
            font-weight: 500;
            color: #475569;
            margin-bottom: 0.35rem;
        }
        .form-control {
            background: #fff;
            border: 1px solid #cbd5e1;
            border-radius: 6px;
            color: #1e293b;
            padding: 0.6rem 0.75rem;
            font-size: 0.9rem;
            min-height: 40px;
            transition: border-color 0.15s, box-shadow 0.15s;
        }
        .form-control::placeholder { color: #94a3b8; }
        .form-control:focus {
            background: #fff;
            border-color: #0f4c81;
            box-shadow: 0 0 0 3px rgba(15,76,129,0.1);
            color: #1e293b;
            outline: none;
        }
        .input-eye {
            position: absolute;
            right: 0.75rem;
            top: 50%;
            transform: translateY(-50%);
            background: none;
            border: none;
            color: #94a3b8;
            cursor: pointer;
            padding: 0.25rem;
            line-height: 1;
            z-index: 5;
        }
        .input-eye:hover { color: #64748b; }

        /* ── Button ── */
        .btn-signin {
            width: 100%;
            padding: 0.65rem;
            background: #0f4c81;
            border: none;
            border-radius: 6px;
            color: #fff;
            font-weight: 500;
            font-size: 0.9rem;
            cursor: pointer;
            transition: background 0.15s;
        }
        .btn-signin:hover { background: #1a63a3; }
        .btn-signin:active { background: #0d3d68; }

        /* ── Divider ── */
        .divider {
            height: 1px;
            background: #f1f5f9;
            margin: 1.5rem 0;
        }

        /* ── Error alert ── */
        .alert-error {
            background: #fef2f2;
            border: 1px solid #fecaca;
            border-radius: 6px;
            padding: 0.6rem 0.85rem;
            font-size: 0.85rem;
            color: #dc2626;
            margin-bottom: 1.25rem;
        }

        /* ── Footer ── */
        .login-footer {
            text-align: center;
            padding: 1rem;
            color: #94a3b8;
            font-size: 0.75rem;
            background: #fff;
            border-top: 1px solid #e2e8f0;
        }

        @media (max-width: 480px) {
            .login-card { padding: 1.5rem; max-width: 100%; }
            .login-title { font-size: 1.15rem; }
            .enterprise-header { padding: 0.75rem 1rem; }
        }
    </style>
</head>
<body>

    
    <div class="enterprise-header">
        <a href="<?php echo e('https://' . config('app.domain')); ?>" class="brand-link">
            <img src="<?php echo e(asset('pala_logo.png')); ?>" alt="PUMP">
        </a>

        <div class="dropdown">
            <button class="lang-btn dropdown-toggle" type="button" data-bs-toggle="dropdown" aria-expanded="false">
                <?php if(app()->getLocale() === 'en'): ?>
                    <img src="<?php echo e(asset('flags/us.svg')); ?>" style="width:16px;height:11px;object-fit:cover;border-radius:2px;" alt="EN">
                    <span>EN</span>
                <?php else: ?>
                    <img src="<?php echo e(asset('flags/et.svg')); ?>" style="width:16px;height:11px;object-fit:cover;border-radius:2px;" alt="AM">
                    <span>AM</span>
                <?php endif; ?>
            </button>
            <ul class="dropdown-menu dropdown-menu-end">
                <li>
                    <form method="POST" action="<?php echo e(route('locale.switch')); ?>" class="m-0">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="locale" value="en">
                        <input type="hidden" name="redirect" value="<?php echo e(url()->full()); ?>">
                        <button class="dropdown-item <?php echo e(app()->getLocale() === 'en' ? 'active' : ''); ?>">
                            <img src="<?php echo e(asset('flags/us.svg')); ?>" style="width:16px;height:11px;object-fit:cover;border-radius:2px;" class="me-2"> English
                        </button>
                    </form>
                </li>
                <li>
                    <form method="POST" action="<?php echo e(route('locale.switch')); ?>" class="m-0">
                        <?php echo csrf_field(); ?>
                        <input type="hidden" name="locale" value="am">
                        <input type="hidden" name="redirect" value="<?php echo e(url()->full()); ?>">
                        <button class="dropdown-item <?php echo e(app()->getLocale() === 'am' ? 'active' : ''); ?>">
                            <img src="<?php echo e(asset('flags/et.svg')); ?>" style="width:16px;height:11px;object-fit:cover;border-radius:2px;" class="me-2"> አማርኛ
                        </button>
                    </form>
                </li>
            </ul>
        </div>
    </div>

    
    <div class="login-wrapper">
        <div class="login-card">

            
            <div class="biller-info">
                <i class="bi bi-building"></i>
                <?php echo e($biller?->name ?? 'PUMP'); ?>

            </div>

            <div class="login-title"><?php echo e(__('auth.login.sign_in')); ?></div>
            <div class="login-subtitle"><?php echo e(__('auth.login.authorized_only')); ?></div>

            
            <?php if($errors->any()): ?>
                <div class="alert-error">
                    <i class="bi bi-exclamation-circle me-1"></i>
                    <?php echo e($errors->first()); ?>

                </div>
            <?php endif; ?>

            <?php if(request('expired')): ?>
                <div class="alert-error">
                    <i class="bi bi-exclamation-circle me-1"></i>
                    Your session has expired. Please log in again.
                </div>
            <?php elseif(session('error')): ?>
                <div class="alert-error">
                    <i class="bi bi-exclamation-circle me-1"></i>
                    <?php echo e(session('error')); ?>

                </div>
            <?php endif; ?>

            <form method="POST" action="<?php echo e(route('login')); ?>">
                <?php echo csrf_field(); ?>

                <?php if(str_contains(request()->getHost(), 'super.')): ?>
                    <div class="mb-3">
                        <label class="form-label"><?php echo e(__('auth.login.email')); ?></label>
                        <input type="email" name="email"
                               class="form-control"
                               value="<?php echo e(old('email')); ?>"
                               placeholder="you@example.com"
                               autofocus required>
                    </div>
                <?php else: ?>
                    <div class="mb-3">
                        <label class="form-label">Username</label>
                        <input type="text" name="username"
                               class="form-control"
                               value="<?php echo e(old('username')); ?>"
                               placeholder="Enter your username"
                               autofocus required>
                    </div>
                <?php endif; ?>

                <div class="mb-4">
                    <label class="form-label"><?php echo e(__('auth.login.password')); ?></label>
                    <div class="position-relative">
                        <input type="password" name="password" id="password"
                               class="form-control"
                               placeholder="••••••••"
                               style="padding-right: 2.5rem;"
                               required>
                        <button type="button" class="input-eye" id="togglePassword" tabindex="-1">
                            <i class="bi bi-eye" id="eyeIcon"></i>
                        </button>
                    </div>
                </div>

                <button type="submit" class="btn-signin">
                    <?php echo e(__('auth.login.sign_in')); ?>

                </button>
            </form>

            <div class="divider"></div>

            <div style="font-size:0.78rem; color: #64748b; text-align:center;">
                <i class="bi bi-shield-lock me-1" style="color:#0f4c81;"></i>
                <?php echo e(__('auth.login.assistance')); ?>

            </div>

        </div>
    </div>

    <div class="login-footer">
        &copy; <?php echo e(date('Y')); ?> PUMP &nbsp;·&nbsp; Secure Water Utility Platform
    </div>

<script src="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/js/bootstrap.bundle.min.js"></script>
<script>
    // Password toggle
    document.getElementById('togglePassword').addEventListener('click', function () {
        const pw  = document.getElementById('password');
        const eye = document.getElementById('eyeIcon');
        const show = pw.type === 'password';
        pw.type = show ? 'text' : 'password';
        eye.className = show ? 'bi bi-eye-slash' : 'bi bi-eye';
    });
</script>
</body>
</html>
<?php /**PATH C:\Projects\palabapay\resources\views/auth/login.blade.php ENDPATH**/ ?>