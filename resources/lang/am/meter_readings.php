<?php

return [
    'title' => 'የቆጣሪ ማንበብያ',
    
    // Filters
    'filters' => [
        'status' => 'ሁኔታ',
        'reading_date' => 'የተነበበት ቀን',
        'month' => 'ወር',
        'year' => 'ዓመት',
        'customer' => 'ደንበኛ',
        'all' => 'ሁሉም',
        'filter' => 'አሁን ፈልግ',
        'reset' => 'መልስ',
    ],
    
    // Status
    'status' => [
        'pending' => 'በመጠባበቅ ላይ',
        'flagged' => 'ተለይቷል',
        'approved' => 'ተፈቅዷል',
        'billed' => 'የሚከፈል',
    ],
    
    // Table
    'table' => [
        'number' => 'ተ.ቁ',
        'customer' => 'ደንበኛ',
        'meter_no' => 'የቆጣሪ ቁጥር',
        'previous_reading' => 'ቀዳሚ',
        'current_reading' => 'አሁናዊ',
        'consumption' => 'ፍጆታ',
        'reading_date' => 'የማንበብ ቀን',
        'status' => 'ሁኔታ',
        'reader' => 'ቆጣሪውን ያነበበው ባለሙያ',
        'notes' => 'ማስታወሻዎች',
        'actions' => 'ተግባራት',
        'no_results' => 'የቆጣሪ ማንበብያዎች አልተገኙም።',
        'generated_from_readings' => 'ከቆጣሪ ማንበብያዎች የተፈጠረ',
    ],
    
    // Actions
    'actions' => [
        'add_manual' => 'ንባብ መዝግብ',
        'upload_csv' => 'ያስገቡ',
        'export' => 'አውርድ',
        'export_csv' => 'CSV አውርድ',
        'export_excel' => 'Excel አውርድ',
        'view' => 'ተመልከት',
        'view_bill' => 'ሂሳብ ተመልከት',
        'edit' => 'አስተካክል',
        'approve' => 'ፍቀድ',
        'generate_bill' => 'ሂሳብ ይፍጠሩ',
        'unlink' => 'ከሂሳብ ያለያዩ',
        'delete' => 'አጥፋ',
    ],
    
    // Form
    'form' => [
        'create_title' => 'የቆጣሪ ንባብ ይጨምሩ',
        'edit_title' => 'የቆጣሪ ንበብ ያስተካክሉ',
        'customer' => 'ደንበኛ',
        'previous_reading' => 'ቀዳሚ ንባብ',
        'previous_reading_help' => 'ከዚህ ጊዜ በፊት የነበረውን የቆጣሪ ንባብ ያስገቡ (ይህ ለዚህ ደንበኛ የመጀመሪያ ንባብ ነው)',
        'first_reading_notice' => 'የመጀመሪያ ንባብ፡ እባክዎ ፍጆታን በትክክል ለማስላት ቀዳሚውን የቆጣሪ ንባብ ያስገቡ።',
        'last_reading_info'    => 'የመጨረሻ ንባብ: :reading m³ በ:date',
        'current_reading' => 'አሁናዊ ንባብ',
        'reading_date' => 'የማንበብ ቀን',
        'notes' => 'ማስታወሻዎች',
        'notes_label' => 'አስተያየቶች / ምክንያቶች',
        'notes_other' => 'ሌሎች (ይግለጹ)',
        'notes_other_placeholder' => 'ችግሩን ይግለጹ ወይም ማስታወሻ ይጨምሩ...',
        'submit' => 'ማንበብ ያስቀምጡ',
        'advanced_options' => 'ተጨማሪ አማራጮች',
        'meter_changed' => 'ቆጣሪ ተቀይሯል/ሪሴት ተደርጓል',
        'meter_changed_help' => 'ቆጣሪው ከተቀየረ፣ ሪሴት ከተደረገ ወይም እንደገና ከተገናኘ ይህን ይምረጡ',
        'meter_change_reason' => 'ቆጣሪ የተቀየረበት ምክንያት',
        'meter_change_reason_placeholder' => 'ለምሳሌ፡ ቆጣሪ ተቀይሯል፣ ቆጣሪ ተሪሴት ተደርጓል፣ ቆጣሪ ብልሽት',
        'meter_change_notice' => 'ቆጣሪ ለውጥ፡ እባክዎ ቀዳሚውን ንባብ እና ለውጡን ምክንያት ያስገቡ።',
        'meter_image'             => 'የቆጣሪ ፎቶ',
        'meter_image_help'        => 'የቆጣሪ ማሳያውን በአረንጓዴ ሳጥን ውስጥ አስተካክሉ፣ ከዚያ ቃኝ ይጫኑ።',
        'open_camera'             => 'ካሜራ ክፈት',
        'capture'                 => 'ቃኝ',
        'retake'                  => 'እንደገና ቃኝ',
        'camera_guide_hint'       => 'የቆጣሪ ቁጥሮቹን በሳጥኑ ውስጥ አስተካክሉ',
        'camera_guide_label'      => 'የቆጣሪ ማሳያ እዚህ ያስተካክሉ',
        'ocr_checking'            => 'ንባብ ከፎቶ ጋር እያረጋገጠ ነው…',
        'ocr_pass'                => 'ንባብ ተረጋግጧል ✓',
        'ocr_fail'                => 'ንባብ ከፎቶ ጋር አይዛመድም',
        'ocr_unverifiable'        => 'ፎቶ ሊነበብ አልቻለም — ተቆጣጣሪ ይገመግማል',
        'ocr_error'               => 'የማረጋገጫ ስህተት — ተቆጣጣሪ ይገምግማል',
    ],

    // Predefined note reasons for worker create form (grouped by category)
    'note_reasons' => [
        'accessibility' => [
            'label' => 'የቆጣሪ ማድረሻ እና ይዞታ ሁኔታ',
            'items' => [
                'meter_locked'       => 'ቆጣሪው ተዘግቷል / የታሸገ',
                'meter_buried'       => 'ቆጣሪው በቆሻሻ/በአሸዋ ተቀብሯል',
                'inaccessible'       => 'መድረስ አልተቻለም (ውሻ አለ / ግቢው ዝግ ነው)',
                'meter_glass_broken' => 'የቆጣሪው መስታወት ደፍርሷል/ተሰብሯል',
            ],
        ],
        'technical' => [
            'label' => 'የቅርባት እና የሃይሎ ሥርዓት ጥሶች',
            'items' => [
                'meter_not_working' => 'ቆጣሪው አይሰራም/ቆሟል',
                'meter_backwards'   => 'ቆጣሪው ወደ ኋላ ይሽከረከራል',
                'meter_stolen'      => 'ቆጣሪው ተሰርቋል',
                'digits_illegible'  => 'የቆጣሪ ቁጥር አይነበብም',
            ],
        ],
        'usage' => [
            'label' => 'የፍጆታ እና የፍሳሽ ማስጠንቀቂያዎች',
            'items' => [
                'leakage_after_meter'  => 'ከቆጣሪ በኋላ ፍሳሽ አለ',
                'high_consumption'     => 'ከፍተኛ ፍጆታ ተመዝግቧል',
                'illegal_connection'   => 'ህገ-ወጥ መስመር ተገኝቷል',
                'house_vacant'         => 'ቤቱ ዝግ ነው / ሰው የለም',
            ],
        ],
    ],
    
    // Show
    'show' => [
        'title' => 'የቆጣሪ ንበብ ዝርዝሮች',
        'customer' => 'ደንበኛ',
        'meter_no' => 'የሜትር ቁጥር',
        'previous_reading' => 'ቀዳሚ ንባብ',
        'current_reading' => 'አሁናዊ ንባብ',
        'consumption' => 'ፍጆታ',
        'reading_date' => 'የማንበብ ቀን',
        'status' => 'ሁኔታ',
        'reader' => 'ቆጣሪ አንባቢ',
        'notes' => 'ማስታወሻዎች',
        'history' => 'የማንበብ ታሪክ',
        'no_previous_readings' => 'ለዚህ ደንበኛ የቀድሞ ማንበብያዎች የሉም።',
        'approval_section' => 'ፍቀድ',
        'approver_notes' => 'የፍቀድ ማስታወሻ',
        'approve_button' => 'ማንበብ ፍቀድ',
    ],
    
    // CSV Upload
    'csv' => [
        'title' => 'የሜትር ማንበብያዎችን አስገባ',
        'upload_title' => 'የሜትር ማንበብያዎችን አስገባ',
        'upload_description' => 'የሜትር ማንበብያዎች መረጃ የያዘውን ፋይል ያስገቡ። የመጀመሪያው ረድፍ የአምድ ርእሶች መሆን አለበት።',
        'drop_here' => 'ፋይልዎን እዚህ ያስቀምጡ',
        'or_click' => 'ወይም ለመፈለግ ይጫኑ',
        'browse' => 'ፋይሎችን ያስቀምጡ',
        'submit' => 'አስገቡ',
        'uploading' => 'በማስገባት ላይ...',
        'reference_guide' => 'መመሪያ መረጃ',
        'required_columns' => 'አስፈላጊ',
        'identify_columns' => 'ደንበኛን ይለዩ',
        'optional_columns' => 'አስፈላጊ ያልሆኑ',
        'all_success' => 'ሁሉም ማንበብያዎች በተሳካ ሁኔታ ተጭነዋል',
        'all_failed' => 'መጫን አልተሳካም — ምንም ማንበብያ አልተጫነም',
        'partial_success' => 'ሲጭኑ በተወሰኑ ስህተቶች ተጠናቋል',
        'total_rows' => 'ጠቅላላ የገቡ ንባቦች',
        'imported_rows' => 'የተጫኑ',
        'failed_rows' => 'አልተሳካም',
        'error_details' => 'የስህተት ዝርዝሮች',
        'row' => 'ረድፍ',
        'error_message' => 'ስህተት',
        'view_readings' => 'ማንበብያዎችን ይመልከቱ',
        'try_again' => 'እንደገና ይሞክሩ',
        'reupload' => 'እንደገና ይጫኑ',
        'download_sample' => 'ናሙና አውርድ',
        'description' => 'የሜትር ማንበብያዎች CSV ፋይል ያስገቡ። ፋይሉ የሚከተሉት አምዶች መኖር አለባቸው፡ `name`, `current_reading`, `reading_date`, `notes`.',
        'file_label' => 'CSV ፋይል',
        'success' => 'CSV ለማቀናት ተሰብስቧል።',
    ],
    
    // Export
    'export' => [
        'title' => 'የሜትር ማንበብያዎችን አውርድ',
        'subtitle' => 'የሜትር ማንበብያዎች የማውረድ ሪፖርት',
        'help' => 'ከመላኪያ በፊት ማንበብያዎችን ለማጣራት ወርና ዓመት ይምረጡ።',
        'no_results' => 'ለማውረድ የቆጣሪ ማንበብያዎች አልተገኙም።',
        'total' => 'ጠቅላላ',
        'total_rows' => 'ጠቅላላ ረድፎች',
        'generated' => 'የተፈጠረ',
    ],
    
    // Unbilled
    'unbilled' => [
        'title' => 'ያልተከፈሉ ማንበብያዎች',
        'description' => 'ለክፍያ ዝግጁ በመጠባበቅ ላይ ያሉ ማንበብያዎች።',
    ],
    
    // Flagged
    'flagged' => [
        'title' => 'የተለዩ ማንበብያዎች',
        'description' => 'ከሂሳብ ክፍያ በፊት ፍቃድ የሚያስፈልጋቸው ለጥለኝት የቀረቡ ማንበብያዎች።',
    ],
    
    // Bulk Actions
    'bulk' => [
        'select_all' => 'ሁሉም ይምረጡ',
        'generate_selected' => 'ሂሳቦችን ይፍጠሩ',
    ],
    
    // Modal
    'modal' => [
        'delete_title' => 'የቆጣሪ ንበብ አጥፋ',
        'delete_confirm' => 'ይህን የቆጣሪ ንበብ በቋሚነት ለማጥፋት ይፈልጋሉ?',
        'delete_warning' => 'ይህ ተግባር ሊቀለበስ አይችልም!',
        'approve_confirm' => 'ይህን የተለየ ማንበብያ ለሂሳብ ክፍያ ዝግጁ ለማድረግ ይፈልጋሉ?',
        'cancel' => 'ሰርዝ',
        'delete' => 'አጥፋ',
    ],
    
    // Errors
    'errors' => [
        'duplicate_reading' => 'ለ:customer በ:date ቀን የዚህ ወር የቆጣሪ ንባብ ቀድሞ ተሞልቷል! እባክዎን በቀጣዩ ወር ይሙሉ! (የቀድሞ ንባብ: :reading)። <a href=":url">የቀድሞን ንባብ ያስተካክሉ</a>',
        'reading_less_than_previous' => 'አሁኑ ንባብ ከቀዳሚው ንባብ ያነሰ መሆን አይችልም (:previous m³)',
        'only_flagged_can_approve' => 'የተወሰኑ ንባቦች ብቻ ሊፈቀዱ ይችላሉ።',
        'only_pending_can_bill'    => 'በመጠባበቅ ላይ ያሉ ንባቦች ብቻ ሊከፈሉ ይችላሉ።',
        'manual_entry_disabled'    => 'በእጅ ማስገባት አልተፈቀደም። እባክዎ የቆጣሪውን QR ኮድ ይቃኙ።',
        'customer_not_found'       => 'ደንበኛ አልተገኘም ወይም ለእርስዎ መለያ አይሆንም።',
        'bill_generation_failed' => 'ሂሳብ መፍጠር አልተቻለም: :error',
        'not_linked_to_bill' => 'ይህ ንባብ ምንም ሂሳብ ጋር አይያይም።',
        'cannot_delete_billed' => 'የተከፈለ ንባብ ማጥፋት አይቻልም። እባክዎ ከሂሳብ ያለያዩት።',
    ],

    // Anomaly reasons (shown in notes when a reading is flagged)
    'anomaly' => [
        'prefix' => 'ያልተለመደ',
        'first_reading_spike' => 'የመጀመሪያ ንባብ ፍጆታ (:consumption m³) በጣም ከፍተኛ ነው።',
        'spike' => 'ፍጆታ (:consumption m³) ከ12 ወራት አማካኝ (:average m³) :multiplierጊዜ ነው።',
        'statistical_outlier' => 'ፍጆታ ከአማካኝ ዋጋ :deviations መደበኛ ስህተቶች የራቀ ነው (አማ: :average, σ: :std_dev)።',
        'zero_consumption' => 'ዜሮ ፍጆታ ተመዝግቧል — ምንም የውሃ አጠቃቀም አልተገኘም።',
        'sudden_drop' => 'ፍጆታ (:consumption m³) ከአማካኝ (:average m³) መካከል :percent% ብቻ ነው — ምናልቄት መዝገብ ወይም ከቆጣሪ በፊት መፍሰስ ይሆን ይሆናል።',
        'rollback' => 'አሁኑ ንባብ (:current) ከቀዳሚው (:previous) ያነሰ ነው — ምናልቄት የቆጣሪ መመለስ ወይስ የዳታ ስህተት።',
        'baseline_spike' => 'ደንበኛው በተለምዶ ከ:max m³ በታች ይጠቀማል; አዲሱ ንባብ (:consumption m³) ይህን ልምድ ሰብሯል።',
        'below_minimum' => 'ፍጆታ (:consumption m³) ከደንበኛው ታሪካዊ ዝቅተኛ :min m³ በታች ነው።',
        'consecutive_zeros' => 'ሦስት ወይም ከዚያ በላይ ተከታታይ ዜሮ-ፍጆታ ንባቦች — ቆጣሪው ተሰባርሶ ወይም ተደርስሎ ይሆናል።',
    ],

    // Messages
    'messages' => [
        'updated' => 'የቆጣሪ ንበብ በተሳካ ሁኔታ ተዘምኗል።',
        'reading_saved' => 'ንባብ ተመዝግቧል እና ሂሳብ ተፈጥሯል።',
        'reading_flagged' => 'ንባብ ተመዝግቧል እና ለግምገማ ተዘጋጅቷል። ሂሳብ ተፈጥሯል።',
        'reading_saved_no_bill' => 'ንባብ ተመዝግቧል ግን ሂሳብ መፍጠር አልተቻለም: :error',
        'reading_saved_hold' => 'ንባብ ተመዝግቧል። ሂሳብ የግምገማ ጊዜው ካለፈ በኋላ በራስ-ሰር ይፈጠራል።',
        'approved' => 'ንባብ ተፈቅዷል እና ለክፍያ ዝግጁ ነው።',
        'bill_generated' => 'ሂሳብ በተሳካ ሁኔታ ተፈጥሯል።',
        'bulk_complete' => 'ቡልክ ሂሳብ ፍጠር ተጠናቋል: :success ሂሳቦች ተፈጥረዋል, :failed አልተሳካም።',
        'unlinked_from_bill' => 'ንባብ ከሂሳብ ተለያይቷል። አዲስ ሂሳብ ማፍጠር ወይም ንባብ ማስተካከል ይችላሉ።',
        'deleted' => 'የቆጣሪ ንበብ በተሳካ ሁኔታ ተሰርዟል።',
    ],

    // Worker dashboard
    'worker' => [
        'readings_today' => 'የዛሬ የቆጣሪ ንባብ',
        'readings_this_month' => 'በዚህ ወር',
        'bills_generated' => 'የተፈጠሩ ሂሳቦች',
        'record_reading' => 'ንባብ መዝግብ',
        'record_reading_desc' => 'የቆጣሪ ንባብ ያስቀምጡ',
    ],

    // QR Scanner
    'qr' => [
        'screen_title'            => 'የቆጣሪ QR ኮድ ቃኝ',
        'screen_subtitle'         => 'ካሜራዎን ወደ ቆጣሪው QR መለያ ያስተካክሉ።',
        'start_camera'            => 'ካሜራ ክፈት',
        'enter_manually'          => 'በእጅ አስገባ',
        'back_to_scanner'         => 'ወደ QR ተመለስ',
        'scan_button'             => 'የቆጣሪ QR ቃኝ',
        'or_search_below'         => 'ወይም ከዚህ በታች በስም ይፈልጉ',
        'stop_scan'               => 'አቁም',
        'initialising'            => 'ካሜራ እየጀመረ ነው…',
        'scanning'                => 'ካሜራውን ወደ QR ኮዱ ያስተካክሉ',
        'redirecting'             => 'QR ተገኝቷል — ደንበኛ እየጫነ ነው…',
        'no_camera'               => 'በዚህ መሳሪያ ላይ ካሜራ አልተገኘም።',
        'camera_error'            => 'ካሜራ ማስጀመር አልተቻለም። ፈቃዶችን ያረጋግጡ።',
        'camera_permission_denied'=> 'የካሜራ ፈቃድ ተከልክሏል። ፈቃድ ይፍቀዱ እና እንደገና ይሞክሩ።',
        'library_load_error'      => 'QR ቃኚ መጫን አልተቻለም። ኢንተርኔት ግንኙነትዎን ያረጋግጡ።',
        'scan_different'          => 'ሌላ ቆጣሪ ቃኝ',
        'scan_only_notice'        => 'ንባብ ለመዝገብ የቆጣሪውን QR ኮድ ይቃኙ።',
    ],

    // OCR feedback messages
    'ocr' => [
        'success_match' => 'ፎቶው ከገባው ንባብ :extracted ጋር በትክክል ይዛመዳል።',
        'fail_mismatch' => 'ፎቶው የሚያሳየው :extracted ቢሆንም እርስዎ ያስገቡት :worker ነው። እባክዎ የቆጣሪው ማሳያ በግልጽ የሚታይበትን ፎቶ ያንሱ።',
        'tesseract_not_available' => 'የፎቶ ማረጋገጫው ለጊዜው አይሰራም። ይህ ንባብ ለተቆጣጣሪ ግምገማ ይላካል።',
        'processing_error' => 'የፎቶ ማረጋገጫ ስህተት: :error። ለሰውኛ ግምገማ ተለይቷል።',
        'no_digits' => 'ከፎቶው ላይ ምንም ግልጽ ቁጥር ሊነበብ አልቻለም። እባክዎ በቂ ብርሃን መኖሩን እና ፎቶው አለመደብዘዙን ያረጋግጡ። ለተቆጣጣሪ ግምገማ ይላካል።',
        'worker_no_digits' => 'የገባው ንባብ ምንም ቁጥር አልያዘም።',
        'no_reading_sequence' => 'በፎቶው ላይ የቆጣሪውን ንባብ ቁጥሮች ማግኘት አልተቻለም። ለተቆጣጣሪ ግምገማ ይላካል።',
        'partial_reading' => 'ከፊል ንባብ (:extracted) ብቻ ነው የተገኘው። ፎቶው የደበዘዘ ወይም በከፊል የተጋረደ ሊሆን ይችላል። ለተቆጣጣሪ ግምገማ ይላካል።',
    ],
];
