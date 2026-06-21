<?php

return [
    'title' => 'ክፍያዎች',
    'singular' => 'ክፍያ',
    'recent_payments' => 'የቅርብ ጊዜ ክፍያዎች',

    // Fields
    'fields' => [
        'payment_id' => 'የክፍያ መለያ',
        'transaction_id' => 'የግብይት መለያ',
        'bill' => 'ደረሰኝ',
        'bill_number' => 'የደረሰኝ ቁጥር',
        'customer' => 'ደንበኛ',
        'amount' => 'የክፍያ መጠን',
        'paid_at' => 'የክፍያ ቀን',
        'payment_method' => 'የክፍያ ዘዴ',
        'payment_channel' => 'የክፍያ ሰራዊት',
        'reference_number' => 'የማጣቀሻ ቁጥር',
        'status' => 'የክፍያ ሁኔታ',
        'processed_by' => 'ያስኬደው',
        'notes' => 'የክፍያ ማስታወሻዎች',
    ],
    
    // Payment Methods
    'methods' => [
        'telebirr' => 'ቴሌብር',
        'cash' => 'ጥሬ ገንዘብ',
        'bank_transfer' => 'የባንክ ማስተላለፍ',
        'check' => 'ቼክ',
        'mobile_money' => 'ሞባይል ማኒ',
        'card' => 'ካርድ ክፍያ',
    ],
    
    // Payment Channels
    'channels' => [
        'mobile_app' => 'ሞባይል መተግበሪያ',
        'agent' => 'ወኪል',
        'office' => 'ቢሮ',
        'online' => 'በመስመር ላይ',
    ],
    
    // Statuses
    'status' => [
        'pending' => 'በመጠባበቅ ላይ',
        'completed' => 'የተጠናቀቀ',
        'failed' => 'አልተሳካም',
        'refunded' => 'ተመላሽ የተደረገ',
        'cancelled' => 'ተሰርዟል',
    ],
    
    // Actions
    'actions' => [
        'record' => 'ክፍያ መዝግብ',
        'process' => 'ክፍያ አስኪያ',
        'verify' => 'ክፍያ አረጋግጥ',
        'refund' => 'ክፍያ መልስ',
        'receipt' => 'ደረሰኝ ተመልከት',
        'print_receipt' => 'ደረሰኝ ታምራ',
    ],
    
    // Messages
    'messages' => [
        'recorded' => 'ክፍያ በተሳካ ሁኔታ ተመዝግቧል።',
        'verified' => 'ክፍያ በተሳካ ሁኔታ ተረጋግጧል።',
        'failed' => 'የክፍያ ሂደቱ አልተሳካም።',
        'refunded' => 'ክፍያ በተሳካ ሁኔታ ተመላሽ ተደርጓል።',
        'not_found' => 'ክፍያ አልተገኘም።',
        'already_paid' => 'ይህ ደረሰኝ ቀድሞውኑ በሙሉ ተከፍሏል።',
        'partial_payment' => 'በከፊል የተከፈለ ክፍያ ተመዝግቧል።',
    ],
    
    // Stats
    'stats' => [
        'today_payments' => 'የዛሬ ክፍያዎች',
        'week_payments' => 'ይህ ሳምንት',
        'month_payments' => 'ይህ ወር',
        'total_collected' => 'የተሰበሰበው ጠቅላላ',
        'pending_verification' => 'ማረጋገጥ በመጠባበቅ ላይ',
        'success_rate' => 'የስኬት መጠን',
    ],
    
    // Show
    'show' => [
        'title' => 'የክፍያ ዝርዝሮች',
    ],
    
    // Receipt
    'receipt' => [
        'title' => 'የክፍያ ደረሰኝ',
        'receipt_number' => 'የደረሰኝ ቁጥር',
        'date' => 'ቀን',
        'customer_name' => 'የደንበኛ ስም',
        'bill_reference' => 'የደረሰኝ ማጣቀሻ',
        'amount_paid' => 'የተከፈለ መጠን',
        'payment_method' => 'የክፍያ ዘዴ',
        'thank_you' => 'ክፍያዎን ስለፈጸሙ እናመሰግናለን!',
        'paid_in_full' => 'በሙሉ ተከፍሏል',
        'partial_payment' => 'በከፊል ተከፍሏል',
        'download' => 'PDF አውርድ',
        'org_name' => 'የውሃ አገልግሎት ድርጅት',
        'paid' => 'ተከፍሏል',
        'tin' => 'የታክስ መለያ ቁጥር',
        'phone' => 'ስልክ',
        'email' => 'ኢሜይል',
        'payment_info' => 'የክፍያ መረጃ',
        'status' => 'ሁኔታ',
        'channel' => 'የክፍያ አሰራር',
        'paid_at' => 'የተከፈለበት ቀን',
        'txn_id' => 'የግብይት ቁጥር',
        'customer' => 'ደንበኛ',
        'reference' => 'ማጣቀሻ',
        'meter_no' => 'የሜትር ቁጥር',
        'bill' => 'ሂሳብ',
        'billing_month' => 'የሂሳብ ወር',
        'consumption' => 'ፍጆታ',
        'penalty' => 'ቅጣት',
        'printed_at' => 'የተታተመበት ቀን',
        'authorized_signature' => 'የተረጋገጠ ፊርማ',
        'stamp_area' => 'የቢሮ ማህተም',
    ],

    // Search & Filters
    'search' => [
        'search' => 'ፈልግ',
        'placeholder' => 'የደረሰኝ፣ ግብይት፣ ደንበኛ፣ ሜትር...',
        'customer' => 'ደንበኛ',
        'customer_placeholder' => 'የደንበኛ ስም፣ ማጣቀሻ፣ ሜትር ፈልግ...',
        'type_to_search' => 'ለመፈለግ ይጻፉ...',
        'no_customers_found' => 'ደንበኞች አልተገኙም',
        'no_results' => 'ክፍያዎች አልተገኙም',
    ],

    'filters' => [
        'status' => 'ሁኔታ',
        'all' => 'ሁሉም',
        'channel' => 'ሰራዊት',
        'bill_id' => 'የሂሳብ መለያ',
        'bill_id_placeholder' => 'ለምሳሌ 12',
        'from' => 'ከ',
        'to' => 'እስከ',
        'filter' => 'አጣራ',
        'reset' => 'አስወግድ',
    ],

    // Table
    'table' => [
        'receipt' => 'የደረሰኝ ቁጥር',
        'customer' => 'ደንበኛ',
        'bill' => 'ሂሳብ',
        'amount' => 'መጠን',
        'status' => 'ሁኔታ',
        'paid_at' => 'የተከፈለበት ቀን',
        'channel' => 'ሰራዊት',
        'actions' => 'ተግባራት',
        'view' => 'ተመልከት',
    ],

    // Payment Statuses for index page
    'payment_status' => [
        'initiated' => 'ተጀምሯል',
        'success' => 'ተሳክቷል',
        'failed' => 'አልተሳካም',
        'reversed' => 'ተመላሽ ተደርጓል',
    ],

    // Payment Channels for index page
    'payment_channel' => [
        'telebirr' => 'ቴሌብር',
        'ussd' => 'ዩኤስኤስዲ',
        'sms' => 'ኤስኤምኤስ',
        'cash' => 'ጥሬ ገንዘብ',
    ],

    // Worker dashboard
    'received_from' => 'ክፍያ የተቀበለው',
    'recent_payments' => 'የቅርብ ጊዜ ክፍያዎች',
];
