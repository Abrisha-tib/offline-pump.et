<?php

return [
    'title' => 'ፋይናንስ',
    
    // Navigation
    'nav' => [
        'dashboard' => 'ዳሽቦርድ',
        'customer_lookup' => 'ደንበኛ ፈልግ',
        'bills' => 'ሂሳቦች',
        'payments' => 'ክፍያዎች',
        'reports' => 'ሪፖርቶች',
    ],
    
    // Dashboard
    'dashboard' => [
        'title' => 'የፋይናንስ ዳሽቦርድ',
        'welcome' => 'እንኳን ደህና መጡ፣ :name!',
        'quick_actions' => 'ፈጣን ተግባራት',
        'customer_lookup' => 'ደንበኛ ፈልግ',
        'view_bills' => 'ሂሳቦችን ተመልከት',
        'view_payments' => 'ክፍያዎችን ተመልከት',
        'reports' => 'ሪፖርቶች',
        
        // Stats
        'collection_rate' => 'የመሰብሰብ መጠን',
        'of_billed' => 'ከ :amount የተከፈለ',
        'todays_collections' => 'የዛሬ ክፍያዎች',
        'this_week' => 'በዚህ ሳምንት',
        'vs_last_week' => 'ካለፈው ሳምንት ጋር',
        'no_change' => 'ከባለፈው ሳምንት ጋር ለውጥ የለም',
        'outstanding' => 'ያልተከፈለ',
        'pending_bills' => ':count በመጠባበቅ ላይ ያሉ ሂሳቦች',
        'overdue' => 'ጊዜው ያለፈበት',
        'overdue_bills' => ':count ጊዜው ያለፈባቸው ሂሳቦች',
        'total_customers' => 'ጠቅላላ ደንበኞች',
        'total_bills' => ':count ጠቅላላ ሂሳቦች',
        
        // Charts
        'revenue_trend' => 'የገቢ አዝማሚያ (6 ወራት)',
        'billed' => 'የተከፈለ',
        'collected' => 'የተሰበሰበ',
        'top_customers' => 'ከፍተኛ ደንበኞች',
        'recent_activity' => 'የቅርብ ጊዜ እንቅስቃሴ',
        'no_payment_data' => 'የክፍያ መረጃ የለም',
        'no_recent_activity' => 'የቅርብ ጊዜ እንቅስቃሴ የለም',
    ],
    
    // Customer Lookup
    'lookup' => [
        'title' => 'ደንበኛ ፈልግ',
        'search_label' => 'ደንበኛ ይፈልጉ (ስም፣ ስልክ፣ ሂሳብ፣ ሜትር፣ የከፋይ ኮድ)',
        'search_placeholder' => 'ለምሳሌ አበበ፣ 0911...፣ MTR001',
        'search_button' => 'ፈልግ',
        'results' => 'ውጤቶች',
        'no_results' => 'ገና ውጤት የለም። ደንበኛ ለማግኘት ይፈልጉ።',
        'view_details' => 'ዝርዝሮችን ተመልከት',
        'view_bills' => 'ሂሳቦችን ተመልከት',
        'no_actions' => 'ምንም ተግባራት የሉም',
        
        // Table
        'table' => [
            'number' => '#',
            'name' => 'ስም',
            'phone' => 'ስልክ',
            'meter' => 'የሜትር ቁጥር',
            'status' => 'ሁኔታ',
            'outstanding' => 'ያልተከፈለ',
            'actions' => 'ተግባራት',
        ],
    ],
    
    // Customer Details
    'customer' => [
        'title' => 'የደንበኛ ዝርዝሮች',
        'back' => 'ተመለስ',
        'name' => 'ስም',
        'reference_code' => 'የማጣቀሻ ኮድ',
        'meter_no' => 'የሜትር ቁጥር',
        'phone' => 'ስልክ',
        'status' => 'ሁኔታ',
        'customer_type' => 'የደንበኛ አይነት',
        'kebele' => 'ቀበሌ',
        'address' => 'አድራሻ',
        'recent_bills' => 'የቅርብ ጊዜ ሂሳቦች',
        'recent_payments' => 'የቅርብ ጊዜ ክፍያዎች',
        'no_bills' => 'ሂሳቦች አልተገኙም',
        'no_payments' => 'ክፍያዎች አልተገኙም',
    ],
    
    // Bills
    'bills' => [
        'title' => 'ሂሳቦች',
        'customer' => 'ደንበኛ',
        'month' => 'ወር',
        'status' => 'ሁኔታ',
        'due_date' => 'የመክፈያ ቀን',
        'actions' => 'ተግባራት',
        'view' => 'ተመልከት',
        'no_bills' => 'ሂሳቦች አልተገኙም',
        'all' => 'ሁሉም',
        'clear' => 'አጽዳ',
        'filter' => 'አጣራ',
        
        // Bill Details
        'details' => [
            'title' => 'የሂሳብ ዝርዝሮች',
            'customer' => 'ደንበኛ',
            'billing_month' => 'የክፍያ ወር',
            'due_date' => 'የመክፈያ ቀን',
            'status' => 'ሁኔታ',
            'amount' => 'መጠን',
            'penalty' => 'ቅጣት',
            'total' => 'ጠቅላላ',
            'notes' => 'ማስታወሻዎች',
            'payments' => 'ክፍያዎች',
            'receipt' => 'ደረሰኝ',
            'paid_at' => 'የተከፈለበት ጊዜ',
            'no_payments' => 'ክፍያዎች የሉም',
        ],
    ],
    
    // Payments
    'payments' => [
        'title' => 'ክፍያዎች',
        'search' => 'ፈልግ',
        'search_placeholder' => 'ደረሰኝ #፣ ደንበኛ፣ ማጣቀሻ...',
        'status' => 'ሁኔታ',
        'channel' => 'ቻናል',
        'customer' => 'ደንበኛ',
        'bill_id' => 'የሂሳብ መለያ',
        'from' => 'ከ',
        'to' => 'እስከ',
        'filter' => 'አጣራ',
        'reset' => 'እንደነበረ መልስ',
        'all' => 'ሁሉም',
        'type_to_search' => 'ለመፈለግ ይጻፉ',
        'no_customers_found' => 'ደንበኞች አልተገኙም',
        
        // Channels
        'channels' => [
            'telebirr' => 'ቴሌብር',
            'ussd' => 'USSD',
        ],
        
        // Table
        'table' => [
            'receipt' => 'ደረሰኝ',
            'customer' => 'ደንበኛ',
            'bill' => 'ሂሳብ',
            'amount' => 'መጠን',
            'status' => 'ሁኔታ',
            'paid_at' => 'የተከፈለበት ጊዜ',
            'channel' => 'ቻናል',
            'view' => 'ተመልከት',
        ],
        'no_payments' => 'ክፍያዎች አልተገኙም',
        
        // Payment Details
        'details' => [
            'title' => 'የክፍያ ዝርዝሮች',
            'customer' => 'ደንበኛ',
            'bill_month' => 'የሂሳብ ወር',
            'amount' => 'መጠን',
            'status' => 'ሁኔታ',
            'telebirr_txn' => 'ቴሌብር ግብይት',
            'receipt' => 'ደረሰኝ',
            'paid_at' => 'የተከፈለበት ጊዜ',
            'channel' => 'ቻናል',
        ],
    ],
    
    // Reports
    'reports' => [
        'title' => 'የፋይናንስ ሪፖርቶች',
        'from' => 'ከ',
        'to' => 'እስከ',
        'payment_status' => 'የክፍያ ሁኔታ',
        'channel' => 'ቻናል',
        'apply' => 'ተግብር',
        'export' => 'ወደ ውጭ ላክ',
        'export_payments_csv' => 'ክፍያዎችን CSV አውጣ',
        'export_bills_csv' => 'ሂሳቦችን CSV አውጣ',
        'export_pdf' => 'PDF አውጣ',
        'all' => 'ሁሉም',
        'success' => 'ተሳክቷል',
        'failed' => 'አልተሳካም',
        
        // Stats
        'total_collections' => 'ጠቅላላ ክፍያዎች',
        'total_payments' => 'ጠቅላላ ክፍያዎች',
        'outstanding' => 'ያልተከፈለ',
        'collection_rate' => 'የመሰብሰብ መጠን',
        
        // Tabs
        'tabs' => [
            'payments' => 'ክፍያዎች',
            'bills' => 'ሂሳቦች',
            'trends' => 'አዝማሚያዎች',
        ],
        
        // Payments Tab
        'payment_list' => 'የክፍያ ዝርዝር',
        'channels' => 'ቻናሎች',
        'no_data' => 'መረጃ የለም',
        
        // Bills Tab
        'bill_status' => 'የሂሳብ ሁኔታ',
        'paid' => 'ተከፍሏል',
        'pending' => 'በመጠባበቅ ላይ',
        'overdue' => 'ጊዜው ያለፈበት',
        'cancelled' => 'ተሰርዟል',
        'aging' => 'የእድሜ ትንተና',
        'current' => 'የአሁን',
        'ledger' => 'ደብተር',
        'account' => 'ሂሳብ',
        'debit' => 'ዴቢት',
        'credit' => 'ክሬዲት',
        'net' => 'ጠቅላላ',
        
        // Trends Tab
        'revenue_trend' => 'የገቢ አዝማሚያ',
        'last_7_days' => 'ባለፉት 7 ቀናት',
        'last_1_month' => 'ባለፈው 1 ወር',
        'last_3_months' => 'ባለፉት 3 ወራት',
        'last_6_months' => 'ባለፉት 6 ወራት',
        'last_1_year' => 'ባለፈው 1 ዓመት',
        'period_comparison' => 'የጊዜ ንፅፅር',
        'current_month' => 'የአሁኑ ወር',
        'last_month' => 'ያለፈው ወር',
        'last_year' => 'ያለፈው ዓመት',
        'top_customers' => 'ከፍተኛ ደንበኞች',
        'payments_count' => ':count ክፍያዎች',
    ],
];
