<!DOCTYPE html>
<html lang="en">
<head>
    <meta charset="UTF-8">
    <meta name="viewport" content="width=device-width, initial-scale=1.0">
    <title>Offline - PUMP</title>
    <link href="https://cdn.jsdelivr.net/npm/bootstrap@5.3.2/dist/css/bootstrap.min.css" rel="stylesheet">
    <link href="https://cdn.jsdelivr.net/npm/bootstrap-icons@1.11.3/font/bootstrap-icons.css" rel="stylesheet">
    <style>
        body {
            background-color: #f5f7fb;
            height: 100vh;
            display: flex;
            align-items: center;
            justify-content: center;
            color: #0f172a;
            font-family: system-ui, -apple-system, sans-serif;
        }
        .offline-card {
            background: white;
            padding: 2.5rem;
            border-radius: 1.5rem;
            box-shadow: 0 10px 25px rgba(15, 76, 129, 0.1);
            text-align: center;
            max-width: 400px;
            width: 90%;
        }
        .icon-wrapper {
            width: 80px;
            height: 80px;
            background: rgba(15, 76, 129, 0.1);
            border-radius: 50%;
            display: flex;
            align-items: center;
            justify-content: center;
            margin: 0 auto 1.5rem;
            color: #0f4c81;
            font-size: 2.5rem;
        }
        h1 { font-weight: 700; font-size: 1.5rem; margin-bottom: 1rem; }
        p { color: #64748b; margin-bottom: 2rem; }
        .btn-primary {
            background: #0f4c81;
            border: none;
            padding: 0.75rem 1.5rem;
            border-radius: 0.75rem;
            font-weight: 600;
        }
        .btn-primary:hover { background: #0b3d68; }
    </style>
</head>
<body>
    <div class="offline-card">
        <div class="icon-wrapper">
            <i class="bi bi-wifi-off"></i>
        </div>
        <h1>You're Offline</h1>
        <p>It seems you've lost your internet connection. Check your network and try again.</p>
        <button onclick="window.location.reload()" class="btn btn-primary w-100">
            <i class="bi bi-arrow-clockwise me-2"></i>Retry Connection
        </button>
    </div>
</body>
</html>
