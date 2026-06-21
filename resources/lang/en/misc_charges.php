<?php

return [
    'title' => 'Miscellaneous Charges',
    'nav'   => 'Misc Charges',

    'table' => [
        'number'      => 'NO',
        'code'        => 'Charge Code',
        'customer'    => 'Customer',
        'type'        => 'Type',
        'description' => 'Description',
        'amount'      => 'Amount',
        'status'      => 'Status',
        'date'        => 'Date',
        'actions'     => 'Actions',
    ],

    'status' => [
        'pending'   => 'Pending',
        'paid'      => 'Paid',
        'cancelled' => 'Cancelled',
        'voided'    => 'Voided',
    ],

    'filters' => [
        'filter'       => 'Filter',
        'all_statuses' => 'All Statuses',
        'all_types'    => 'All Types',
        'status'       => 'Status',
        'type'         => 'Type',
        'from'         => 'From',
        'to'           => 'To',
    ],

    'form' => [
        'customer'               => 'Customer',
        'type'                   => 'Charge Type',
        'select_type'            => 'Select a type…',
        'amount'                 => 'Amount',
        'description'            => 'Description',
        'description_placeholder' => 'e.g. Illegal connection fine – kebele 05',
        'description_help'       => 'Optional. Provide details that will appear on the receipt.',
    ],

    'modal' => [
        'title' => 'Add Miscellaneous Charge',
    ],

    'show' => [
        'title'             => 'Charge :code',
        'issued_by'         => 'Issued by',
        'issued_at'         => 'Issued at',
        'paid_at'           => 'Paid at',
        'payment'           => 'Payment',
        'telebirr_initiated' => 'Telebirr payment initiated. Share the request string with the customer\'s Telebirr app.',
    ],

    'actions' => [
        'add'              => 'Add Charge',
        'create'           => 'Create Charge',
        'edit'             => 'Edit Charge',
        'pay_via_telebirr' => 'Pay via Telebirr',
        'void'             => 'Void Charge',
        'void_confirm'     => 'Are you sure you want to void this charge? This cannot be undone.',
        'cancel'           => 'Void Charge',
        'cancel_confirm'   => 'Are you sure you want to void this charge? This cannot be undone.',
        'view_customer'    => 'View Customer',
    ],

    'messages' => [
        'created'           => 'Charge :code created successfully.',
        'updated'           => 'Charge updated successfully.',
        'voided'            => 'Charge voided.',
        'cancelled'         => 'Charge voided.',
        'payment_initiated' => 'Telebirr payment initiated. Waiting for customer to complete payment.',
    ],

    'errors' => [
        'not_pending'         => 'Only pending charges can be processed.',
        'only_pending_editable' => 'Only pending charges can be edited.',
        'payment_failed'      => 'Failed to initiate Telebirr payment: :error',
        'cannot_void_paid'    => 'Cannot void a paid charge.',
        'already_voided'      => 'This charge has already been voided.',
    ],

    'stats' => [
        'voided_charges' => 'Voided Charges',
    ],

    'fields' => [
        'voided_by' => 'Voided By',
        'voided_at' => 'Voided At',
    ],

    'search' => [
        'customer'   => 'Search by customer name',
        'placeholder' => 'Search customer...',
        'no_results' => 'No voided charges found.',
    ],

    'empty' => 'No miscellaneous charges found.',
];
