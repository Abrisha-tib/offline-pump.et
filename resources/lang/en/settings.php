<?php

return [
    'title' => 'Settings',
    'subtitle' => 'Manage your application preferences',
    'saved' => 'Settings saved successfully.',
    
    // Tabs
    'tabs' => [
        'regional'   => 'Regional',
        'billing'    => 'Billing',
        'pricing'    => 'Pricing',
        'penalties'  => 'Penalties',
        'field_ops'  => 'Field Operations',
        'organization' => 'Organization',
        'notifications' => 'Notifications',
        'security'   => 'Security',
    ],
    
    // Regional Settings
    'regional' => [
        'title' => 'Regional Settings',
        'description' => 'Configure language, timezone, and formatting options',
        
        'language' => [
            'label' => 'Language',
            'description' => 'Display language for the application interface',
            'options' => [
                'en' => 'English',
                'am' => 'Amharic (አማርኛ)',
            ],
        ],
        
        'timezone' => [
            'label' => 'Timezone',
            'description' => 'Local timezone for dates and times',
        ],
        
        'date_format' => [
            'label' => 'Date Format',
            'description' => 'How dates are displayed throughout the system',
            'options' => [
                'd/m/Y' => '31/12/2024',
                'm/d/Y' => '12/31/2024',
                'Y-m-d' => '2024-12-31',
                'd-m-Y' => '31-12-2024',
            ],
        ],
        
        'currency_display' => [
            'label' => 'Currency Display',
            'description' => 'How prices and amounts are shown',
            'options' => [
                'code' => 'ETB (Code)',
                'name' => 'Birr',
            ],
        ],
    ],
    
    // Billing Settings
    'billing' => [
        'title' => 'Billing Settings',
        'description' => 'Configure bill generation and due dates',
        
        'due_date_offset' => [
            'label' => 'Due Date Offset',
            'description' => 'Number of days after month end when payment becomes due',
            'suffix' => 'days',
        ],

        'bill_hold_hours' => [
            'label'       => 'Bill Review Hold Period',
            'description' => 'Set to 0 to generate bills immediately.',
            'suffix'      => 'hours',
            'hint'        => 'Recommended: 48 hours. Max: 168 hours (7 days).',
        ],
        
        'bill_prefix' => [
            'label' => 'Bill Number Prefix',
            'description' => 'Prefix for generated bill numbers',
        ],
        
        'auto_generate' => [
            'label' => 'Auto-generate Bills',
            'description' => 'Automatically generate bills at the start of each month',
        ],
    ],
    
    // Penalty Settings
    'penalties' => [
        'title' => 'Late Payment Penalties',
        'description' => 'Configure penalties for overdue bills',
        
        'grace_period' => [
            'label' => 'Grace Period',
            'description' => 'Days after due date before late penalties apply',
            'suffix' => 'days',
        ],
        
        'calculation' => [
            'label' => 'Penalty Calculation',
            'description' => 'How late payment penalties are computed',
            'options' => [
                'flat' => 'Flat fee',
                'daily' => 'Daily rate',
                'percentage' => 'Percentage of bill',
            ],
        ],
        
        'flat_amount' => [
            'label' => 'Penalty Amount',
            'description' => 'Fixed amount charged for late payment',
        ],
        
        'daily_amount' => [
            'label' => 'Daily Penalty',
            'description' => 'Amount charged per day overdue',
        ],
        
        'amount' => [
            'label' => 'Penalty Amount',
            'description' => 'Amount charged for each overdue period',
            'hints' => [
                'daily' => 'Amount charged for each day overdue',
                'flat' => 'Fixed amount charged once per overdue bill',
            ],
        ],
        
        'percentage' => [
            'label' => 'Penalty Rate',
            'description' => 'Percentage of total bill charged as penalty',
            'suffix' => '%',
        ],
        
        'max_penalty' => [
            'label' => 'Maximum Penalty',
            'description' => 'Maximum penalty amount (0 for unlimited)',
        ],
    ],
    
    // Pricing Settings
    'pricing' => [
        'title' => 'Water Pricing',
        'description' => 'Configure tiered pricing for water consumption',

        'customer_types' => [
            'personnel' => 'Personnel',
            'company' => 'Company',
            'government' => 'Government',
            'industry' => 'Industry',
        ],

        'sections' => [
            'tiers' => 'Consumption tiers',
            'preview' => 'Preview',
            'meter_rent' => 'Meter rent',
        ],

        'tier_columns' => [
            'volume' => 'Volume range (m³)',
            'rate' => 'Rate per m³',
        ],

        'move_up' => 'Move tier up',
        'move_down' => 'Move tier down',
        'remove_tier' => 'Remove tier',

        'slabs' => [
            'label' => 'Pricing Tiers',
            'description' => 'Set consumption limits and rates for each pricing tier. Leave limit empty for unlimited final tier.',
            'add' => 'Add Tier',
            'hint' => 'The last tier should have an empty limit to indicate unlimited consumption at that rate.',
            'min_required' => 'At least one pricing tier is required.',
        ],

        'calculator' => [
            'title' => 'Test Pricing Calculator',
            'consumption_label' => 'Consumption (m³)',
            'estimated_cost' => 'Estimated Cost',
            'breakdown_title' => 'Calculation Breakdown:',
        ],

        'tier_table' => [
            'tier' => 'Tier',
            'range' => 'Range (m³)',
            'rate' => 'Rate',
            'max_cost' => 'Max Cost in Tier',
            'tier_label' => 'Tier',
        ],

        'slabs_personnel' => [
            'label' => 'Personnel Pricing',
            'description' => 'Set consumption limits and rates for Personnel customers. Leave limit empty for unlimited final tier.',
            'add' => 'Add Personnel Tier',
        ],

        'slabs_company' => [
            'label' => 'Organization Pricing',
            'description' => 'Set consumption limits and rates for Company customers. Leave limit empty for unlimited final tier.',
            'add' => 'Add Company Tier',
        ],

        'slabs_government' => [
            'label' => 'Government Organization Pricing',
            'description' => 'Set consumption limits and rates for Government Organization customers. Leave limit empty for unlimited final tier.',
            'add' => 'Add Government Tier',
        ],

        'slabs_industry' => [
            'label' => 'Industry Pricing',
            'description' => 'Set consumption limits and rates for Industry customers. Leave limit empty for unlimited final tier.',
            'add' => 'Add Industry Tier',
        ],

        'meter_rent' => [
            'suffix' => 'month',
            'inch' => 'inch',
        ],

        'meter_rent_per_inch_personnel' => [
            'label'       => 'Meter Rent Rate (Personnel)',
            'description' => 'Monthly rent charged per inch of meter size for personnel customers',
        ],

        'meter_rent_per_inch_company' => [
            'label'       => 'Meter Rent Rate (Company)',
            'description' => 'Monthly rent charged per inch of meter size for company customers',
        ],

        'meter_rent_per_inch_government' => [
            'label'       => 'Meter Rent Rate (Government)',
            'description' => 'Monthly rent charged per inch of meter size for government customers',
        ],

        'meter_rent_per_inch_industry' => [
            'label'       => 'Meter Rent Rate (Industry)',
            'description' => 'Monthly rent charged per inch of meter size for industry customers',
        ],
    ],
    
    // Notification Settings
    'notifications' => [
        'title' => 'Notification Settings',
        'description' => 'Configure email and SMS notifications',
        
        'bill_reminder' => [
            'label' => 'Bill Reminder',
            'description' => 'Send reminder before due date',
        ],
        
        'overdue_notice' => [
            'label' => 'Overdue Notice',
            'description' => 'Send notice when bill becomes overdue',
        ],
        
        'payment_confirmation' => [
            'label' => 'Payment Confirmation',
            'description' => 'Send receipt after payment received',
        ],
        
        'reminder_days' => [
            'label' => 'Reminder Days',
            'description' => 'Days before due date to send reminder',
        ],
    ],
    
    // Buttons
    'buttons' => [
        'save' => 'Save Changes',
        'cancel' => 'Cancel',
        'reset' => 'Reset to Defaults',
    ],

    // Field Operations
    'field_ops' => [
        'manual_entry' => [
            'label'       => 'Allow Manual Customer Entry',
            'description' => 'When disabled, workers must scan the meter QR code and cannot search for customers manually. Disable this to enforce field presence.',
            'enabled'     => 'Allowed',
            'disabled'    => 'QR scan only',
        ],
        'meter_photo' => [
            'label'       => 'Require Meter Photo',
            'description' => 'Workers must photograph the meter display when submitting a reading. The system uses OCR to verify the photo matches the entered value. Unreadable photos are flagged for supervisor review.',
            'enabled'     => 'Required',
            'disabled'    => 'Not required',
        ],
        'store_photos' => [
            'label'       => 'Store Meter Photos',
            'description' => 'Keep meter photos on disk as a permanent audit record. When off, photos are used for OCR verification only then discarded — recommended for high-volume billers (100k+ readings/month) to save storage.',
            'enabled'     => 'Stored',
            'disabled'    => 'Discard after verification',
        ],
    ],

    // Organization
    'organization' => [
        'lang_common' => 'Common',
        'lang_en' => 'English',
        'lang_am' => 'Amharic',
        'name_en' => [
            'label' => 'Organization Name (English)',
            'description' => 'Full legal name in English as it appears on official documents.',
            'placeholder' => 'e.g., Addis Ababa Water and Sewerage Authority',
        ],
        'name_am' => [
            'label' => 'Organization Name (Amharic)',
            'description' => 'Full legal name in Amharic for receipts and bilingual documents.',
            'placeholder' => 'e.g., የአዲስ አበባ ውኃ እና ሙሉ ሰርቪስ ባለሥልጣን',
        ],
        'phone' => [
            'label' => 'Phone Number',
        ],
        'email' => [
            'label' => 'Email Address',
        ],
        'address_en' => [
            'label' => 'Address (English)',
        ],
        'address_am' => [
            'label' => 'Address (Amharic)',
        ],
        'tin' => [
            'label' => 'TIN (Tax ID)',
        ],
        'logo' => [
            'label' => 'Organization Logo',
            'description' => 'PNG, JPG, or SVG. Recommended size: 200x200px.',
        ],
        'stamp' => [
            'label' => 'Official Stamp / Seal',
            'description' => 'PNG with transparent background recommended.',
        ],
        'choose' => 'Choose',
        'replace' => 'Replace',
        'remove' => 'Remove',
        'no_image' => 'No image uploaded',
    ],
];
