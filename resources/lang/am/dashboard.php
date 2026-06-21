<?php

return [
    'title' => 'ዳሽቦርድ',
    'welcome' => 'እንኳን በደህና መጡ፣ :name',
    'welcome_back' => 'እንኳን በደህና ተመለሱ',
    
    // Stats Cards
    'stats' => [
        'total_customers' => 'ጠቅላላ ደንበኞች',
        'active_customers' => 'ንቁ ደንበኞች',
        'active_accounts' => 'ንቁ አካውንቶች',
        'total_bills' => 'ጠቅላላ ደረሰኞች',
        'pending_bills' => 'ያልተከፈሉ ሂሳቦች',
        'overdue_bills' => 'የጊዜያቸው ያለፈባቸው ደረሰኞች',
        'total_payments' => 'ጠቅላላ ክፍያዎች',
        'todays_payments' => 'የዛሬ ክፍያዎች',
        'monthly_revenue' => 'የወሩ ገቢ',
        'collection_rate' => 'የአሰባሰብ ምጣኔ',
        'outstanding_amount' => 'ያልተከፈለ መጠን',
        'collections_mtd' => 'በዚህ ወር የተሰበሰበ',
        'this_month' => 'የዚህ ወር',
        'awaiting_payment' => 'ክፍያ የሚጠብቁ',
        'target' => 'ግብ',
    ],
    'no_stats_available' => 'ለእርስዎ ሚና ስታቲስቲክስ የሉም።',
    'no_actions_available' => 'ለእርስዎ ሚና ፈጣን ተግባራት የሉም።',

    // Quick Actions
    'quick_actions' => [
        'title' => 'ፈጣን ተግባራት',
        'create_bill' => 'ደረሰኝ ፍጠር',
        'record_payment' => 'ክፍያ መዝግብ',
        'add_customer' => 'ደንበኛ ጨምር',
        'new_customer' => 'አዲስ ደንበኛ',
        'assign_bill' => 'ሂሳብ መድብ',
        'view_payments' => 'ክፍያዎችን ተመልከት',
        'generate_report' => 'ሪፖርት ፍጠር',
        'customer_lookup' => 'ደንበኛ ፈልግ',
        'view_settings' => 'ቅንብሮችን ተመልከት',
        'add_reading' => 'ማንበብያ ጨምር',
        'scan_qr' => 'QR ስካን አድርግ',
        'view_bills' => 'ሂሳቦችን ተመልከት',
        'my_readings' => 'የእኔ ማንበብያዎች',
    ],
    
    // Recent Activity
    'recent' => [
        'payments' => 'የቅርብ ጊዜ ክፍያዎች',
        'bills' => 'የቅርብ ጊዜ ደረሰኞች',
        'customers' => 'አዲስ ደንበኞች',
        'activity' => 'የቅርብ ጊዜ እንቅስቃሴ',
        'no_payments' => 'የቅርብ ጊዜ ክፍያዎች የሉም',
        'view_all' => 'ሁሉንም ተመልከት',
    ],
    
    // Table Headers
    'table' => [
        'receipt_number' => 'የደረሰኝ ቁጥር',
        'customer' => 'ደንበኛ',
        'amount' => 'መጠን',
        'status' => 'ሁኔታ',
        'time' => 'ሰዓት',
        'date' => 'ቀን',
        'due_date' => 'የመጨረሻ ቀን',
    ],
    
    // Aging Analysis
    'aging' => [
        'title' => 'የዕድሜ ትንተና',
        'current' => 'የአሁን',
        'days_1_15' => '1-15 ቀናት',
        'days_16_30' => '16-30 ቀናት',
        'over_30_days' => 'ከ30 ቀን በላይ',
    ],
    
    // Payment Channels
    'payment_channels' => [
        'title' => 'የክፍያ አማራጮች',
        'no_payments_today' => 'ዛሬ ክፍያዎች የሉም',
    ],
    
    // Chart Labels
    'charts' => [
        'revenue_trend' => 'የገቢ አዝማሚያ',
        'payment_methods' => 'የክፍያ ዘዴዎች',
        'bill_status' => 'የደረሰኝ ሁኔታ ስርጉርጉሩ',
        'monthly_comparison' => 'የወርሃዊ ማወዳደር',
    ],
    
    // Time Periods
    'periods' => [
        'today' => 'ዛሬ',
        'this_week' => 'ይህ ሳምንት',
        'this_month' => 'ይህ ወር',
        'last_month' => 'ያለፈው ወር',
        'this_year' => 'ይህ ዓመት',
        'last_7_days' => 'ያለፉት 7 ቀናት',
        'last_30_days' => 'ያለፉት 30 ቀናት',
    ],
    
    // Notifications
    'notifications' => [
        'title' => 'ማሳወቂያዎች',
        'overdue_bills' => 'የጊዜያቸው ያለፈባቸው :count ደረሰኞች አሉዎት',
        'pending_payments' => ':count ክፍያዎች ማረጋገጥ በመጠባበቅ ላይ',
        'new_customers' => 'በዚህ ወር :count አዲስ ደንበኞች',
        'system_alerts' => 'የስርዓት ማንቂያዎች',
        'view_all' => 'ሁሉንም ተመልከት',
        'mark_read' => 'እንደተነበበ ምልክት አድርግ',
    ],
    
    // System Status
    'system' => [
        'status' => 'የስርዓት ሁኔታ',
        'operational' => 'በስራ ላይ',
        'maintenance' => 'በጥገና ላይ',
        'last_updated' => 'መጨረሻ የተዘመነ',
    ],

    // Worker Dashboard
    'worker' => [
        'welcome_morning' => 'እንደምን ዋሉ',
        'welcome_afternoon' => 'እንደምን አደሩ',
        'welcome_evening' => 'እንደምን ነጋ',
        'overview' => 'የዕለቱ ስራ ማጠቃለያ',
        'bills_assigned_today' => 'ዛሬ የተመደቡ ሂሳቦች',
        'pending_bills' => 'በመጠባበቅ ላይ ያሉ ሂሳቦች',
        'penalties_today' => 'ዛሬ የተጣሉ ቅጣሎች',
        'find_customer' => 'ደንበኛ ፈልግ',
        'find_customer_desc' => 'በስም ወይም በመለያ ፈልግ',
        'new_bill' => 'አዲስ ሂሳብ',
        'new_bill_desc' => 'ለደንበኛ ሂሳብ መድብ',
        'my_bills' => 'የእኔ ሂሳቦች',
        'my_bills_desc' => 'የተመደቡ ሂሳቦችን ተመልከት',
        'print_reports' => 'ሪፖርት አትም',
        'print_reports_desc' => 'የዕለቱ ሪፖርት አውጣ',
        'recent_assigned' => 'የተመደቡ ሂሳቦች',
        'todays_tasks' => 'የዛሬ ተግባሮች',
        'recent_activity' => 'የቅርብ ጊዜ እንቅስቃሴ',
        'no_recent_bills' => 'የቅርብ ጊዜ ሂሳቦች የሉም',
        'no_recent_activity' => 'የቅርብ ጊዜ እንቅስቃሴ የለም',
        'no_recent_payments' => 'የቅርብ ጊዜ ክፍያዎች የሉም',
        // Stats
        'readings_today' => 'የዛሬ ማንበብያዎች',
        'readings_recorded' => 'የተመዘገቡ ማንበብያዎች',
        'readings_month' => 'የዚህ ወር ማንበብያዎች',
        'this_month' => 'በዚህ ወር',
        'bills_generated' => 'የተፈጠሩ ሂሳቦች',
        'from_readings' => 'ከማንበብያዎች',
        'customers_served' => 'የተገለገሉ ደንበኞች',
        'unique_customers' => 'ልዩ ደንበኞች',
        // Tasks
        'tasks_title' => 'ተግባሮች',
        'overdue_accounts' => 'የጊዜያቸው ያለፈ አካውንቶች',
        'incomplete_records' => 'አልተሟሉ መዝገቦች',
        'yes' => 'አዎ',
        'no' => 'አይ',
        // Tables
        'recent_readings' => 'የቅርብ ጊዜ ማንበብያዎች',
        'recent_bills' => 'የቅርብ ጊዜ ሂሳቦች',
        'reading' => 'ማንበብያ',
        'billed' => 'የተመደበ',
        'pending' => 'በመጠባበቅ ላይ',
        'no_readings' => 'የቅርብ ጊዜ ማንበብያዎች የሉም',
        'no_bills' => 'የቅርብ ጊዜ ሂሳቦች የሉም',
        // Tasks
        'task_review_overdue' => 'የጊዜያቸው ያለፈ ሂሳቦችን መመርመር',
        'task_review_overdue_meta' => ':count ሂሳቦች በመጠባበቅ ላይ',
        'task_process_bills' => 'አዲስ የተመደቡ ሂሳቦችን ማስኬድ',
        'task_process_bills_meta' => 'ለማስኬድ የሚጠብቁ :count ሂሳቦች',
        'task_update_records' => 'የደንበኞች መረጃ መዝግብ',
        'task_update_records_meta' => ':count መዝገቦች ማደስ ያስፈልጋል',
        'task_record_readings' => 'የማንበብያዎች መዝግብ',
        'task_record_readings_completed' => 'የዛሬ ማንበብያዎች ተመዝግበዋል',
        'task_record_readings_pending' => 'ዛሬ ማንበብያዎችዎን ያስመዝግቡ',
        'priority_high' => 'ከፍተኛ',
        'priority_normal' => 'መደበኛ',
        'priority_low' => 'ዝቅተኛ',
    ],

    'registrar' => [
        'view_customers' => 'ደንበኞችን ተመልከት',
        'register_customer' => 'ደንበኛ መዝግብ',
        'import_csv' => 'CSV አስመጣ',
        'active' => 'ንቁ',
        'active_rate' => 'የንቁነት መጠን',
        'this_week' => 'በዚህ ሳምንት',
        'vs_yesterday' => 'ከትናንት :count ጋር',
        'new_this_month' => 'በዚህ ወር አዲስ',
        'registered_today' => 'ዛሬ የተመዘገቡ',
        'todays_new' => 'የዛሬ አዲስ',
        'companies' => 'ድርጅቶች',
        'personnel' => 'ግለሰቦች',
        'inactive' => 'ንቁ ያልሆኑ',
        'needs_attention' => 'ትኩረት ይፈልጋል',
        'registration_trend' => 'የምዝገባ አዝማሚያ (ያለፉት 6 ወራት)',
        'customer_types' => 'የደንበኛ አይነቶች',
        'recently_registered' => 'በቅርቡ የተመዘገቡ',
        'name' => 'ስም',
        'reference_code' => 'የማጣቀሻ ኮድ',
        'meter_no' => 'የሜትር ቁጥር',
        'phone' => 'ስልክ',
        'type' => 'አይነት',
        'registered' => 'የተመዘገበበት',
        'no_customers_yet' => 'እስካሁን የተመዘገቡ ደንበኞች የሉም',
        'new_registrations' => 'አዲስ ምዝገባዎች',
    ],

    // Gregorian months (for date formatting) - mapped to Ethiopian month names
    'gregorian_months' => [
        'Jan' => 'ጥር',
        'Feb' => 'የካቲት',
        'Mar' => 'መጋቢት',
        'Apr' => 'ሚያዝያ',
        'May' => 'ግንቦት',
        'Jun' => 'ሰኔ',
        'Jul' => 'ሐምሌ',
        'Aug' => 'ነሐሴ',
        'Sep' => 'መስከረም',
        'Oct' => 'ጥቅምት',
        'Nov' => 'ኅዳር',
        'Dec' => 'ታህሳስ',
    ],
];
