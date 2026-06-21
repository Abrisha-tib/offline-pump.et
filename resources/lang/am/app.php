<?php

return [
    // Application
    'app_name' => 'PUMP',
    'tagline' => 'የውሃ ብድር ማስተዳደር ስርዓት',
    
    // Navigation
    'nav' => [
        'dashboard' => 'ዳሽቦርድ',
        'super_dashboard' => 'የሱፐር አስተዳዳሪ ዳሽቦርድ',
        'customers' => 'ደንበኞች',
        'bills' => 'ሂሳቦች',
        'inventory' => 'እቃዎች',
        'meter_readings' => 'የቆጣሪ ማንበብያ',
        'payments' => 'ክፍያዎች',
        'reports' => 'ሪፖርቶች',
        'audits' => 'የፍተሻ መዝገቦች',
        'misc_charges' => 'ተጨማሪ ክፍያዎች',
        'journal_entries' => 'የጆርናል መዝገቦች',
        'financial_statements' => 'የፋይናንስ መግለጫዎች',
        'settings' => 'ማስተካከያዎች',
        'billers' => 'ከፋዮች',
        'users' => 'ተጠቃሚዎች',
        'roles' => 'ሚናዎች እና ፍቃዶች',
        'account' => 'የእኔ አካውንት',
        'manage_mfa' => 'MFA ያስተዳድሩ',
        'logout' => 'መውጣት',
        'login' => 'ግባ',
        'register' => 'ይመዝገቡ',
        'back' => 'ተመለስ',
        'home' => 'መነሻ',
        'signed_in_as' => 'ገብተዋል እንደ',
        'client_services' => 'የደንበኛ አገልግሎት',
        'billing' => 'ሂሳብ',
        'properties' => 'ንብሮች',
        'finance' => 'ፋይናንስ',
    ],
    
    // Common Actions
    'actions' => [
        'create' => 'ፍጠር',
        'edit' => 'አስተካክል',
        'update' => 'አዘምን',
        'delete' => 'አጥፋ',
        'save' => 'አስቀምጥ',
        'cancel' => 'ሰርዝ',
        'confirm' => 'አረጋግጥ',
        'view' => 'ተመልከት',
        'search' => 'አሁን ፈልግ',
        'filter' => 'ማጣሪያ',
        'reset'  => 'አስጀምር',
        'export' => 'መላኪያ',
        'download' => 'አውርድ',
        'print' => 'አትም',
        'send' => 'ላክ',
        'close' => 'ዝጋ',
        'next' => 'ቀጣይ',
        'previous' => 'የቀድሞ',
        'submit' => 'አስረክብ',
        'select' => 'ምረጥ',
        'clear' => 'አጽዳ',
        'refresh' => 'አዘምን',
        'back' => 'ተመለስ',
        'powered_by' => 'ሲስተም በ',
    ],
    
    // Common Labels
    'labels' => [
        'name' => 'ስም',
        'email' => 'ኢሜይል',
        'phone' => 'ስልክ',
        'address' => 'አድራሻ',
        'status' => 'ሁኔታ',
        'date' => 'ቀን',
        'time' => 'ሰዓት',
        'amount' => 'መጠን',
        'total' => 'ጠቅላላ',
        'description' => 'መግለጫ',
        'notes' => 'ማስታወሻዎች',
        'reference' => 'ማጣቀሻ',
        'number' => 'ቁጥር',
        'type' => 'አይነት',
        'category' => 'ምድብ',
        'created_at' => 'የተፈጠረበት ቀን',
        'updated_at' => 'የተዘመነበት ቀን',
        'by' => 'በ',
        'actions' => 'ተግባራት',
    ],
    
    // Common Terms
    'common' => [
        'total' => 'ጠቅላላ',
        'amount' => 'መጠን',
        'status' => 'ሁኔታ',
        'bill' => 'ሂሳብ',
        'search_by_customer' => 'በደንበኛ ስም ይፈልጉ...',
    ],
    
    // Status Messages
    'status' => [
        'active' => 'ንቁ',
        'inactive' => 'እንቅልፍ',
        'pending' => 'በመጠባበቅ ላይ',
        'completed' => 'የተጠናቀቀ',
        'paid' => 'ተከፍሏል',
        'unpaid' => 'አልተከፈለም',
        'overdue' => 'ጊዜው ያለፈበት',
        'cancelled' => 'ተሰርዟል',
        'failed' => 'አልተሳካም',
        'success' => 'ስኬት',
        'processing' => 'በሂደት ላይ',
    ],
    
    // CRUD Messages
    'messages' => [
        'created' => ':resource በተሳካ ሁኔታ ተፈጥሯል።',
        'updated' => ':resource በተሳካ ሁኔታ ተዘምኗል።',
        'deleted' => ':resource በተሳካ ሁኔታ ተሰርዟል።',
        'saved' => 'ለውጦች በተሳካ ሁኔታ ተቀምጠዋል።',
        'error' => 'ስህተት ተፈጥሯል። እባክዎ ድጋሚ ይሞክሩ።',
        'not_found' => ':resource አልተገኘም።',
        'confirm_delete' => 'ይህን :resource መሰረዝ መፈለግዎን እርግጠኛ ነዎት?',
        'no_records' => 'መዝገቦች አልተገኙም።',
        'loading' => 'በመጫን ላይ...',
        'locale_switched' => 'ቋንቋ በተሳካ ሁኔታ ተቀይሯል።',
        'multiple_errors' => 'እባክዎ የሚከተሉትን ስህተቶች ያስተካክሉ፡',
    ],
    
    // Confirmation Dialogs
    'confirm' => [
        'title' => 'እባክዎ ያረጋግጡ',
        'yes' => 'አዎ',
        'no' => 'አይ',
        'are_you_sure' => 'እርግጠኛ ነዎት?',
        'cannot_undo' => 'ይህ ሂደት መመለስ አይችልም።',
    ],
    
    // Language
    'language' => [
        'title' => 'ቋንቋ',
        'current' => 'የአሁን ቋንቋ',
        'english' => 'እንግሊዝኛ (English)',
        'amharic' => 'አማርኛ',
    ],
    
    // Regional Settings
    'regional' => [
        'timezone' => 'የሰዓት ክልል',
        'date_format' => 'የቀን ቅርጽ',
        'currency' => 'ገንዘብ',
        'language' => 'ቋንቋ',
    ],

    // Account Page
    'account' => [
        'title' => 'የእኔ አካውንት',
        'profile_info' => 'የመገለጫ መረጃ',
        'change_password' => 'የይለፍ ቃል ቀይር (አማራጭ)',
        'current_password' => 'የአሁን የይለፍ ቃል',
        'current_password_hint' => 'አዲስ የይለፍ ቃል ካላወጁ ብቻ ያስፈልጋል።',
        'new_password' => 'አዲስ የይለፍ ቃል',
        'confirm_password' => 'የይለፍ ቃሉን አረጋግጥ',
        'password_strength' => 'የይለፍ ቃል ጥንካሬ',
        'password_strength_hint' => 'ጠንካራ የይለፍ ቃል፦ ቢያንስ 12 ቁምፊዎች (አቢይና ንኡስ ፊደላት፣ ቁጥሮች እና ምልክቶች ያሉት)። ደካማ የይለፍ ቃል አይፈቀድም።',
        'save_changes' => 'ለውጦችን አስቀምጥ',
        'not_started' => 'አልተጀመረም',
        'start_typing' => 'ጥንካሬውን ለማረጋገጥ መደበኛ ይጻፉ',
    ],
];
