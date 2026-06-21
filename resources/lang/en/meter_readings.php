<?php

return [
    'title' => 'Meter Readings',
    
    // Filters
    'filters' => [
        'status' => 'Status',
        'reading_date' => 'Reading Date',
        'month' => 'Month',
        'year' => 'Year',
        'customer' => 'Customer',
        'all' => 'All',
        'filter' => 'Filter',
        'reset' => 'Reset',
    ],
    
    // Status
    'status' => [
        'pending' => 'Pending',
        'flagged' => 'Flagged',
        'approved' => 'Approved',
        'billed' => 'Billed',
    ],
    
    // Table
    'table' => [
        'number' => 'No.',
        'customer' => 'Customer',
        'meter_no' => 'Meter No',
        'previous_reading' => 'Previous',
        'current_reading' => 'Current',
        'consumption' => 'Consumption',
        'reading_date' => 'Reading Date',
        'status' => 'Status',
        'reader' => 'Reader',
        'notes' => 'Notes',
        'actions' => 'Actions',
        'no_results' => 'No meter readings found.',
        'generated_from_readings' => 'Generated from Meter Readings',
    ],
    
    // Actions
    'actions' => [
        'add_manual' => 'Add Reading',
        'upload_csv' => 'Upload CSV',
        'export' => 'Export',
        'export_csv' => 'Export CSV',
        'export_excel' => 'Export Excel',
        'view' => 'View',
        'view_bill' => 'View Bill',
        'edit' => 'Edit',
        'approve' => 'Approve',
        'generate_bill' => 'Generate Bill',
        'unlink' => 'Unlink from Bill',
        'delete' => 'Delete',
    ],
    
    // Form
    'form' => [
        'create_title' => 'Add Meter Reading',
        'edit_title' => 'Edit Meter Reading',
        'customer' => 'Customer',
        'previous_reading' => 'Previous Reading',
        'previous_reading_help' => 'Enter the meter reading from before this period (this is the first reading for this customer)',
        'first_reading_notice' => 'First Reading: Please enter the previous meter reading to calculate consumption accurately.',
        'last_reading_info'    => 'Last reading: :reading m³ on :date',
        'current_reading' => 'Current Reading',
        'reading_date' => 'Reading Date',
        'notes' => 'Notes',
        'notes_label' => 'Remarks / Reasons',
        'notes_other' => 'Other (specify)',
        'notes_other_placeholder' => 'Describe the issue or add a custom note...',
        'submit' => 'Save Reading',
        'update_btn' => 'Update & Recalculate Bill',
        'current_reading_help' => 'Enter the latest value visible on the water meter',
        'advanced_options' => 'Advanced Options',
        'meter_changed' => 'Meter Changed/Reset',
        'meter_changed_help' => 'Check this if the meter was replaced, reset, or reconnected',
        'meter_change_reason' => 'Reason for Meter Change',
        'meter_change_reason_placeholder' => 'e.g., Meter replaced, Meter reset, Meter malfunction',
        'meter_change_notice' => 'Meter Change: Please enter the previous reading and reason for the change.',
        'meter_image'             => 'Meter Photo',
        'meter_image_help'        => 'Align the meter display inside the green rectangle, then tap Capture. Enter the reading without the decimal point.',
        'open_camera'             => 'Open Camera',
        'capture'                 => 'Capture',
        'retake'                  => 'Retake',
        'camera_guide_hint'       => 'Align the odometer strip inside the rectangle',
        'camera_guide_label'      => 'Align meter display here',
        'ocr_checking'            => 'Verifying reading against photo…',
        'ocr_pass'                => 'Reading verified ✓',
        'ocr_fail'                => 'Reading does not match photo',
        'ocr_unverifiable'        => 'Photo unreadable — will be reviewed by supervisor',
        'ocr_error'               => 'Verification error — will be reviewed by supervisor',
        'ocr_pending'             => 'Capture a photo and enter the reading to verify.',
    ],

    // Predefined note reasons for worker create form (grouped by category)
    'note_reasons' => [
        'accessibility' => [
            'label' => 'Meter Accessibility & Physical Status',
            'items' => [
                'meter_locked'       => 'Meter locked / sealed',
                'meter_buried'       => 'Meter buried by dirt / sand',
                'inaccessible'       => 'Inaccessible (dog present / gate locked)',
                'meter_glass_broken' => 'Meter glass cloudy / broken',
            ],
        ],
        'technical' => [
            'label' => 'Technical & Functionality Issues',
            'items' => [
                'meter_not_working' => 'Meter not working / stuck',
                'meter_backwards'   => 'Meter running backwards',
                'meter_stolen'      => 'Meter stolen',
                'digits_illegible'  => 'Meter digits illegible',
            ],
        ],
        'usage' => [
            'label' => 'Usage & Leakage Alerts',
            'items' => [
                'leakage_after_meter'  => 'Leakage detected after meter',
                'high_consumption'     => 'High consumption recorded',
                'illegal_connection'   => 'Illegal connection / bypass detected',
                'house_vacant'         => 'House closed / Vacant',
            ],
        ],
    ],
    
    // Show
    'show' => [
        'title' => 'Meter Reading Details',
        'customer' => 'Customer',
        'meter_no' => 'Meter Number',
        'previous_reading' => 'Previous Reading',
        'current_reading' => 'Current Reading',
        'consumption' => 'Consumption',
        'reading_date' => 'Reading Date',
        'status' => 'Status',
        'reader' => 'Recorded By',
        'notes' => 'Notes',
        'history' => 'Reading History',
        'no_previous_readings' => 'No previous readings for this customer.',
        'approval_section' => 'Approval',
        'approver_notes' => 'Approver Notes',
        'approve_button' => 'Approve Reading',
    ],
    
    // CSV Upload
    'csv' => [
        'title' => 'Upload Meter Readings',
        'upload_title' => 'Upload Meter Readings',
        'upload_description' => 'Upload a file with meter readings. The first row should be column headers.',
        'drop_here' => 'Drop your file here',
        'or_click' => 'or click to browse',
        'browse' => 'Browse Files',
        'submit' => 'Upload',
        'uploading' => 'Uploading...',
        'reference_guide' => 'Reference Guide',
        'required_columns' => 'Required',
        'identify_columns' => 'Identify Customer',
        'optional_columns' => 'Optional',
        'all_success' => 'All readings uploaded successfully',
        'all_failed' => 'Upload failed — no readings were imported',
        'partial_success' => 'Upload completed with some errors',
        'total_rows' => 'Total Rows',
        'imported_rows' => 'Imported',
        'failed_rows' => 'Failed',
        'error_details' => 'Error Details',
        'row' => 'Row',
        'error_message' => 'Error',
        'view_readings' => 'View Readings',
        'try_again' => 'Try Again',
        'reupload' => 'Reupload',
        'download_sample' => 'Download Sample',
        'description' => 'Upload a CSV file with meter readings. The file should contain columns: Name, Current Reading, Reading Date, and Notes.',
        'file_label' => 'CSV File',
        'success' => 'CSV upload queued for processing.',
    ],
    
    // Export
    'export' => [
        'title' => 'Export Meter Readings',
        'subtitle' => 'Meter readings export report',
        'help' => 'Select month and year to filter readings before exporting.',
        'no_results' => 'No meter readings found to export.',
        'total' => 'Total',
        'total_rows' => 'Total Rows',
        'generated' => 'Generated',
    ],
    
    // Unbilled
    'unbilled' => [
        'title' => 'Unbilled Readings',
        'description' => 'Pending readings ready for billing.',
    ],
    
    // Flagged
    'flagged' => [
        'title' => 'Flagged Readings',
        'description' => 'Readings under review that require approval before billing.',
    ],
    
    // Bulk Actions
    'bulk' => [
        'select_all' => 'Select All',
        'generate_selected' => 'Generate Bills',
    ],
    
    // Modal
    'modal' => [
        'delete_title' => 'Delete Meter Reading',
        'delete_confirm' => 'Permanently delete this meter reading?',
        'delete_warning' => 'This action CANNOT be undone!',
        'approve_confirm' => 'Approve this flagged reading and make it ready for billing?',
        'cancel' => 'Cancel',
        'delete' => 'Delete',
    ],

    // Errors
    'errors' => [
        'duplicate_reading' => 'A reading for :customer already exists for :date (Reading: :reading). <a href=":url">Edit the existing record instead.</a>',
        'reading_less_than_previous' => 'Current reading cannot be less than previous reading (:previous m³)',
        'only_flagged_can_approve' => 'Only flagged readings can be approved.',
        'only_pending_can_bill'    => 'Only pending readings can be billed.',
        'manual_entry_disabled'    => 'Manual entry is not enabled. Please scan the meter QR code.',
        'customer_not_found'       => 'Customer not found or does not belong to your account.',
        'bill_generation_failed' => 'Failed to generate bill: :error',
        'not_linked_to_bill' => 'This reading is not linked to any bill.',
        'cannot_delete_billed' => 'Cannot delete a reading that has already been billed. Please unlink from bill first.',
        'edit_time_expired' => 'Editing is only allowed on the same day the reading was recorded.',
        'cannot_edit_billed_reading' => 'This reading cannot be edited because the associated bill has been processed or paid.',
        'no_valid_readings' => 'No valid meter readings found.',
        'bulk_generate_unauthorized' => 'You do not have permission to generate bills for one or more of the selected readings.',
        'create_unauthorized' => 'You do not have permission to create meter readings for this customer.',
        'update_unauthorized' => 'You do not have permission to update this meter reading.',
        'delete_unauthorized' => 'You do not have permission to delete this meter reading.',
        'quota_exceeded' => 'You have reached your daily reading limit. You can submit :remaining more readings today (quota: :quota).',
    ],
    
    // Anomaly reasons (shown in notes when a reading is flagged)
    'anomaly' => [
        'prefix' => 'Anomaly',
        'first_reading_spike' => 'First reading consumption (:consumption m³) is implausibly high.',
        'spike' => 'Consumption (:consumption m³) is :multiplier× the 12-month average (:average m³).',
        'statistical_outlier' => 'Consumption is :deviations standard deviations from the mean (avg: :average, σ: :std_dev).',
        'zero_consumption' => 'Zero consumption recorded — no water usage detected.',
        'sudden_drop' => 'Consumption (:consumption m³) is only :percent% of the average (:average m³) — possible bypass or leak before meter.',
        'rollback' => 'Current reading (:current) is less than previous reading (:previous) — possible meter rollback or data entry error.',
        'baseline_spike' => 'Customer typically uses less than :max m³/month; new reading (:consumption m³) breaks this pattern.',
        'below_minimum' => 'Consumption (:consumption m³) is below the customer\'s historical minimum of :min m³.',
        'consecutive_zeros' => 'Three or more consecutive zero-consumption readings — meter may be broken or bypassed.',
    ],
    
    // Messages
    'messages' => [
        'updated' => 'Meter reading updated successfully.',
        'reading_updated' => 'Reading updated and bill recalculated successfully.',
        'edit_notice' => 'Editing this reading will void the current bill and generate a new one based on the updated values.',
        'reading_saved' => 'Reading saved and bill generated successfully.',
        'reading_flagged' => 'Reading saved and flagged for supervisor review. Bill generated.',
        'reading_saved_no_bill' => 'Reading saved but bill generation failed: :error',
        'reading_saved_hold' => 'Reading saved. Bill will be generated automatically after the review window expires.',
        'approved' => 'Reading approved and ready for billing.',
        'bill_generated' => 'Bill generated successfully.',
        'bulk_complete' => 'Bulk bill generation complete: :success bills created, :failed failed.',
        'unlinked_from_bill' => 'Reading unlinked from bill. You can now generate a new bill or edit the reading.',
        'deleted' => 'Meter reading deleted successfully.',
    ],
    
    // Worker dashboard
    'worker' => [
        'readings_today' => 'Readings Today',
        'readings_this_month' => 'This Month',
        'bills_generated' => 'Bills Generated',
        'record_reading' => 'Record Reading',
        'record_reading_desc' => 'Record meter reading',
    ],

    // QR Scanner (worker meter reading create form)
    'qr' => [
        'screen_title'            => 'Scan Meter QR Code',
        'screen_subtitle'         => 'Point your camera at the QR label on the meter.',
        'start_camera'            => 'Open Camera',
        'enter_manually'          => 'Enter manually instead',
        'back_to_scanner'         => 'Back to scanner',
        'scan_button'             => 'Scan Meter QR',
        'or_search_below'         => 'or search by name below',
        'stop_scan'               => 'Stop',
        'initialising'            => 'Starting camera…',
        'scanning'                => 'Point camera at the meter QR code',
        'redirecting'             => 'QR detected — loading customer…',
        'no_camera'               => 'No camera found on this device.',
        'camera_error'            => 'Could not start camera. Please check permissions.',
        'camera_permission_denied'=> 'Camera access denied. Please allow camera access and try again.',
        'library_load_error'      => 'Could not load QR scanner. Please check your internet connection.',
        'scan_different'          => 'Scan a different meter',
        'scan_only_notice'        => 'Scan the meter QR code to record a reading.',
    ],

    // OCR feedback messages
    'ocr' => [
        'success_match' => 'The photo successfully matches the entered reading of :extracted.',
        'fail_mismatch' => 'The photo shows :extracted but you entered :worker. Please ensure the photo clearly shows the meter display.',
        'tesseract_not_available' => 'OCR verification is currently unavailable. This reading will be submitted for supervisor review.',
        'processing_error' => 'OCR processing error: :error. Flagged for manual review.',
        'no_digits' => 'No clear digit sequence could be read from the photo. Please ensure there is no glare or blur. Flagged for supervisor review.',
        'worker_no_digits' => 'Entered reading contains no digits.',
        'no_reading_sequence' => 'Could not locate the odometer reading digits in the photo. Flagged for supervisor review.',
        'partial_reading' => 'Only a partial reading (:extracted) could be detected. The photo may be blurry or partially obscured. Flagged for supervisor review.',
    ],
];
