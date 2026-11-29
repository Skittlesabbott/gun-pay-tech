<?php

/*
|--------------------------------------------------------------------------
| Website forms
|--------------------------------------------------------------------------
|
| The two lead forms on the static pages in /public post here. Each field's
| key is its HTML `name`; the label is the visible label on the page and is
| what appears in the email. Option lists must match the <option>/<radio>
| values in the HTML exactly (tests/Feature/FormMarkupTest.php checks this).
|
*/

$selectOne = ['' => 'Select one'];

return [

    // Where submissions go.
    'recipient' => env('FORMS_RECIPIENT', 'RFP@gunpaytech.com'),

    // Time zone for the "Submitted" timestamp in the emails.
    'timezone' => env('FORMS_TIMEZONE', 'America/Chicago'),

    // Send the submitter a short "we got your request" email.
    'send_confirmation' => (bool) env('FORMS_SEND_CONFIRMATION', true),

    // Private storage for uploaded statements.
    'statements' => [
        'disk' => env('STATEMENTS_DISK', 's3'),
        'link_days' => 7,      // download link in the email expires after this
        'retain_days' => 30,   // files are deleted after this (statements:prune)
        'max_kb' => 10 * 1024, // 10 MB
    ],

    'turnstile' => [
        'site_key' => env('TURNSTILE_SITE_KEY'),
        'secret_key' => env('TURNSTILE_SECRET_KEY'),
    ],

    'forms' => [

        'statement-review' => [
            'title' => 'Statement review request',
            'subject' => 'Statement review request – :business',
            'sections' => [
                [
                    'title' => null,
                    'fields' => [
                        'name' => ['label' => 'Name', 'type' => 'text', 'required' => true],
                        'business' => ['label' => 'Business name', 'type' => 'text', 'required' => true],
                        'phone' => ['label' => 'Phone', 'type' => 'tel', 'required' => true],
                        'email' => ['label' => 'Email', 'type' => 'email', 'required' => true],
                        'business_type' => ['label' => 'Business type', 'type' => 'select', 'required' => true, 'options' => $selectOne + array_combine($o = [
                            'FFL dealer', 'SOT dealer', 'Shooting range', 'Gunsmith', 'Ammo / accessory retailer',
                            'Online seller', 'Gun show vendor', 'Other',
                        ], $o)],
                        'interest' => ['label' => 'Interested in', 'type' => 'select', 'required' => false, 'options' => array_combine($o = [
                            'Payment processing', 'Defender POS', 'Payroll / PEO', 'All of the above',
                        ], $o)],
                        'current_processor' => ['label' => 'Current processor', 'type' => 'text', 'required' => false],
                        'has_pos' => ['label' => 'Do you use a POS system?', 'type' => 'select', 'required' => false, 'options' => $selectOne + [
                            'yes' => 'Yes, I use a POS',
                            'no' => 'No POS (cash register or card terminal only)',
                        ]],
                        'pos' => ['label' => 'If yes, which POS do you use?', 'type' => 'text', 'required' => false],
                        'statement' => ['label' => 'Upload statement (PDF or photo)', 'type' => 'file', 'required' => false],
                        'notes' => ['label' => 'Anything we should know?', 'type' => 'textarea', 'required' => false],
                    ],
                ],
            ],
        ],

        'payroll-quote' => [
            'title' => 'Payroll/PEO quote request',
            'subject' => 'Payroll/PEO quote request – :business',
            'sections' => [
                [
                    'title' => '1. Your team',
                    'fields' => [
                        'employees' => ['label' => 'Number of employees', 'type' => 'select', 'required' => true, 'options' => $selectOne + array_combine($o = [
                            '1–4', '5–9', '10–24', '25–50',
                        ], $o)],
                        'pay_frequency' => ['label' => 'Pay frequency', 'type' => 'select', 'required' => true, 'options' => $selectOne + array_combine($o = [
                            'Weekly', 'Every two weeks (bi-weekly)', 'Twice a month (semi-monthly)', 'Monthly', 'Not sure yet',
                        ], $o)],
                        'contractors_1099' => ['label' => 'Do you also pay 1099 contractors?', 'type' => 'select', 'required' => false, 'options' => $selectOne + array_combine($o = [
                            'Yes', 'No',
                        ], $o)],
                        'current_payroll' => ['label' => 'How do you run payroll today?', 'type' => 'select', 'required' => false, 'options' => $selectOne + array_combine($o = [
                            'Payroll service or software', 'My accountant', 'By hand', 'Not running payroll yet',
                        ], $o)],
                        'benefits' => ['label' => 'Do you offer employee benefits?', 'type' => 'select', 'required' => false, 'options' => $selectOne + array_combine($o = [
                            'Yes, health insurance', 'Yes, health plus other benefits (dental, vision, retirement)',
                            'No, but I want to', 'No, not right now',
                        ], $o)],
                        'workers_comp' => ['label' => "Do you currently have workers' compensation insurance?", 'type' => 'select', 'required' => false, 'options' => $selectOne + array_combine($o = [
                            'Yes, through an agent, agency or insurance company',
                            "No, I'm exempt or not required to cover my employees",
                            "No, but I'm looking for affordable coverage",
                        ], $o)],
                    ],
                ],
                [
                    'title' => '2. What are you looking for?',
                    'fields' => [
                        'looking_for' => ['label' => 'What are you looking for?', 'type' => 'radio', 'required' => false, 'options' => [
                            'Payroll only' => 'Payroll only',
                            'PEO' => "PEO (payroll, workers' compensation insurance, HR and employee benefits)",
                            'Not sure' => 'Not sure, help me decide',
                        ]],
                    ],
                ],
                [
                    'title' => '3. Contact info',
                    'fields' => [
                        'name' => ['label' => 'Name', 'type' => 'text', 'required' => true],
                        'business' => ['label' => 'Business name', 'type' => 'text', 'required' => true],
                        'phone' => ['label' => 'Phone', 'type' => 'tel', 'required' => true],
                        'email' => ['label' => 'Email', 'type' => 'email', 'required' => true],
                        'street' => ['label' => 'Business street address', 'type' => 'text', 'required' => true],
                        'city' => ['label' => 'City', 'type' => 'text', 'required' => true],
                        'state' => ['label' => 'State', 'type' => 'text', 'required' => true],
                        'zip' => ['label' => 'ZIP', 'type' => 'zip', 'required' => true],
                        'notes' => ['label' => 'Anything we should know?', 'type' => 'textarea', 'required' => false],
                    ],
                ],
            ],
            'consent' => [
                'field' => 'consent',
                'text' => 'I agree to be contacted by phone or email by Gun Pay Tech or its payroll and PEO partner about this request.',
            ],
        ],

    ],

];
