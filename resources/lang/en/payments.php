<?php

return [
    'title' => 'Payments',
    'singular' => 'Payment',
    'recent_payments' => 'Recent Payments',

    // Fields
    'fields' => [
        'payment_id' => 'Payment ID',
        'transaction_id' => 'Transaction ID',
        'bill' => 'Bill',
        'bill_number' => 'Bill Number',
        'customer' => 'Customer',
        'amount' => 'Payment Amount',
        'paid_at' => 'Payment Date',
        'payment_method' => 'Payment Method',
        'payment_channel' => 'Payment Channel',
        'reference_number' => 'Reference Number',
        'status' => 'Payment Status',
        'processed_by' => 'Processed By',
        'notes' => 'Payment Notes',
    ],
    
    // Payment Methods
    'methods' => [
        'telebirr' => 'Telebirr',
        'cash' => 'Cash',
        'bank_transfer' => 'Bank Transfer',
        'check' => 'Check',
        'mobile_money' => 'Mobile Money',
        'card' => 'Card Payment',
    ],
    
    // Payment Channels
    'channels' => [
        'mobile_app' => 'Mobile App',
        'agent' => 'Agent',
        'office' => 'Office',
        'online' => 'Online',
    ],
    
    // Statuses
    'status' => [
        'pending' => 'Pending',
        'completed' => 'Completed',
        'failed' => 'Failed',
        'refunded' => 'Refunded',
        'cancelled' => 'Cancelled',
    ],
    
    // Actions
    'actions' => [
        'record' => 'Record Payment',
        'process' => 'Process Payment',
        'verify' => 'Verify Payment',
        'refund' => 'Refund Payment',
        'receipt' => 'View Receipt',
        'print_receipt' => 'Print Receipt',
    ],
    
    // Messages
    'messages' => [
        'recorded' => 'Payment recorded successfully.',
        'verified' => 'Payment verified successfully.',
        'failed' => 'Payment processing failed.',
        'refunded' => 'Payment refunded successfully.',
        'not_found' => 'Payment not found.',
        'already_paid' => 'This bill has already been paid in full.',
        'partial_payment' => 'Partial payment recorded.',
    ],
    
    // Stats
    'stats' => [
        'today_payments' => "Today's Payments",
        'week_payments' => 'This Week',
        'month_payments' => 'This Month',
        'total_collected' => 'Total Collected',
        'pending_verification' => 'Pending Verification',
        'success_rate' => 'Success Rate',
    ],
    
    // Show
    'show' => [
        'title' => 'Payment Details',
    ],
    
    // Receipt
    'receipt' => [
        'title' => 'Payment Receipt',
        'receipt_number' => 'Receipt Number',
        'date' => 'Date',
        'customer_name' => 'Customer Name',
        'bill_reference' => 'Bill Reference',
        'amount_paid' => 'Amount Paid',
        'payment_method' => 'Payment Method',
        'thank_you' => 'Thank you for your payment!',
        'paid_in_full' => 'PAID IN FULL',
        'partial_payment' => 'PARTIAL PAYMENT',
        'download' => 'Download PDF',
        'org_name' => 'Water Utility Organization',
        'paid' => 'PAID',
        'tin' => 'TIN',
        'phone' => 'Phone',
        'email' => 'Email',
        'payment_info' => 'Payment Information',
        'status' => 'Status',
        'channel' => 'Channel',
        'paid_at' => 'Paid At',
        'txn_id' => 'Transaction ID',
        'customer' => 'Customer',
        'reference' => 'Reference',
        'meter_no' => 'Meter No',
        'bill' => 'Bill',
        'billing_month' => 'Billing Month',
        'consumption' => 'Consumption',
        'penalty' => 'Penalty',
        'printed_at' => 'Printed at',
        'authorized_signature' => 'Authorized Signature',
        'stamp_area' => 'Official Stamp',
    ],

    // Search & Filters
    'search' => [
        'search' => 'Search',
        'placeholder' => 'receipt, txn, customer, meter...',
        'customer' => 'Customer',
        'customer_placeholder' => 'Search customer name, reference, meter...',
        'type_to_search' => 'Type to search...',
        'no_customers_found' => 'No customers found',
        'no_results' => 'No payments found',
    ],

    'filters' => [
        'status' => 'Status',
        'all' => 'All',
        'channel' => 'Channel',
        'bill_id' => 'Bill ID',
        'bill_id_placeholder' => 'e.g. 12',
        'from' => 'From',
        'to' => 'To',
        'filter' => 'Filter',
        'reset' => 'Reset',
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
        'actions' => 'Actions',
        'view' => 'View',
    ],

    // Payment Statuses for index page
    'payment_status' => [
        'initiated' => 'Initiated',
        'success' => 'Success',
        'failed' => 'Failed',
        'reversed' => 'Reversed',
    ],

    // Payment Channels for index page
    'payment_channel' => [
        'telebirr' => 'Telebirr',
        'ussd' => 'USSD',
        'sms' => 'SMS',
        'cash' => 'Cash',
    ],

    // Errors
    'errors' => [
        'create_unauthorized' => 'You do not have permission to create payments for this customer.',
        'update_unauthorized' => 'You do not have permission to update this payment.',
        'delete_unauthorized' => 'You do not have permission to delete this payment.',
        'quota_exceeded' => 'You have reached your daily payment limit. You can create :remaining more payments today (quota: :quota).',
        'adjustment_requires_approval' => 'Payment adjustment of :amount exceeds the approval threshold. Admin approval required.',
    ],
];
