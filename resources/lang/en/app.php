<?php

return [
    // Application
    'app_name' => 'PUMP',
    'tagline' => 'Water Bill Management System',
    
    // Navigation
    'nav' => [
        'dashboard' => 'Dashboard',
        'super_dashboard' => 'Super Dashboard',
        'customers' => 'Customers',
        'bills' => 'Bills',
        'inventory' => 'Inventory',
        'meter_readings' => 'Meter Readings',
        'payments' => 'Payments',
        'reports' => 'Reports',
        'audits' => 'Audit Logs',
        'misc_charges' => 'Misc Charges',
        'journal_entries' => 'Journal Entries',
        'financial_statements' => 'Financial Statements',
        'settings' => 'Settings',
        'billers' => 'Billers',
        'users' => 'Users',
        'roles' => 'Roles & Permissions',
        'account' => 'My Account',
        'manage_mfa' => 'Manage MFA',
        'logout' => 'Logout',
        'login' => 'Login',
        'register' => 'Register',
        'back' => 'Back',
        'home' => 'Home',
        'signed_in_as' => 'Signed in as',
        'client_services' => 'Client Services',
        'billing' => 'Billing',
        'properties' => 'Properties',
        'finance' => 'Finance',
    ],
    
    // Common Actions
    'actions' => [
        'create' => 'Create',
        'edit' => 'Edit',
        'update' => 'Update',
        'delete' => 'Delete',
        'save' => 'Save',
        'cancel' => 'Cancel',
        'confirm' => 'Confirm',
        'view' => 'View',
        'search' => 'Search',
        'filter' => 'Filter',
        'reset'  => 'Reset',
        'export' => 'Export',
        'download' => 'Download',
        'print' => 'Print',
        'send' => 'Send',
        'close' => 'Close',
        'next' => 'Next',
        'previous' => 'Previous',
        'submit' => 'Submit',
        'select' => 'Select',
        'clear' => 'Clear',
        'refresh' => 'Refresh',
        'back' => 'Back',
        'powered_by' => 'Powered by',
    ],
    
    // Common Labels
    'labels' => [
        'name' => 'Name',
        'email' => 'Email',
        'phone' => 'Phone',
        'address' => 'Address',
        'status' => 'Status',
        'date' => 'Date',
        'time' => 'Time',
        'amount' => 'Amount',
        'total' => 'Total',
        'description' => 'Description',
        'notes' => 'Notes',
        'reference' => 'Reference',
        'number' => 'Number',
        'type' => 'Type',
        'category' => 'Category',
        'created_at' => 'Created At',
        'updated_at' => 'Updated At',
        'by' => 'By',
        'actions' => 'Actions',
    ],
    
    // Common Terms
    'common' => [
        'total' => 'Total',
        'amount' => 'Amount',
        'status' => 'Status',
        'bill' => 'Bill',
        'search_by_customer' => 'Search by customer name...',
    ],
    
    // Status Messages
    'status' => [
        'active' => 'Active',
        'inactive' => 'Inactive',
        'pending' => 'Pending',
        'completed' => 'Completed',
        'paid' => 'Paid',
        'unpaid' => 'Unpaid',
        'overdue' => 'Overdue',
        'cancelled' => 'Cancelled',
        'failed' => 'Failed',
        'success' => 'Success',
        'processing' => 'Processing',
    ],
    
    // CRUD Messages
    'messages' => [
        'created' => ':resource created successfully.',
        'updated' => ':resource updated successfully.',
        'deleted' => ':resource deleted successfully.',
        'saved' => 'Changes saved successfully.',
        'error' => 'An error occurred. Please try again.',
        'not_found' => ':resource not found.',
        'confirm_delete' => 'Are you sure you want to delete this :resource?',
        'no_records' => 'No records found.',
        'loading' => 'Loading...',
        'locale_switched' => 'Language switched successfully.',
        'multiple_errors' => 'Please correct the following errors:',
    ],
    
    // Confirmation Dialogs
    'confirm' => [
        'title' => 'Please Confirm',
        'yes' => 'Yes',
        'no' => 'No',
        'are_you_sure' => 'Are you sure?',
        'cannot_undo' => 'This action cannot be undone.',
    ],
    
    // Language
    'language' => [
        'title' => 'Language',
        'current' => 'Current Language',
        'english' => 'English',
        'amharic' => 'Amharic (አማርኛ)',
    ],
    
    // Regional Settings
    'regional' => [
        'timezone' => 'Timezone',
        'date_format' => 'Date Format',
        'currency' => 'Currency',
        'language' => 'Language',
    ],

    // Account Page
    'account' => [
        'title' => 'My Account',
        'profile_info' => 'Profile Information',
        'change_password' => 'Change Password (optional)',
        'current_password' => 'Current Password',
        'current_password_hint' => 'Required only if you set a new password.',
        'new_password' => 'New Password',
        'confirm_password' => 'Confirm New Password',
        'password_strength' => 'Password Strength',
        'password_strength_hint' => 'We require a strong password: at least 12 characters, with upper and lower case, numbers, and symbols. Weak passwords are rejected.',
        'save_changes' => 'Save Changes',
        'not_started' => 'Not started',
        'start_typing' => 'Start typing to check strength',
    ],
];
