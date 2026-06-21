<?php

return [
    'title' => 'ሂሳቦች',
    'singular' => 'ሂሳብ',
    'my_bills' => 'የእኔ ሂሳቦች',
    
    // Fields
    'fields' => [
        'bill_number' => 'የሂሳብ ቁጥር',
        'customer' => 'ደንበኛ',
        'customer_name' => 'የደንበኛ ስም',
        'customer_id' => 'የደንበኛ መለያ',
        'amount' => 'የሂሳብ መጠን',
        'due_date' => 'የመክፈያ ቀን',
        'issue_date' => 'የተሰጠበት ቀን',
        'billing_period_start' => 'የሂሳብ ጊዜ መጀመሪያ',
        'billing_period_end' => 'የሂሳብ ጊዜ መጨረሻ',
        'consumption' => 'የውሃ ፍጆታ',
        'meter_reading' => 'የሜትር ማንበብ',
        'previous_reading' => 'ያለፈው ማንበብ',
        'current_reading' => 'የአሁን ማንበብ',
        'usage' => 'የተጠቀሙበት መጠን',
        'rate' => 'ዋጋ',
        'description' => 'መግለጫ',
        'status' => 'የደረሰኝ ሁኔታ',
        'created_by' => 'የፈጠረው',
        'created_at' => 'የተፈጠረበት ቀን',
        'voided_at' => 'የተሰረዘበት ቀን',
        'voided_by' => 'የሰረዘው',
    ],
    
    // Statuses
    'status' => [
        'pending' => 'በመጠባበቅ ላይ',
        'sent' => 'ተልኳል',
        'paid' => 'ተከፍሏል',
        'partially_paid' => 'በከፊል ተከፍሏል',
        'overdue' => 'ጊዜው ያለፈበት',
        'cancelled' => 'ተሰርዟል',
        'voided' => 'የተሰረዘ',
    ],
    
    // Actions
    'actions' => [
        'create' => 'ደረሰኝ ፍጠር',
        'edit' => 'ሂሳብ አስተካክል',
        'view' => 'ሂሳብ ተመልከት',
        'send' => 'ሂሳብ ላክ',
        'print' => 'ደረሰኝ አትም',
        'download_pdf' => 'PDF አውርድ',
        'mark_paid' => 'እንደተከፈለ ምልክት አድርግ',
        'pay' => 'ክፍያ መዝግብ',
        'view_payment' => 'ክፍያ ተመልከት',
        'cancel' => 'ደረሰኝ ሰርዝ (Void)',
        'void' => 'ደረሰኝ ሰርዝ',
    ],
    
    // Messages
    'messages' => [
        'created' => 'ደረሰኝ በተሳካ ሁኔታ ተፈጥሯል።',
        'updated' => 'ደረሰኝ በተሳካ ሁኔታ ተዘምኗል።',
        'deleted' => 'ደረሰኝ በተሳካ ሁኔታ ተሰርዟል።',
        'sent' => 'ደረሰኝ ለደንበኛው በተሳካ ሁኔታ ተልኳል።',
        'cancelled' => 'ደረሰኝ በተሳካ ሁኔታ ተሰርዟል።',
        'voided' => 'ደረሰኝ በተሳካ ሁኔታ ተሰርዟል።',
        'cannot_void_paid' => 'የተከፈለ ደረሰኝ ማስወገድ አይቻልም።',
        'already_voided' => 'ይህ ደረሰኝ ቀድሞውኑ ተሰርዟል።',
        'not_found' => 'ደረሰኝ አልተገኘም።',
        'already_paid' => 'ይህ ደረሰኝ ቀድሞውኑ ተከፍሏል።',
        'cannot_edit_paid' => 'የተከፈለ ደረሰኝ ማርትዕ አይቻልም።',
        'cannot_edit_voided' => 'የተሰረዘ ደረሰኝ ማርትዕ አይቻልም።',
        'cannot_pay_voided' => 'የተሰረዘ ደረሰኝ መክፈል አይቻልም።',
        'payment_recorded' => 'ክፍያ በተሳካ ሁኔታ ተመዝግቧል።',
    ],
    
    // Stats
    'stats' => [
        'total_bills' => 'ጠቅላላ ደረሰኞች',
        'total_amount' => 'ጠቅላላ መጠን',
        'paid_bills' => 'የተከፈሉ ደረሰኞች',
        'unpaid_bills' => 'የማይከፈሉ ደረሰኞች',
        'overdue_bills' => 'የጊዜያቸው ያለፈባቸው ደረሰኞች',
        'voided_bills' => 'የተሰረዙ ደረሰኞች',
        'collection_rate' => 'የሰብሳቢነት መጠን',
    ],
    
    // Form Labels
    'form' => [
        'create_title' => 'ሂሳብ ስጥ',
        'edit_title' => 'ሂሳብ አስተካክል',
        'select_customer' => 'ደንበኛ',
        'search_customer_placeholder' => 'የደንበኛ ስም፣ ማጣቀሻ፣ ሜትር ፈልግ...',
        'type_to_search' => 'ለመፈለግ ይጻፉ...',
        'no_customers_found' => 'ደንበኞች አልተገኙም',
        'billing_month' => 'የሂሳብ ወር',
        'due_date' => 'የመክፈያ ቀን',
        'amount' => 'መጠን',
        'currency' => 'ብር',
        'notes' => 'ማስታወሻ',
        'enter_amount' => 'የደረሰኝ መጠን አስገባ',
        'enter_description' => 'መግለጫ አስገባ (አማራጭ)',
        'calculate_from_reading' => 'ከቆጣሪ ማንበብ ተረክብ',
        'save' => 'አስቀምጥ',
        'cancel' => 'ሰርዝ',
    ],

    // Modal
    'modal' => [
        'delete_warning' => 'ይህን ድርጊት መመለስ አይቻልም!',
        'cancel' => 'ሰርዝ',
        'void_title' => 'ደረሰኝ ሰርዝ',
        'void_confirm' => 'ይህን ደረሰኝ ለማስወገድ እርግጠኛ ነዎት?',
        'void_reason_label' => 'የመሰረዝ ምክንያት (አስፈላጊ)',
        'void_reason_placeholder' => 'ደረሰኙ የሚሰረዘበትን ምክንያት ያስገቡ...',
        'void_warning' => 'መሰረዝ የተዛመደውን የቆጣሪ ማንበብ ያለዋውያል እና ደረሰኙን በቋሚነት ያጥፋዋል። ይህ ተግባር ሊቀለበስ አይችልም።',
        'pay_title' => 'ክፍያ መዝግብ',
        'pay_amount' => 'የተከፈለ መጠን',
        'pay_channel' => 'የክፍያ አሰራር',
        'pay_receipt' => 'የደረሰኝ ቁጥር (አማራጭ)',
        'pay_receipt_placeholder' => 'ለምሳሌ፡ RCP-00123',
        'pay_date' => 'የክፍያ ቀን',
    ],

    // Channels
    'channels' => [
        'cash' => 'ጥሬ ገንዘብ',
        'telebirr' => 'ቴሌብር',
        'ussd' => 'USSD',
        'sms' => 'SMS',
    ],

    // Search
    'search' => [
        'customer' => 'ደንበኛ ፈልግ',
        'placeholder' => 'የደንበኛ ስም',
        'no_results' => 'ሂሳቦች አልተገኙም።',
    ],

    // Filters
    'filters' => [
        'status' => 'ሁኔታ',
        'all' => 'ሁሉም',
        'month' => 'የሂሳብ ወር',
        'clear' => 'አጥራ',
        'filter' => 'አጣራ',
        'reset' => 'እንደነበረ',
        'customer_label' => 'ደንበኛ (ስም ወይም መለያ)',
        'customer_placeholder' => 'ለምሳሌ፡ አብርሃም ወይም 123',
        'voided' => 'የተሰረዘ',
    ],

    // Table
    'table' => [
        'number' => 'ተ.ቁ',
        'customer' => 'ደንበኛ',
        'month' => 'ወር',
        'total' => 'ጠቅላላ',
        'status' => 'ሁኔታ',
        'due' => 'የመክፈያ ቀን',
        'biller' => 'ቢለር',
        'billing_month' => 'የሂሳብ ወር',
        'amount' => 'መጠን',
        'penalty' => 'ክፍያ',
        'created' => 'የተፈጠረበት',
        'no_bills' => 'ምንም ሂሳቦች አልተመድቀውም።',
    ],

    // Bill Details
    'details' => [
        'title' => 'የሂሳብ ዝርዝሮች',
        'customer' => 'ደንበኛ',
        'billing_month' => 'የሂሳብ ወር',
        'due_date' => 'የመክፈያ ቀን',
        'status' => 'ሁኔታ',
        'amount' => 'መጠን',
        'penalty' => 'የዘገየ ክፍያ ቅጣት',
        'total' => 'ጠቅላላ',
        'notes' => 'ማስታወሻ',
        'payments' => 'ክፍያዎች',
        'void_info' => 'የመሰረዝ መረጃ',
        'void_reason' => 'የመሰረዝ ምክንያት',
        'receipt' => 'የደረሰኝ ቁጥር',
        'paid_at' => 'የተከፈለበት ቀን',
        'no_payments' => 'ክፍያዎች የሉም',
        'edit' => 'አስተካክል',
        'generated_from_reading' => 'ከቆጣሪ ንባብ #:id የተፈጠረ፡ :consumption ሜ³ (ፍጆታ: :consumption_amount + የቆጣሪ ኪራይ: :meter_rent)',
        'consumption_charge' => 'የፍጆታ ክፍያ',
        'meter_rent' => 'የቆጣሪ ኪራይ',
        'generated_from' => 'የተፈጠረው ከ',
        'meter_reading_info' => 'የቆጣሪ ንባብ መረጃ',
        'reading_id' => 'ንባብ',
    ],

    // Ethiopian calendar month names
    'months' => [
        '1' => 'መስከረም',
        '2' => 'ጥቅምት',
        '3' => 'ኅዳር',
        '4' => 'ታህሳስ',
        '5' => 'ጥር',
        '6' => 'የካቲት',
        '7' => 'መጋቢት',
        '8' => 'ሚያዝያ',
        '9' => 'ግንቦት',
        '10' => 'ሰኔ',
        '11' => 'ሐምሌ',
        '12' => 'ነሐሴ',
    ],

    // Ethiopian calendar short month names
    'months_short' => [
        '1' => 'መስ',
        '2' => 'ጥቅ',
        '3' => 'ኅዳ',
        '4' => 'ታህ',
        '5' => 'ጥር',
        '6' => 'የካ',
        '7' => 'መጋ',
        '8' => 'ሚያ',
        '9' => 'ግን',
        '10' => 'ሰኔ',
        '11' => 'ሐም',
        '12' => 'ነሐ',
    ],
];
