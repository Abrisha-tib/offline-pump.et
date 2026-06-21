<?php

return [
    'title' => 'Bills',
    'singular' => 'Bill',
    'my_bills' => 'My Bills',
    
    // Fields
    'fields' => [
        'bill_number' => 'Bill Number',
        'customer' => 'Customer',
        'customer_name' => 'Customer Name',
        'customer_id' => 'Customer ID',
        'amount' => 'Bill Amount',
        'due_date' => 'Due Date',
        'issue_date' => 'Issue Date',
        'billing_period_start' => 'Billing Period Start',
        'billing_period_end' => 'Billing Period End',
        'consumption' => 'Consumption',
        'meter_reading' => 'Meter Reading',
        'previous_reading' => 'Previous Reading',
        'current_reading' => 'Current Reading',
        'usage' => 'Usage',
        'rate' => 'Rate',
        'description' => 'Description',
        'status' => 'Bill Status',
        'created_by' => 'Created By',
        'created_at' => 'Created At',
        'voided_at' => 'Voided At',
        'voided_by' => 'Voided By',
    ],
    
    // Statuses
    'status' => [
        'pending' => 'Pending',
        'sent' => 'Sent',
        'paid' => 'Paid',
        'partially_paid' => 'Partially Paid',
        'overdue' => 'Overdue',
        'cancelled' => 'Voided',
        'voided' => 'Voided',
    ],
    
    // Actions
    'actions' => [
        'create' => 'Create Bill',
        'edit' => 'Edit Bill',
        'view' => 'View Bill',
        'send' => 'Send Bill',
        'print' => 'Print Bill',
        'download_pdf' => 'Download PDF',
        'mark_paid' => 'Mark as Paid',
        'pay' => 'Record Payment',
        'view_payment' => 'View Payment',
        'cancel' => 'Void Bill',
        'void' => 'Void Bill',
    ],
    
    // Messages
    'messages' => [
        'created' => 'Bill created successfully.',
        'updated' => 'Bill updated successfully.',
        'deleted' => 'Bill deleted successfully.',
        'sent' => 'Bill sent to customer successfully.',
        'cancelled' => 'Bill voided successfully.',
        'voided' => 'Bill voided successfully.',
        'cannot_void_paid' => 'Cannot void a paid bill.',
        'already_voided' => 'This bill has already been voided.',
        'not_found' => 'Bill not found.',
        'already_paid' => 'This bill has already been paid.',
        'cannot_edit_paid' => 'Cannot edit a paid bill.',
        'cannot_edit_voided' => 'Cannot edit a voided bill.',
        'cannot_pay_voided' => 'Cannot pay a voided bill.',
        'payment_recorded' => 'Payment recorded successfully.',
    ],
    
    // Stats
    'stats' => [
        'total_bills' => 'Total Bills',
        'total_amount' => 'Total Amount',
        'paid_bills' => 'Paid Bills',
        'unpaid_bills' => 'Unpaid Bills',
        'overdue_bills' => 'Overdue Bills',
        'voided_bills' => 'Voided Bills',
        'collection_rate' => 'Collection Rate',
    ],
    
    // Form Labels
    'form' => [
        'create_title' => 'Assign Bill',
        'edit_title' => 'Edit Bill',
        'select_customer' => 'Customer',
        'search_customer_placeholder' => 'Search customer name, reference, meter...',
        'type_to_search' => 'Type to search...',
        'no_customers_found' => 'No customers found',
        'billing_month' => 'Billing Month',
        'due_date' => 'Due Date',
        'amount' => 'Amount',
        'currency' => 'ETB',
        'notes' => 'Notes',
        'enter_amount' => 'Enter bill amount',
        'enter_description' => 'Enter description (optional)',
        'calculate_from_reading' => 'Calculate from meter reading',
        'save' => 'Save',
        'cancel' => 'Cancel',
    ],

    // Modal
    'modal' => [
        'delete_warning' => 'This action cannot be undone!',
        'cancel' => 'Cancel',
        'void_title' => 'Void Bill',
        'void_confirm' => 'Are you sure you want to void this bill?',
        'void_reason_label' => 'Reason for voiding (required)',
        'void_reason_placeholder' => 'Enter the reason why this bill is being voided...',
        'void_warning' => 'Voiding will unlink the associated meter reading and make the bill permanently void. This action cannot be undone.',
        'pay_title' => 'Record Payment',
        'pay_amount' => 'Amount Paid',
        'pay_channel' => 'Payment Channel',
        'pay_receipt' => 'Receipt Number (optional)',
        'pay_receipt_placeholder' => 'e.g. RCP-00123',
        'pay_date' => 'Payment Date',
    ],

    // Channels
    'channels' => [
        'cash' => 'Cash',
        'telebirr' => 'Telebirr',
        'ussd' => 'USSD',
        'sms' => 'SMS',
    ],

    // Search
    'search' => [
        'customer' => 'Search customer',
        'placeholder' => 'Customer name',
        'no_results' => 'No bills found.',
    ],

    // Filters
    'filters' => [
        'status' => 'Status',
        'all' => 'All',
        'month' => 'Billing Month',
        'clear' => 'Clear',
        'filter' => 'Filter',
        'reset' => 'Reset',
        'customer_label' => 'Customer (name or ID)',
        'customer_placeholder' => 'e.g. John or 123',
        'voided' => 'Voided',
    ],

    // Table
    'table' => [
        'number' => 'No.',
        'customer' => 'Customer',
        'month' => 'Month',
        'total' => 'Total',
        'status' => 'Status',
        'due' => 'Due',
        'biller' => 'Biller',
        'billing_month' => 'Billing Month',
        'amount' => 'Amount',
        'penalty' => 'Penalty',
        'created' => 'Created',
        'no_bills' => 'No bills assigned yet.',
    ],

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
        'void_info' => 'Void Information',
        'void_reason' => 'Void Reason',
        'receipt' => 'Receipt',
        'paid_at' => 'Paid At',
        'no_payments' => 'No payments',
        'edit' => 'Edit',
        'generated_from_reading' => 'Generated from meter reading #:id: :consumption m³ (Consumption: :consumption_amount + Meter Rent: :meter_rent)',
        'consumption_charge' => 'Consumption Charge',
        'meter_rent' => 'Meter Rental Fee',
        'generated_from' => 'Generated From',
        'meter_reading_info' => 'Meter Reading Information',
        'reading_id' => 'Reading',
    ],

    // Month names
    'months' => [
        '1' => 'January',
        '2' => 'February',
        '3' => 'March',
        '4' => 'April',
        '5' => 'May',
        '6' => 'June',
        '7' => 'July',
        '8' => 'August',
        '9' => 'September',
        '10' => 'October',
        '11' => 'November',
        '12' => 'December',
    ],

    // Short month names
    'months_short' => [
        '1' => 'Jan',
        '2' => 'Feb',
        '3' => 'Mar',
        '4' => 'Apr',
        '5' => 'May',
        '6' => 'Jun',
        '7' => 'Jul',
        '8' => 'Aug',
        '9' => 'Sep',
        '10' => 'Oct',
        '11' => 'Nov',
        '12' => 'Dec',
    ],

    // Errors
    'errors' => [
        'create_unauthorized' => 'You do not have permission to create bills for this customer.',
        'update_unauthorized' => 'You do not have permission to update this bill.',
        'void_unauthorized' => 'You do not have permission to void this bill.',
        'delete_unauthorized' => 'You do not have permission to delete this bill.',
        'quota_exceeded' => 'You have reached your daily bill limit. You can create :remaining more bills today (quota: :quota).',
        'manual_creation_requires_approval' => 'Manual bill creation of :amount exceeds the approval threshold. Admin approval required.',
        'voiding_requires_approval' => 'Bill voiding of :amount exceeds the approval threshold. Admin approval required.',
    ],
];
