<?php

return [
    'title' => 'Finance',
    
    // Navigation
    'nav' => [
        'dashboard' => 'Dashboard',
        'customer_lookup' => 'Customer Lookup',
        'bills' => 'Bills',
        'payments' => 'Payments',
        'reports' => 'Reports',
    ],
    
    // Dashboard
    'dashboard' => [
        'title' => 'Finance Dashboard',
        'welcome' => 'Welcome, :name!',
        'quick_actions' => 'Quick Actions',
        'customer_lookup' => 'Customer Lookup',
        'view_bills' => 'View Bills',
        'view_payments' => 'View Payments',
        'reports' => 'Reports',
        
        // Stats
        'collection_rate' => 'Collection Rate',
        'of_billed' => 'of :amount billed',
        'todays_collections' => 'Today\'s Collections',
        'this_week' => 'This Week',
        'vs_last_week' => 'vs last week',
        'no_change' => 'No change vs last week',
        'outstanding' => 'Outstanding',
        'pending_bills' => ':count pending bills',
        'overdue' => 'Overdue',
        'overdue_bills' => ':count overdue bills',
        'total_customers' => 'Total Customers',
        'total_bills' => ':count total bills',
        
        // Charts
        'revenue_trend' => 'Revenue Trend (6 Months)',
        'billed' => 'Billed',
        'collected' => 'Collected',
        'top_customers' => 'Top Customers',
        'recent_activity' => 'Recent Activity',
        'no_payment_data' => 'No payment data available',
        'no_recent_activity' => 'No recent activity',
    ],
    
    // Customer Lookup
    'lookup' => [
        'title' => 'Customer Lookup',
        'search_label' => 'Search customer (name, phone, account, meter, biller code)',
        'search_placeholder' => 'e.g. Abebe, 0911..., MTR001',
        'search_button' => 'Search',
        'results' => 'Results',
        'no_results' => 'No results yet. Search to find a customer.',
        'view_details' => 'View Details',
        'view_bills' => 'View Bills',
        'no_actions' => 'No actions available',
        
        // Table
        'table' => [
            'number' => '#',
            'name' => 'Name',
            'phone' => 'Phone',
            'meter' => 'Meter No',
            'status' => 'Status',
            'outstanding' => 'Outstanding',
            'actions' => 'Actions',
        ],
    ],
    
    // Customer Details
    'customer' => [
        'title' => 'Customer Details',
        'back' => 'Back',
        'name' => 'Name',
        'reference_code' => 'Reference Code',
        'meter_no' => 'Meter No',
        'phone' => 'Phone',
        'status' => 'Status',
        'customer_type' => 'Customer Type',
        'kebele' => 'Kebele',
        'address' => 'Address',
        'recent_bills' => 'Recent Bills',
        'recent_payments' => 'Recent Payments',
        'no_bills' => 'No bills found',
        'no_payments' => 'No payments found',
    ],
    
    // Bills
    'bills' => [
        'title' => 'Bills',
        'customer' => 'Customer',
        'month' => 'Month',
        'status' => 'Status',
        'due_date' => 'Due Date',
        'actions' => 'Actions',
        'view' => 'View',
        'no_bills' => 'No bills found',
        'all' => 'All',
        'clear' => 'Clear',
        'filter' => 'Filter',
        
        // Bill Details
        'details' => [
            'title' => 'Bill Details',
            'customer' => 'Customer',
            'billing_month' => 'Billing Month',
            'due_date' => 'Due Date',
            'status' => 'Status',
            'amount' => 'Amount',
            'penalty' => 'Penalty',
            'total' => 'Total',
            'notes' => 'Notes',
            'payments' => 'Payments',
            'receipt' => 'Receipt',
            'paid_at' => 'Paid At',
            'no_payments' => 'No payments',
        ],
    ],
    
    // Payments
    'payments' => [
        'title' => 'Payments',
        'search' => 'Search',
        'search_placeholder' => 'Receipt #, customer, reference...',
        'status' => 'Status',
        'channel' => 'Channel',
        'customer' => 'Customer',
        'bill_id' => 'Bill ID',
        'from' => 'From',
        'to' => 'To',
        'filter' => 'Filter',
        'reset' => 'Reset',
        'all' => 'All',
        'type_to_search' => 'Type to search',
        'no_customers_found' => 'No customers found',
        
        // Channels
        'channels' => [
            'telebirr' => 'Telebirr',
            'ussd' => 'USSD',
        ],
        
        // Table
        'table' => [
            'receipt' => 'Receipt',
            'customer' => 'Customer',
            'bill' => 'Bill',
            'amount' => 'Amount',
            'status' => 'Status',
            'paid_at' => 'Paid At',
            'channel' => 'Channel',
            'view' => 'View',
        ],
        'no_payments' => 'No payments found',
        
        // Payment Details
        'details' => [
            'title' => 'Payment Details',
            'customer' => 'Customer',
            'bill_month' => 'Bill Month',
            'amount' => 'Amount',
            'status' => 'Status',
            'telebirr_txn' => 'Telebirr Txn',
            'receipt' => 'Receipt',
            'paid_at' => 'Paid At',
            'channel' => 'Channel',
        ],
    ],
    
    // Reports
    'reports' => [
        'title' => 'Financial Reports',
        'from' => 'From',
        'to' => 'To',
        'payment_status' => 'Payment Status',
        'channel' => 'Channel',
        'apply' => 'Apply',
        'export' => 'Export',
        'export_payments_csv' => 'Export Payments CSV',
        'export_bills_csv' => 'Export Bills CSV',
        'export_pdf' => 'Export PDF',
        'all' => 'All',
        'success' => 'Success',
        'failed' => 'Failed',
        
        // Stats
        'total_collections' => 'Total Collections',
        'total_payments' => 'Total Payments',
        'outstanding' => 'Outstanding',
        'collection_rate' => 'Collection Rate',
        
        // Tabs
        'tabs' => [
            'payments' => 'Payments',
            'bills' => 'Bills',
            'trends' => 'Trends',
        ],
        
        // Payments Tab
        'payment_list' => 'Payment List',
        'channels' => 'Channels',
        'no_data' => 'No data available',
        
        // Bills Tab
        'bill_status' => 'Bill Status',
        'paid' => 'Paid',
        'pending' => 'Pending',
        'overdue' => 'Overdue',
        'cancelled' => 'Cancelled',
        'aging' => 'Aging',
        'current' => 'Current',
        'ledger' => 'Ledger',
        'account' => 'Account',
        'debit' => 'Debit',
        'credit' => 'Credit',
        'net' => 'Net',
        
        // Trends Tab
        'revenue_trend' => 'Revenue Trend',
        'last_7_days' => 'Last 7 Days',
        'last_1_month' => 'Last 1 Month',
        'last_3_months' => 'Last 3 Months',
        'last_6_months' => 'Last 6 Months',
        'last_1_year' => 'Last 1 Year',
        'period_comparison' => 'Period Comparison',
        'current_month' => 'Current Month',
        'last_month' => 'Last Month',
        'last_year' => 'Last Year',
        'top_customers' => 'Top Customers',
        'payments_count' => ':count payments',
    ],
];
