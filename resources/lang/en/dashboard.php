<?php

return [
    'title' => 'Dashboard',
    'welcome' => 'Welcome, :name',
    'welcome_back' => 'Welcome back',
    
    // Stats Cards
    'stats' => [
        'total_customers' => 'Total Customers',
        'active_customers' => 'Active Customers',
        'active_accounts' => 'Active accounts',
        'total_bills' => 'Total Bills',
        'pending_bills' => 'Pending Bills',
        'overdue_bills' => 'Overdue Bills',
        'total_payments' => 'Total Payments',
        'todays_payments' => "Today's Payments",
        'monthly_revenue' => 'Monthly Revenue',
        'collection_rate' => 'Collection Rate',
        'outstanding_amount' => 'Outstanding Amount',
        'collections_mtd' => 'Collections (MTD)',
        'this_month' => 'This month',
        'awaiting_payment' => 'Awaiting payment',
        'target' => 'Target',
    ],
    'no_stats_available' => 'No statistics available for your role.',
    'no_actions_available' => 'No quick actions available for your role.',

    // Quick Actions
    'quick_actions' => [
        'title' => 'Quick Actions',
        'create_bill' => 'Create Bill',
        'record_payment' => 'Record Payment',
        'add_customer' => 'Add Customer',
        'new_customer' => 'New Customer',
        'assign_bill' => 'Assign Bill',
        'view_payments' => 'View Payments',
        'generate_report' => 'Generate Report',
        'customer_lookup' => 'Customer Lookup',
        'view_settings' => 'View Settings',
        'add_reading' => 'Add Reading',
        'scan_qr' => 'Scan QR',
        'view_bills' => 'View Bills',
        'my_readings' => 'My Readings',
    ],
    
    // Recent Activity
    'recent' => [
        'payments' => 'Recent Payments',
        'bills' => 'Recent Bills',
        'customers' => 'New Customers',
        'activity' => 'Recent Activity',
        'no_payments' => 'No recent payments',
        'view_all' => 'View All',
    ],
    
    // Table Headers
    'table' => [
        'receipt_number' => 'Receipt #',
        'customer' => 'Customer',
        'amount' => 'Amount',
        'status' => 'Status',
        'time' => 'Time',
        'date' => 'Date',
        'due_date' => 'Due Date',
    ],
    
    // Aging Analysis
    'aging' => [
        'title' => 'Aging Analysis',
        'current' => 'Current',
        'days_1_15' => '1-15 Days',
        'days_16_30' => '16-30 Days',
        'over_30_days' => 'Over 30 Days',
    ],
    
    // Payment Channels
    'payment_channels' => [
        'title' => 'Payment Channels',
        'no_payments_today' => 'No payments today',
    ],
    
    // Chart Labels
    'charts' => [
        'revenue_trend' => 'Revenue Trend',
        'payment_methods' => 'Payment Methods',
        'bill_status' => 'Bill Status Distribution',
        'monthly_comparison' => 'Monthly Comparison',
    ],
    
    // Time Periods
    'periods' => [
        'today' => 'Today',
        'this_week' => 'This Week',
        'this_month' => 'This Month',
        'last_month' => 'Last Month',
        'this_year' => 'This Year',
        'last_7_days' => 'Last 7 Days',
        'last_30_days' => 'Last 30 Days',
    ],
    
    // Notifications
    'notifications' => [
        'title' => 'Notifications',
        'overdue_bills' => 'You have :count overdue bills',
        'pending_payments' => ':count payments pending verification',
        'new_customers' => ':count new customers this month',
        'system_alerts' => 'System Alerts',
        'view_all' => 'View All',
        'mark_read' => 'Mark as Read',
    ],
    
    // System Status
    'system' => [
        'status' => 'System Status',
        'operational' => 'Operational',
        'maintenance' => 'Under Maintenance',
        'last_updated' => 'Last Updated',
    ],

    // Worker Dashboard
    'worker' => [
        'welcome_morning' => 'Good morning',
        'welcome_afternoon' => 'Good afternoon',
        'welcome_evening' => 'Good evening',
        'overview' => 'Daily work overview',
        'bills_assigned_today' => 'Bills assigned today',
        'pending_bills' => 'Pending Bills',
        'penalties_today' => 'Penalties today',
        'find_customer' => 'Find Customer',
        'find_customer_desc' => 'Search by name or account',
        'new_bill' => 'New Bill',
        'new_bill_desc' => 'Assign bill to customer',
        'my_bills' => 'My Bills',
        'my_bills_desc' => 'View assigned bills',
        'print_reports' => 'Print Reports',
        'print_reports_desc' => 'Print daily report',
        'recent_assigned' => 'Recently Assigned',
        'todays_tasks' => 'Today\'s Tasks',
        'recent_activity' => 'Recent Activity',
        'no_recent_bills' => 'No recent bills',
        'no_recent_activity' => 'No recent activity',
        'no_recent_payments' => 'No recent payments',
        // Stats
        'readings_today' => 'Readings Today',
        'readings_recorded' => 'Readings recorded',
        'readings_month' => 'Readings This Month',
        'this_month' => 'This month',
        'bills_generated' => 'Bills Generated',
        'from_readings' => 'From readings',
        'customers_served' => 'Customers Served',
        'unique_customers' => 'Unique customers',
        // Tasks
        'tasks_title' => 'Tasks',
        'overdue_accounts' => 'Overdue Accounts',
        'incomplete_records' => 'Incomplete Records',
        'yes' => 'Yes',
        'no' => 'No',
        // Tables
        'recent_readings' => 'Recent Meter Readings',
        'recent_bills' => 'Recent Bills',
        'reading' => 'Reading',
        'billed' => 'Billed',
        'pending' => 'Pending',
        'no_readings' => 'No recent readings',
        'no_bills' => 'No recent bills',
        // Tasks (legacy)
        'task_review_overdue' => 'Review overdue accounts',
        'task_review_overdue_meta' => ':count accounts pending',
        'task_process_bills' => 'Process new bill assignments',
        'task_process_bills_meta' => ':count bills to process',
        'task_update_records' => 'Update customer records',
        'task_update_records_meta' => ':count records need updating',
        'task_record_readings' => 'Record meter readings',
        'task_record_readings_completed' => 'Readings recorded today',
        'task_record_readings_pending' => 'Record your meter readings today',
        'priority_high' => 'High',
        'priority_normal' => 'Normal',
        'priority_low' => 'Low',
    ],

    'registrar' => [
        'view_customers' => 'View Customers',
        'register_customer' => 'Register Customer',
        'import_csv' => 'Import CSV',
        'active' => 'active',
        'active_rate' => 'Active Rate',
        'this_week' => 'this week',
        'vs_yesterday' => 'vs :count yesterday',
        'new_this_month' => 'New This Month',
        'registered_today' => 'registered today',
        'todays_new' => 'Today\'s New',
        'companies' => 'Companies',
        'personnel' => 'personnel',
        'inactive' => 'Inactive',
        'needs_attention' => 'Needs attention',
        'registration_trend' => 'Registration Trend (Last 6 Months)',
        'customer_types' => 'Customer Types',
        'recently_registered' => 'Recently Registered',
        'name' => 'Name',
        'reference_code' => 'Reference Code',
        'meter_no' => 'Meter No',
        'phone' => 'Phone',
        'type' => 'Type',
        'registered' => 'Registered',
        'no_customers_yet' => 'No customers registered yet',
        'new_registrations' => 'New Registrations',
    ],

    // Gregorian months (for date formatting)
    'gregorian_months' => [
        'Jan' => 'Jan',
        'Feb' => 'Feb',
        'Mar' => 'Mar',
        'Apr' => 'Apr',
        'May' => 'May',
        'Jun' => 'Jun',
        'Jul' => 'Jul',
        'Aug' => 'Aug',
        'Sep' => 'Sep',
        'Oct' => 'Oct',
        'Nov' => 'Nov',
        'Dec' => 'Dec',
    ],
];
