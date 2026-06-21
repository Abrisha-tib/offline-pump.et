<?php

return [
    'title' => 'የፋይናንስ ሪፖርቶች',
    
    // Filters
    'filters' => [
        'from' => 'ከ',
        'to' => 'እስከ',
        'payment_status' => 'የክፍያ ሁኔታ',
        'channel' => 'ቻናል',
        'customer' => 'ደንበኛ',
        'bill_status' => 'የሂሳብ ሁኔታ',
        'all' => 'ሁሉም',
        'all_customers' => 'ሁሉም ደንበኞች',
        'apply' => 'አጣራ',
        'reset' => 'አጥራ',
        'reports.filters.status' => 'ሁኔታ'      
    ],
    
    // Payment Statuses
    'payment_status' => [
        'initiated' => 'የተጀመረ',
        'success' => 'ተሳክቷል',
        'failed' => 'አልተሳካም',
        'reversed' => 'ተመለሰ',
    ],
    
    // Channels
    'channels' => [
        'telebirr' => 'ቴሌብር',
        'ussd' => 'ዩኤስኤስዲ',
        'sms' => 'ኤስኤምኤስ',
        'cash' => 'ጥሬ ገንዘብ',
    ],
    
    // KPI Cards
    'kpi' => [
        'total_collections' => 'ጠቅላላ ገቢ',
        'total_payments' => 'ጠቅላላ ክፍያዎች',
        'outstanding' => 'የሚጠበቅ',
        'pending' => 'በመጠባበቅ ላይ',
        'overdue' => 'ጊዜ ያለፈበት',
        'collection_rate' => 'የገቢ መጠን',
        'target' => ' Ꭿ',
        'penalties' => 'የተሰበሰቡ ቅጣቶች',
        'overdue_bills' => 'የጊዜያቸው ያለፈ ሂሳቦች',
        'last_month' => 'ያለፈው ወር',
    ],
    
    // Period Comparison
    'period_comparison' => [
        'title' => 'ወራዊ ማወሳቀል',
        'current' => 'በዚህ ወር',
        'last_month' => 'ያለፈው ወር',
        'last_year' => 'ያለፈው አመት',
    ],
    
    // Bill Summary
    'bill_summary' => [
        'title' => 'የሂሳብ ማጠቃለያ',
    ],
    
    // Charts
    'charts' => [
        'revenue_trend' => 'የገቢ መጠን (12 ወራት)',
        'collections' => 'የተሰበሰበ ገንዘብ',
        'outstanding' => 'የሚጠበቅ ገንዘብ',
        'channels' => 'የክፍያ ቻናሎች',
        'status_distribution' => 'የሂሳብ ሁኔታ ድርሰት',
    ],
    
    // Aging
    'aging' => [
        'title' => 'የጊዜ ሂሳብ ትንተና',
        'days' => 'ቀናት',
    ],
    
    // Top Customers
    'top_customers' => [
        'title' => 'ከፍተኛ 10 ደንበኞች',
    ],
    
    // Payment Patterns
    'patterns' => [
        'title' => 'የክፍያ ስርዓተ-መሰረት',
        'avg_payment' => 'አማካይ ክፍያ',
        'by_day' => 'በቀን የሚከፈሉ',
        'peak_hours' => 'ከፍተኛ ሰዓታት',
    ],
    
    // Ledger
    'ledger' => [
        'title' => 'የፋይናንስ ማጠቃለያ (መዝገብ)',
        'account' => 'ሂሳብ',
        'debit' => 'ዴቢት',
        'credit' => 'ክሬዲት',
        'net' => 'የቀረው',
    ],
    
    // Table
    'table' => [
        'customer' => 'ደንበኛ',
        'amount' => 'መጠን',
        'status' => 'ሁኔታ',
        'channel' => 'ቻናል',
        'paid_at' => 'የተከፈለበት ቀን',
    ],
    
    // Export
    'export' => [
        'title' => 'ላክ',
        'csv' => 'ክፍያዎች CSV ላክ',
        'bills_csv' => 'ሂሳቦች CSV ላክ',
        'pdf' => 'አትም / PDF',
    ],
    
    // Tabs
    'tabs' => [
        'payments' => 'ክፍያዎች',
        'bills' => 'ሂሳቦች',
        'trends' => 'አናሻሽዎች',
    ],
    
    // Trend Period
    'trend_period' => [
        '7_days' => 'የመጨረሻ 7 ቀናት',
        '1_month' => 'የመጨረሻ 1 ወር',
        '3_months' => 'የመጨረሻ 3 ወራት',
        '6_months' => 'የመጨረሻ 6 ወራት',
        '1_year' => 'የመጨረሻ 1 ዓመት',
    ],
    
    // Sections
    'sections' => [
        'payment_list' => 'የክፍያ ዝርዝር',
        'channels' => 'ቻናሎች',
        'bill_status' => 'የሂሳብ ሁኔታ ማጠቃለያ',
        'aging' => 'የጊዜ ትንተና',
        'ledger' => 'የመዝገብ ማጠቃለያ',
        'revenue_trend' => 'የገቢ አናሻሽዎች',
        'comparison' => 'ወራዊ ማወሳቀል',
        'top_customers' => 'ከፍተኛ ደንበኞች',
    ],
    
    // General
    'transactions' => 'ግብይቶች',
    'payments' => 'ክፍያዎች',
    'recent_payments' => 'የቅርብ ጊዜ ክፍያዎች',
    'view_all' => 'ሁሉንም ተመልከት',
    'no_data' => 'ምንም መረጃ የለም',
];
