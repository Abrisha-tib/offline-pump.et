<?php

return [
    'title' => 'ማስተካከያዎች',
    'subtitle' => 'የመተግበሪያውን ምርጫዎች ያስተዳድሩ',
    'saved' => 'ማስተካከያዎች በተሳካ ሁኔታ ተቀምጠዋል።',
    
    // Tabs
    'tabs' => [
        'regional'      => 'ክልላዊ',
        'billing'       => 'የሂሳብ',
        'pricing'       => 'የዋጋ አሰጣጥ',
        'penalties'     => 'ቅጣቶች',
        'field_ops'     => 'የሜዳ ስራዎች',
        'organization'  => 'ድርጅት',
        'notifications' => 'ማሳወቂያዎች',
        'security'      => 'ደህንነት',
    ],
    
    // Regional Settings
    'regional' => [
        'title' => 'ክልላዊ ቅንብሮች',
        'description' => 'ቋንቋ፣ የሰዓት ክልል፣ እና የቅርጽ ምርጫዎች ያስተካክሉ',
        
        'language' => [
            'label' => 'ቋንቋ',
            'description' => 'የመተግበሪያው በይነገጽ የቋንቋ ማሳያ',
            'options' => [
                'en' => 'እንግሊዝኛ (English)',
                'am' => 'አማርኛ',
            ],
        ],
        
        'timezone' => [
            'label' => 'የሰዓት ክልል',
            'description' => 'የቀን እና ሰዓት ማሳያ የሰዓት ክልል',
        ],
        
        'date_format' => [
            'label' => 'የቀን ቅርጽ',
            'description' => 'በስርዓቱ ውስጥ ቀኖች እንዴት እንደሚታዩ',
            'options' => [
                'd/m/Y' => '31/12/2024',
                'm/d/Y' => '12/31/2024',
                'Y-m-d' => '2024-12-31',
                'd-m-Y' => '31-12-2024',
            ],
        ],
        
        'currency_display' => [
            'label' => 'የገንዘብ ማሳያ',
            'description' => 'ዋጋዎች እና መጠኖች እንዴት እንደሚታዩ',
            'options' => [
                'code' => 'ETB (ኮድ)',
                'name' => 'ብር',
            ],
        ],
    ],
    
    // Billing Settings
    'billing' => [
        'title' => 'የሂሳብ ቅንብሮች',
        'description' => 'የደረሰኝ ማመንጫ እና የመክፈያ ቀናት ያስተካክሉ',
        
        'due_date_offset' => [
            'label' => 'የመክፈያ ቀን ርቀት',
            'description' => 'ከወር መጨረሻ በኋላ ለክፍያ የሚሰጡ ቀናት',
            'suffix' => 'ቀናት',
        ],

        'bill_hold_hours' => [
            'label'       => 'የሂሳብ ግምገማ የጥበቃ ጊዜ',
            'description' => 'ወዲያውኑ ሂሳብ ለማመንጨት 0 ያስቀምጡ።',
            'suffix'      => 'ሰዓቶች',
            'hint'        => 'የሚመከር: 48 ሰዓቶች። ከፍተኛ: 168 ሰዓቶች (7 ቀናት)።',
        ],
        
        'bill_prefix' => [
            'label' => 'የደረሰኝ ቁጥር ቅድመ ቅጥያ',
            'description' => 'የሚመነዘሩ የደረሰኝ ቁጥሮች ቅድመ ቅጥያ',
        ],
        
        'auto_generate' => [
            'label' => 'ደረሰኞች በራስ-ሰር ልሳን',
            'description' => 'በእያንዳንዱ ወር መጀመሪያ ላይ ደረሰኞች በራስ-ሰር ይፍጠሩ',
        ],
    ],
    
    // Penalty Settings
    'penalties' => [
        'title' => 'የዘገየ ክፍያ ቅጣቶች',
        'description' => 'ለጊዜው ያለፈባቸው ደረሰኞች ቅጣቶችን ያስተካክሉ',
        
        'grace_period' => [
            'label' => 'የጸጋ ጊዜ',
            'description' => 'ከመክፈያ ቀን በኋላ ከቅጣት በፊት ያሉ ቀናት',
            'suffix' => 'ቀናት',
        ],
        
        'calculation' => [
            'label' => 'የቅጣት አሰላለፍ',
            'description' => 'የዘገየ ክፍያ ቅጣቶች እንዴት እንደሚጠቁሙ',
            'options' => [
                'flat' => 'ቋሚ ዋጋ',
                'daily' => 'የቀን ዋጋ',
                'percentage' => 'የደረሰኝ መቶኛ',
            ],
        ],
        
        'flat_amount' => [
            'label' => 'የቅጣት መጠን',
            'description' => 'ለዘገየ ክፍያ የሚታረቅ ቋሚ መጠን',
        ],
        
        'daily_amount' => [
            'label' => 'የቀን ቅጣት',
            'description' => 'በየቀኑ የሚታሰብ የቅጣት መጠን',
        ],
        
        'amount' => [
            'label' => 'የቅጣት መጠን',
            'description' => 'በእያንዳንዱ የዘገየ ጊዜ የሚታረቅ መጠን',
            'hints' => [
                'daily' => 'ለእያንዳንዱ የዘገየ ቀን የሚታሰብ የቅጣት መጠን',
                'flat' => 'ለእያንዳንዱ የዘገየ ሂሳብ የሚጣል ቋሚ ቅጣት',
            ],
        ],
        
        'percentage' => [
            'label' => 'የቅጣት መቶኛ',
            'description' => 'እንደ ቅጣት የሚጠቀለል የደረሰኝ መቶኛ',
            'suffix' => '%',
        ],
        
        'max_penalty' => [
            'label' => 'ከፍተኛ ቅጣት',
            'description' => 'ከፍተኛ የቅጣት መጠን (የገደብ ለማያስፈልግ 0)',
        ],
    ],
    
    // Pricing Settings
    'pricing' => [
        'title' => 'የውሃ ዋጋ',
        'description' => 'ለውሃ ፍጆታ የደረጃ ዋጋ ያስተካክሉ',

        'customer_types' => [
            'personnel' => 'ግለሰብ',
            'company' => 'ድርጅት',
            'government' => 'መንግስት',
            'industry' => 'ኢንዱስትሪ',
        ],

        'sections' => [
            'tiers' => 'የፍጆታ ደረጃዎች',
            'preview' => 'ቅድመ እይታ',
            'meter_rent' => 'የቆጣሪ ኪራይ',
        ],

        'tier_columns' => [
            'volume' => 'የመጠን ክልል (ሜ³)',
            'rate' => 'በሜ³ ተመን',
        ],

        'move_up' => 'ደረጃ ወደ ላይ',
        'move_down' => 'ደረጃ ወደ ታች',
        'remove_tier' => 'ደረጃ አስወግድ',

        'slabs' => [
            'label' => 'የዋጋ ደረጃዎች',
            'description' => 'ለእያንዳንዱ የዋጋ ደረጃ የፍጆታ ገደብ እና ተመኖችን ያስተካክሉ። ለመጨረሻው ደረጃ ገደብ ያለሙት ለማያሳዩ እንዲሆን ይተውት።',
            'add' => 'ደረጃ ያክሉ',
            'hint' => 'መጨረሻው ደረጃ ገደብ ያለሙት መሆን አለበት ለማያሳዩ።',
            'min_required' => 'ቢያንስ አንድ የዋጋ ደረጃ ያስፈልጋል።',
        ],

        'calculator' => [
            'title' => 'የዋጋ ሂሳብ ማስሊያ',
            'consumption_label' => 'ፍጆታ (ሜ³)',
            'estimated_cost' => 'የሚገመት ዋጋ',
            'breakdown_title' => 'የሂሳብ ዝርዝር:',
        ],

        'tier_table' => [
            'tier' => 'ደረጃ',
            'range' => 'ክልል (ሜ³)',
            'rate' => 'ተመን',
            'max_cost' => 'ከፍተኛ ዋጋ በደረጃ',
            'tier_label' => 'ደረጃ',
        ],

        'slabs_personnel' => [
            'label' => 'የግለሰብ ዋጋ ተመን',
            'description' => 'ለሰራተኛ ደንበኞች የፍጆታ ገደብ እና ተመኖችን ያስተካክሉ። ለመጨረሻው ደረጃ ገደብ ያለሙት ለማያሳዩ እንዲሆን ይተውት።',
            'add' => 'የግለሰብ ታሪፍ ያክሉ',
        ],

        'slabs_company' => [
            'label' => 'የድርጅት ዋጋ ተመን',
            'description' => 'ለኩባንያ ደንበኞች የፍጆታ ገደብ እና ተመኖችን ያስተካክሉ። ለመጨረሻው ደረጃ ገደብ ያለሙት ለማያሳዩ እንዲሆን ይተውት።',
            'add' => 'የድርጅት ታሪፍ ያክሉ',
        ],

        'slabs_government' => [
            'label' => 'የመንግስት ድርጅት ዋጋ ተመን',
            'description' => 'ለመንግስት ድርጅት ደንበኞች የፍጆታ ገደብ እና ተመኖችን ያስተካክሉ።',
            'add' => 'የመንግስት ድርጅት ታሪፍ ያክሉ',
        ],

        'slabs_industry' => [
            'label' => 'የኢንዱስትሪ ዋጋ ተመን',
            'description' => 'ለኢንዱስትሪ ደንበኞች የፍጆታ ገደብ እና ተመኖችን ያስተካክሉ።',
            'add' => 'የኢንዱስትሪ ታሪፍ ያክሉ',
        ],

        'meter_rent' => [
            'suffix' => 'ወር',
            'inch' => 'ኢንች',
        ],

        'meter_rent_per_inch_personnel' => [
            'label' => 'የቆጣሪ ኪራይ ተመን (የግለሰብ)',
            'description' => 'በየወሩ በቆጣሪ መጠን ኢንች ለግለሰብ ደንበኞች የሚከፈል የቆጣሪ ኪራይ ክፍያ',
        ],

        'meter_rent_per_inch_company' => [
            'label' => 'የቆጣሪ ኪራይ ተመን (የድርጅት)',
            'description' => 'በየወሩ በቆጣሪ መጠን ኢንች ለድርጅት ደንበኞች የሚከፈል የቆጣሪ ኪራይ ክፍያ',
        ],

        'meter_rent_per_inch_government' => [
            'label' => 'የቆጣሪ ኪራይ ተመን (የመንግስት)',
            'description' => 'በየወሩ በቆጣሪ መጠን ኢንች ለመንግስት ደንበኞች የሚከፈል የቆጣሪ ኪራይ ክፍያ',
        ],

        'meter_rent_per_inch_industry' => [
            'label' => 'የቆጣሪ ኪራይ ተመን (የኢንዱስትሪ)',
            'description' => 'በየወሩ በቆጣሪ መጠን ኢንች ለኢንዱስትሪ ደንበኞች የሚከፈል የቆጣሪ ኪራይ ክፍያ',
        ],
    ],
    
    // Notification Settings
    'notifications' => [
        'title' => 'የማሳወቂያ ቅንብሮች',
        'description' => 'የኢሜይል እና የኤስኤምኤስ ማሳወቂያዎች ያስተካክሉ',
        
        'bill_reminder' => [
            'label' => 'የደረሰኝ አስታዋሽ',
            'description' => 'ከመክፈያ ቀን በፊት አስታዋሽ ይላኩ',
        ],
        
        'overdue_notice' => [
            'label' => 'የጊዜ አልፋ ማሳወቂያ',
            'description' => 'ደረሰኙ ጊዜው ሲያልፍ ማሳወቂያ ይላኩ',
        ],
        
        'payment_confirmation' => [
            'label' => 'የክፍያ ማረጋገጫ',
            'description' => 'ክፍያው ከተቀበሉ በኋላ ደረሰኝ ይላኩ',
        ],
        
        'reminder_days' => [
            'label' => 'የአስታዋሽ ቀናት',
            'description' => 'ከመክፈያ ቀን በፊት አስታዋሽ የሚላኩበት ቀን ብዛት',
        ],
    ],
    
    // Buttons
    'buttons' => [
        'save' => 'ለውጦችን አስቀምጥ',
        'cancel' => 'ሰርዝ',
        'reset' => 'ወደ ነባሪዎች መልስ',
    ],

    // Field Operations
    'field_ops' => [
        'manual_entry' => [
            'label'       => 'የእጅ ደንበኛ ፍለጋ ፍቀድ',
            'description' => 'ሲቆለፍ፣ ሰራተኞች የቆጣሪ QR ኮድ መቃኘት አለባቸው። ሰራተኞች ከቤት ሆነው ሪፖርት እንዳያደርጉ ለመከላከል ይዘጉ።',
            'enabled'     => 'ተፈቅዷል',
            'disabled'    => 'QR ቃኝ ብቻ',
        ],
        'meter_photo' => [
            'label'       => 'የቆጣሪ ፎቶ አስፈልጋለሁ',
            'description' => 'ሰራተኞች ንባብ ሲያስገቡ የቆጣሪ ማሳያ ፎቶ ማንሳት አለባቸው። ስርዓቱ OCR ተጠቅሞ ፎቶውን ከገቡት ዋጋ ጋር ያረጋግጣል።',
            'enabled'     => 'ያስፈልጋል',
            'disabled'    => 'አያስፈልግም',
        ],
        'store_photos' => [
            'label'       => 'የቆጣሪ ፎቶዎችን አስቀምጥ',
            'description' => 'ፎቶዎችን ለቋሚ ኦዲት መዝገብ ያስቀምጡ። ሲቆለፍ፣ ፎቶዎች ለOCR ማረጋገጫ ብቻ ያገለግላሉ ከዚያ ይሰረዛሉ — ለከፍተኛ ቁጥር ያላቸው ቢለሮች ይመከራል።',
            'enabled'     => 'ይቀመጣሉ',
            'disabled'    => 'ከማረጋገጫ በኋላ ይሰረዛሉ',
        ],
    ],

    // Organization
    'organization' => [
        'lang_common' => 'ጠቅላላ',
        'lang_en' => 'እንግሊዘኛ',
        'lang_am' => 'አማርኛ',
        'name_en' => [
            'label' => 'የድርጅት ስም (እንግሊዝኛ)',
            'description' => 'በኦፊሲያል ሰነዶች ላይ እንደሚታየው ሙሉ ሕጋዊ ስም።',
            'placeholder' => 'ለምሳሌ፣ Addis Ababa Water and Sewerage Authority',
        ],
        'name_am' => [
            'label' => 'የድርጅት ስም (አማርኛ)',
            'description' => 'ለደረሰኞች እና ለሁለት ቋንቋ ዶክመንቶች በአማርኛ የሰላሙ ስም።',
            'placeholder' => 'ለምሳሌ፣ የአዲስ አበባ ውኃ እና ሙሉ ሰርቪስ ባለሥልጣን',
        ],
        'phone' => [
            'label' => 'ስልክ ቁጥር',
        ],
        'email' => [
            'label' => 'ኢሜይል አድራሻ',
        ],
        'address_en' => [
            'label' => 'አድራሻ (እንግሊዝኛ)',
        ],
        'address_am' => [
            'label' => 'አድራሻ (አማርኛ)',
        ],
        'tin' => [
            'label' => 'የታክስ መለያ ቁጥር (ቲን)',
        ],
        'logo' => [
            'label' => 'የድርጅት አርማ',
            'description' => 'PNG፣ JPG፣ ወይም SVG። የሚመከር መጠን፡ 200x200 ፒክሰል።',
        ],
        'stamp' => [
            'label' => 'የቢሮ ማህተም',
            'description' => 'PNG ከግልጽ ዳራ ጋር የሚመከር።',
        ],
        'choose' => 'ምረጥ',
        'replace' => 'ተካ',
        'remove' => 'አስወግድ',
        'no_image' => 'ምንም ምስል አልተጫነም',
    ],
];
