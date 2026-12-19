<?php

// Only the messages that differ from Laravel's defaults; the rest come from the framework.
return [
    'after_or_equal' => 'The :attribute is not a valid date.',
    'before' => 'The :attribute is not a valid date.',
    'date_format' => 'The :attribute is not a valid date.',
    'decimal' => 'The :attribute could not be read. Example: 1,250.50',
    'numeric' => 'The :attribute could not be read. Example: 1,250.50',
    'gt' => ['numeric' => 'The :attribute must be greater than zero.'],
    'gte' => ['numeric' => 'The :attribute cannot be negative.'],
    'max' => ['numeric' => 'The :attribute is too large.'],
    'current_password' => 'The current password is wrong.',
    'unique' => 'This :attribute is already in use.',

    'attributes' => [
        'amount' => 'amount',
        'category_id' => 'category',
        'code' => 'product code',
        'currency' => 'currency',
        'current_password' => 'current password',
        'date' => 'date',
        'description' => 'description',
        'email' => 'email',
        'first_due_date' => 'first payment date',
        'installment_count' => 'number of installments',
        'is_active' => 'status',
        'name' => 'name',
        'password' => 'password',
        'purchase_price' => 'purchase price',
        'quantity' => 'quantity',
        'role' => 'role',
        'sale_price' => 'sale price',
        'section' => 'section',
        'title' => 'title',
    ],
];
