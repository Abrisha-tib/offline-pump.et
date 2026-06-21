# 🚀 Audit Log Enhancement - Quick Start Guide

## ✅ What's Already Done

All code has been implemented and integrated:
- ✅ Routes added to `routes/super.php`
- ✅ Event listener registered in `app/Providers/AppServiceProvider.php`
- ✅ All models, services, controllers, and views created
- ✅ Existing files enhanced with new features

## 📦 Installation Steps

### 1. Install Required Packages
```bash
composer require jenssegers/agent
composer require barryvdh/laravel-dompdf
```

### 2. Run Migrations
```bash
php artisan migrate
```

This will create:
- Enhanced `audit_logs` table with new columns
- `audit_log_views` table
- `saved_audit_filters` table
- `audit_alerts` and `audit_alert_logs` tables

### 3. Create Storage Directory
```bash
mkdir -p storage/app/exports
chmod -R 775 storage/app/exports
```

### 4. Clear Caches
```bash
php artisan config:clear
php artisan route:clear
php artisan view:clear
php artisan cache:clear
```

### 5. (Optional) Setup Queue for Alerts
```bash
php artisan queue:table
php artisan migrate
```

Then in `.env`:
```env
QUEUE_CONNECTION=database
```

Run the queue worker:
```bash
php artisan queue:work
```

## 🎯 Test It Out

### 1. Access Audit Logs
Navigate to: `/super/audits`

You should see:
- ✅ Quick stats cards at the top
- ✅ Quick filter buttons (Today, Last 7 Days, etc.)
- ✅ Advanced filters (collapsible)
- ✅ Export buttons (CSV, PDF, JSON)
- ✅ Severity badges on each log

### 2. View Analytics
Navigate to: `/super/audits/analytics`

You should see:
- ✅ Summary statistics
- ✅ Activity timeline chart
- ✅ Severity distribution pie chart
- ✅ Top actions bar chart
- ✅ Most active users chart
- ✅ Anomaly alerts (if any detected)

### 3. Test Export
1. Go to `/super/audits`
2. Apply some filters (optional)
3. Click "CSV", "PDF", or "JSON"
4. File should download automatically

### 4. Test Saved Filters
1. Apply some filters
2. Click "Save Filter"
3. Enter a name
4. Refresh page - your saved filter should appear

### 5. View Audit Log Details
1. Click "View" on any audit log
2. You should see:
   - ✅ Severity badge
   - ✅ Device information
   - ✅ Session ID (clickable)
   - ✅ Integrity checksum with verification
   - ✅ Related logs section
   - ✅ View history section

## 🔧 Configuration

### Create Your First Alert

Run this in `php artisan tinker`:

```php
\App\Models\AuditAlert::create([
    'biller_id' => null, // null = all billers
    'name' => 'Multiple Failed Logins',
    'description' => 'Alert when user has 5+ failed logins in 5 minutes',
    'conditions' => [
        'action' => 'auth.login_failed',
        'threshold' => 5,
        'window' => '5 minutes',
    ],
    'notification_channels' => ['database'],
    'recipients' => ['admin@example.com'],
    'is_active' => true,
]);
```

### Enable GeoIP (Optional)

Edit `app/Services/AuditService.php`, method `extractGeolocation()`:

```php
protected function extractGeolocation(?Request $request): ?array
{
    if (!$request) return null;
    
    $ip = $request->ip();
    
    // Using ipapi.co (free tier: 1000 requests/day)
    try {
        $response = Http::timeout(2)->get("https://ipapi.co/{$ip}/json/");
        
        if ($response->successful()) {
            $data = $response->json();
            return [
                'ip' => $ip,
                'country' => $data['country_name'] ?? null,
                'city' => $data['city'] ?? null,
                'latitude' => $data['latitude'] ?? null,
                'longitude' => $data['longitude'] ?? null,
            ];
        }
    } catch (\Exception $e) {
        \Log::warning('GeoIP lookup failed', ['ip' => $ip, 'error' => $e->getMessage()]);
    }
    
    return ['ip' => $ip];
}
```

## 📊 Usage Examples

### Recording Enhanced Audit Logs

The system automatically captures enhanced data. Just use the service as before:

```php
app(\App\Services\AuditService::class)->record([
    'user_id' => auth()->id(),
    'action' => 'bill.deleted',
    'auditable_type' => \App\Models\Bill::class,
    'auditable_id' => $bill->id,
    'meta' => [
        'bill_amount' => $bill->amount,
        'customer_name' => $bill->customer->name,
    ],
]);
```

The service will automatically add:
- ✅ Severity (auto-detected as 'high' for deletions)
- ✅ Session ID
- ✅ Device info (browser, OS, device type)
- ✅ Geolocation (if configured)
- ✅ Integrity checksum

### Verifying Log Integrity

```php
$log = \App\Models\AuditLog::find(123);

if ($log->verifyIntegrity()) {
    echo "✓ Log is intact and hasn't been tampered with";
} else {
    echo "⚠ Warning: Log integrity check failed!";
}
```

### Exporting Programmatically

```php
$exportService = app(\App\Services\AuditExportService::class);

// Export to CSV
$path = $exportService->exportToCsv(
    \App\Models\AuditLog::where('severity', 'critical')
);

// Export to PDF
$path = $exportService->exportToPdf(
    \App\Models\AuditLog::where('created_at', '>=', now()->subDays(7)),
    ['title' => 'Weekly Security Report']
);

// Download
return \Storage::download($path);
```

### Getting Analytics Data

```php
$analytics = app(\App\Services\AuditAnalyticsService::class);

// Get summary stats
$stats = $analytics->getSummaryStats($billerId = null, $days = 30);
// Returns: total_events, critical_events, high_severity_events, unique_users, failed_logins, avg_per_day

// Get anomalies
$anomalies = $analytics->getAnomalies($billerId = null, $days = 7);
// Returns: failed_logins, unusual_ips, after_hours activity

// Get activity timeline
$timeline = $analytics->getActivityTimeline($billerId = null, $days = 30);
// Returns: ['labels' => [...], 'data' => [...]]
```

## 🐛 Troubleshooting

### Issue: "Class 'Jenssegers\Agent\Agent' not found"
**Solution**: Run `composer require jenssegers/agent`

### Issue: "Class 'Barryvdh\DomPDF\Facade\Pdf' not found"
**Solution**: Run `composer require barryvdh/laravel-dompdf`

### Issue: Charts not showing on analytics page
**Solution**: Check browser console. Ensure Chart.js CDN is accessible.

### Issue: Export buttons don't work
**Solution**: 
1. Check `storage/app/exports` directory exists
2. Check directory permissions: `chmod -R 775 storage/app/exports`
3. Check error logs: `tail -f storage/logs/laravel.log`

### Issue: Saved filters not appearing
**Solution**: 
1. Check browser console for JavaScript errors
2. Verify CSRF token is present
3. Check network tab for failed API calls

### Issue: Alerts not triggering
**Solution**:
1. Ensure queue worker is running: `php artisan queue:work`
2. Check alert is active: `\App\Models\AuditAlert::where('is_active', true)->get()`
3. Check alert conditions match your test case

### Issue: "Column not found" error
**Solution**: Run migrations: `php artisan migrate`

### Issue: Performance is slow with many logs
**Solution**:
1. Ensure migrations ran (indexes should be created)
2. Consider archiving old logs
3. Add pagination: Already implemented (50 per page)

## 📈 What's New

### New Features Available:
1. **Severity Levels** - Low, Medium, High, Critical
2. **Session Tracking** - Group related user actions
3. **Device Fingerprinting** - Browser, OS, device type
4. **Integrity Verification** - SHA-256 checksums
5. **View Tracking** - Know who viewed sensitive logs
6. **Saved Filters** - Save frequently used filter combinations
7. **Quick Filters** - One-click common filters
8. **Export** - CSV, PDF, JSON formats
9. **Analytics Dashboard** - Charts and statistics
10. **Anomaly Detection** - Automatic suspicious activity alerts
11. **Related Logs** - See related activity in detail view
12. **Real-time Alerts** - Configurable threshold-based alerts

### New Action Types Tracked:
- User role changes
- Password changes
- MFA enable/disable
- Biller operations
- Configuration changes
- Export operations
- Receipt views/downloads
- And more...

## 🎉 You're Done!

Your audit log system is now fully enhanced with enterprise-grade features!

**Next Steps:**
1. ✅ Test all features
2. ✅ Create your first alert rule
3. ✅ Configure GeoIP (optional)
4. ✅ Setup queue worker for alerts (optional)
5. ✅ Train your team on new features

**Need Help?**
- Check `AUDIT_LOG_ENHANCEMENTS.md` for detailed documentation
- Check `IMPLEMENTATION_SUMMARY.md` for technical details
- Review the code comments in service files

Happy auditing! 🔍
