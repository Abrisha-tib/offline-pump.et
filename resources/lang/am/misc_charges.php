<?php

return [
    'title' => 'ልዩ ክፍያዎች',
    'nav'   => 'ልዩ ክፍያዎች',

    'table' => [
        'number'      => 'ተ.ቁ',
        'code'        => 'የክፍያ ኮድ',
        'customer'    => 'ደንበኛ',
        'type'        => 'አይነት',
        'description' => 'መግለጫ',
        'amount'      => 'መጠን',
        'status'      => 'ሁኔታ',
        'date'        => 'ቀን',
        'actions'     => 'ድርጊቶች',
    ],

    'status' => [
        'pending'   => 'በመጠባበቅ ላይ',
        'paid'      => 'ተከፍሏል',
        'cancelled' => 'ተሰርዟል',
        'voided'    => 'ተሰርዟል',
    ],

    'filters' => [
        'filter'       => 'ፈልግ',
        'all_statuses' => 'ሁሉም ሁኔታዎች',
        'all_types'    => 'ሁሉም አይነቶች',
        'status'       => 'ሁኔታ',
        'type'         => 'አይነት',
        'from'         => 'ከ',
        'to'           => 'እስከ',
    ],

    'form' => [
        'customer'                => 'ደንበኛ',
        'type'                    => 'የክፍያ አይነት',
        'select_type'             => 'አይነት ይምረጡ…',
        'amount'                  => 'መጠን',
        'description'             => 'መግለጫ',
        'description_placeholder' => 'ለምሳሌ: ህገ-ወጥ ግንኙነት ቅጣት – ቀበሌ 05',
        'description_help'        => 'አማራጭ። በደረሰኙ ላይ የሚታይ ዝርዝር ያስገቡ።',
    ],

    'modal' => [
        'title' => 'ልዩ ክፍያ ጨምር',
    ],

    'show' => [
        'title'              => 'ክፍያ :code',
        'issued_by'          => 'የተሰጠ በ',
        'issued_at'          => 'የተሰጠ ቀን',
        'paid_at'            => 'የተከፈለ ቀን',
        'payment'            => 'ክፍያ',
        'telebirr_initiated' => 'የቴሌብር ክፍያ ተጀምሯል። ደንበኛው ክፍያ እስኪጨርስ ይጠብቁ።',
    ],

    'actions' => [
        'add'              => 'ክፍያ ጨምር',
        'create'           => 'ክፍያ ፍጠር',
        'edit'             => 'ክፍያ አስተካክል',
        'pay_via_telebirr' => 'በቴሌብር ክፈል',
        'void'             => 'ክፍያ ሰርዝ',
        'void_confirm'     => 'ይህን ክፍያ መሰረዝ ይፈልጋሉ? ይህ ሊቀለበስ አይችልም።',
        'cancel'           => 'ክፍያ ሰርዝ',
        'cancel_confirm'   => 'ይህን ክፍያ መሰረዝ ይፈልጋሉ? ይህ ሊቀለበስ አይችልም።',
        'view_customer'    => 'ደንበኛ ይመልከቱ',
    ],

    'messages' => [
        'created'           => 'ክፍያ :code በተሳካ ሁኔታ ተፈጥሯል።',
        'updated'           => 'ክፍያ በተሳካ ሁኔታ ተዘምኗል።',
        'voided'            => 'ክፍያ ተሰርዟል።',
        'cancelled'         => 'ክፍያ ተሰርዟል።',
        'payment_initiated' => 'የቴሌብር ክፍያ ተጀምሯል። ደንበኛው ክፍያ እስኪጨርስ ይጠብቁ።',
    ],

    'errors' => [
        'not_pending'           => 'በመጠባበቅ ላይ ያሉ ክፍያዎች ብቻ ሊሰሩ ይችላሉ።',
        'only_pending_editable' => 'በመጠባበቅ ላይ ያሉ ክፍያዎች ብቻ ሊስተካከሉ ይችላሉ።',
        'payment_failed'        => 'የቴሌብር ክፍያ ማስጀመር አልተቻለም: :error',
        'cannot_void_paid'      => 'የተከፈል ክፍያ መሰረዝ አይችልም።',
        'already_voided'        => 'ይህ ክፍያ ቀድሞ ተሰርዟል።',
    ],

    'stats' => [
        'voided_charges' => 'የተሰርዙ ክፍያዎች',
    ],

    'fields' => [
        'voided_by' => 'የተሰረዘበት',
        'voided_at' => 'የተሰረዘበት ቀን',
    ],

    'search' => [
        'customer'   => 'በደንበኛ ስም ፈልግ',
        'placeholder' => 'ደንበኛ ፈልግ...',
        'no_results' => 'የተሰርዙ ክፍያዎች አልተገኙም።',
    ],

    'empty' => 'ምንም ልዩ ክፍያዎች አልተገኙም።',
];
