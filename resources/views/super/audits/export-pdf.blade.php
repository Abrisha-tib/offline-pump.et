<!DOCTYPE html>
<html>
<head>
    <meta charset="utf-8">
    <title>{{ $title }}</title>
    <style>
        body {
            font-family: Arial, sans-serif;
            font-size: 12px;
            line-height: 1.4;
        }
        h1 {
            font-size: 18px;
            margin-bottom: 10px;
            color: #333;
        }
        .header {
            border-bottom: 2px solid #333;
            padding-bottom: 10px;
            margin-bottom: 20px;
        }
        .meta {
            font-size: 10px;
            color: #666;
            margin-bottom: 20px;
        }
        table {
            width: 100%;
            border-collapse: collapse;
            margin-bottom: 20px;
        }
        th {
            background-color: #f0f0f0;
            padding: 8px;
            text-align: left;
            font-weight: bold;
            border: 1px solid #ddd;
        }
        td {
            padding: 6px 8px;
            border: 1px solid #ddd;
        }
        tr:nth-child(even) {
            background-color: #f9f9f9;
        }
        .badge {
            display: inline-block;
            padding: 2px 6px;
            border-radius: 3px;
            font-size: 10px;
            font-weight: bold;
        }
        .badge-critical { background-color: #dc3545; color: white; }
        .badge-high { background-color: #ffc107; color: black; }
        .badge-medium { background-color: #0dcaf0; color: black; }
        .badge-low { background-color: #6c757d; color: white; }
        .footer {
            position: fixed;
            bottom: 0;
            width: 100%;
            text-align: center;
            font-size: 10px;
            color: #666;
            border-top: 1px solid #ddd;
            padding-top: 5px;
        }
    </style>
</head>
<body>
    <div class="header">
        <h1>{{ $title }}</h1>
        <div class="meta">
            Generated: {{ $generated_at->format('Y-m-d H:i:s') }}
            @if(!empty($filters))
                <br>Filters Applied: {{ implode(', ', array_map(fn($k, $v) => "$k: $v", array_keys($filters), $filters)) }}
            @endif
        </div>
    </div>

    <table>
        <thead>
            <tr>
                <th>Time</th>
                <th>Severity</th>
                <th>User</th>
                <th>Biller</th>
                <th>Action</th>
                <th>Resource</th>
                <th>IP</th>
            </tr>
        </thead>
        <tbody>
            @foreach($logs as $log)
            <tr>
                <td>{{ $log->created_at->format('Y-m-d H:i') }}</td>
                <td>
                    <span class="badge badge-{{ $log->severity }}">
                        {{ ucfirst($log->severity) }}
                    </span>
                </td>
                <td>{{ $log->user->name ?? 'system' }}</td>
                <td>{{ $log->biller->name ?? '—' }}</td>
                <td>{{ $log->action_label }}</td>
                <td>
                    {{ $log->auditable_type ? class_basename($log->auditable_type) : '—' }}
                    {{ $log->auditable_id ? '#' . $log->auditable_id : '' }}
                </td>
                <td>{{ $log->ip ?? '—' }}</td>
            </tr>
            @endforeach
        </tbody>
    </table>

    <div class="footer">
        Page {PAGENO} of {nbpg} | Confidential - Audit Log Report
    </div>
</body>
</html>
