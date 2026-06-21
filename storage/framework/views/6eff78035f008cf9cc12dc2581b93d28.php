<!DOCTYPE html>
<html lang="<?php echo e(app()->getLocale()); ?>">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <meta name="csrf-token" content="<?php echo e(csrf_token()); ?>">
    <title>Super Admin Login — PUMP</title>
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
    <script src="https://challenges.cloudflare.com/turnstile/v0/api.js" async defer></script>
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
        .btn-signin:active { background: #0f4c81; }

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

        .cf-turnstile {
            display: flex;
            justify-content: center;
            margin: 0 auto;
        }

        @media (max-width: 480px) {
            .login-card { padding: 1.5rem; max-width: 100%; }
            .login-title { font-size: 1.15rem; }
            .enterprise-header { padding: 0.75rem 1rem; }
        }
    </style>
</head>
<body>

    
    <div class="login-wrapper">
        <div class="login-card">

            <div class="login-title">Super Admin</div>

            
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

            <form method="POST" action="<?php echo e(route('super.login.submit')); ?>">
                <?php echo csrf_field(); ?>

                <div class="mb-3">
                    <label class="form-label">Email</label>
                    <input type="email" name="email"
                           class="form-control"
                           value="<?php echo e(old('email')); ?>"
                           placeholder="you@example.com"
                           autofocus required>
                </div>

                <div class="mb-4">
                    <label class="form-label">Password</label>
                    <input type="password" name="password"
                           class="form-control"
                           placeholder="••••••••"
                           required>
                </div>

                <div class="mb-3">
                    <div class="cf-turnstile" data-sitekey="<?php echo e(config('services.turnstile.site_key')); ?>"></div>
                </div>

                <button type="submit" class="btn-signin">
                    Sign in
                </button>
            </form>

            <div class="divider"></div>

            <div style="font-size:0.78rem; color: #64748b; text-align:center;">
                <i class="bi bi-shield-lock me-1" style="color:#0f4c81;"></i>
                Authorized personnel only
            </div>

        </div>
    </div>

</body>
</html>
<?php /**PATH C:\Projects\palabapay\resources\views/super/auth/login.blade.php ENDPATH**/ ?>