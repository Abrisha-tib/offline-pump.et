<?php

return [
    'title' => 'Financial Reports',
    
    // Filters
    'filters' => [
        'from' => 'From',
        'to' => 'To',
        'payment_status' => 'Status',
        'channel' => 'Channel',
        'customer' => 'Customer',
        'bill_status' => 'Bill Status',
        'all' => 'All',
        'all_customers' => 'All Customers',
        'apply' => 'Apply',
        'reset' => 'Reset',
    ],
    
    // Payment Statuses
    'payment_status' => [
        'initiated' => 'Initiated',
        'success' => 'Success',
        'failed' => 'Failed',
        'reversed' => 'Reversed',
    ],
    
    // Channels
    'channels' => [
        'telebirr' => 'Telebirr',
        'ussd' => 'USSD',
        'sms' => 'SMS',
        'cash' => 'Cash',
    ],
    
    // KPI Cards
    'kpi' => [
        'total_collections' => 'Total Collections',
        'total_payments' => 'Total Payments',
        'outstanding' => 'Outstanding',
        'pending' => 'Pending',
        'overdue' => 'Overdue',
        'collection_rate' => 'Collection Rate',
        'target' => 'Target',
        'penalties' => 'Penalties Collected',
        'overdue_bills' => 'overdue bills',
        'last_month' => 'last month',
    ],
    
    // Period Comparison
    'period_comparison' => [
        'title' => 'Monthly Comparison',
        'current' => 'This Month',
        'last_month' => 'Last Month',
        'last_year' => 'Last Year',
    ],
    
    // Bill Summary
    'bill_summary' => [
        'title' => 'Bill Summary',
    ],
    
    // Charts
    'charts' => [
        'revenue_trend' => 'Revenue Trend (12 Months)',
        'collections' => 'Collections',
        'outstanding' => 'Outstanding',
        'channels' => 'Payment Channels',
        'status_distribution' => 'Bill Status Distribution',
    ],
    
    // Aging
    'aging' => [
        'title' => 'Aging Analysis',
        'days' => 'days',
    ],
    
    // Top Customers
    'top_customers' => [
        'title' => 'Top 10 Customers',
    ],
    
    // Payment Patterns
    'patterns' => [
        'title' => 'Payment Patterns',
        'avg_payment' => 'Average Payment',
        'by_day' => 'Payments by Day',
        'peak_hours' => 'Peak Hours',
    ],
    
    // Ledger
    'ledger' => [
        'title' => 'Financial Summary (Ledger)',
        'account' => 'Account',
        'debit' => 'Debit',
        'credit' => 'Credit',
        'net' => 'Net',
    ],
    
    // Table
    'table' => [
        'customer' => 'Customer',
        'amount' => 'Amount',
        'status' => 'Status',
        'channel' => 'Channel',
        'paid_at' => 'Paid At',
    ],
    
    // Export
    'export' => [
        'title' => 'Export',
        'csv' => 'Export Payments CSV',
        'bills_csv' => 'Export Bills CSV',
        'pdf' => 'Print / PDF',
    ],
    
    // Tabs
    'tabs' => [
        'payments' => 'Payments',
        'bills' => 'Bills',
        'trends' => 'Trends',
    ],
    
    // Trend Period
    'trend_period' => [
        '7_days' => 'Last 7 Days',
        '1_month' => 'Last 1 Month',
        '3_months' => 'Last 3 Months',
        '6_months' => 'Last 6 Months',
        '1_year' => 'Last 1 Year',
    ],
    
    // Sections
    'sections' => [
        'payment_list' => 'Payment List',
        'channels' => 'Channels',
        'bill_status' => 'Bill Status Summary',
        'aging' => 'Aging Analysis',
        'ledger' => 'Ledger Summary',
        'revenue_trend' => 'Revenue Trend',
        'comparison' => 'Monthly Comparison',
        'top_customers' => 'Top Customers',
    ],
    
    // General
    'transactions' => 'transactions',
    'payments' => 'payments',
    'recent_payments' => 'Recent Payments',
    'view_all' => 'View All',
    'no_data' => 'No data available',
];
