<?php

return [

    'name' => 'Lions Club Event',

    'tagline' => 'Serve together. Make an impact.',

    'headline' => [
        'before' => 'Lions Club International District 301-E',
        'highlight' => '4th District Convention',
        'after' => 'and Cabinet Meeting',
    ],

    'intro' => 'A special gathering of Lions leaders and members for fellowship, organizational updates, and continued commitment to serving communities.',

    /*
    | Key event facts. Replace "To be announced" with official values.
    */
    'details' => [
        ['icon' => 'calendar', 'label' => 'Date', 'value' => 'To be announced'],
        ['icon' => 'map-pin', 'label' => 'Venue', 'value' => 'To be announced'],
        ['icon' => 'clock', 'label' => 'Time', 'value' => 'To be announced'],
    ],

    'about' => [
        'title' => 'About the Event',
        'heading' => 'A gathering built on',
        'heading_highlight' => 'service & fellowship',
        'paragraphs' => [
            'This event brings together Lions leaders and members for a meaningful gathering centered on leadership, collaboration, and service.',
            'This event provides an opportunity to connect with fellow Lions, discuss district initiatives, share ideas, and strengthen the commitment to making a positive difference in our communities.',
        ],
        'points' => [
            'Celebrate fellowship among Lions members across the district.',
            'Strengthen leadership through discussions and shared insights.',
            'Inspire greater community impact through dedication to service.',
        ],
    ],

    /*
    | Sample highlights — replace with the official event highlights.
    */
    'highlights' => [
        ['icon' => 'heart', 'title' => 'Community Service', 'description' => 'Discover opportunities to strengthen our commitment to humanitarian service and create a lasting impact in the communities we serve.'],
        ['icon' => 'users', 'title' => 'Fellowship', 'description' => 'Build meaningful connections, strengthen friendships, and celebrate the spirit of unity among Lions members across the district.'],
        ['icon' => 'lightbulb', 'title' => 'Inspiring Sessions', 'description' => 'Take part in meaningful discussions, exchange ideas, and gain insights that support stronger leadership and district development.'],
        ['icon' => 'award', 'title' => 'Recognition', 'description' => 'Celebrate the achievements, and contributions of Lions members who continue to make a difference through service.'],
    ],

    /*
    | Activities shown on the page AND used as the "Selected Activity" options.
    */
    'activities' => [
        ['value' => 'activity-a', 'name' => 'Activity A', 'icon' => 'hand-heart', 'description' => 'Placeholder description for Activity A. Details will be provided soon.'],
        ['value' => 'activity-b', 'name' => 'Activity B', 'icon' => 'leaf', 'description' => 'Placeholder description for Activity B. Details will be provided soon.'],
        ['value' => 'activity-c', 'name' => 'Activity C', 'icon' => 'eye', 'description' => 'Placeholder description for Activity C. Details will be provided soon.'],
        ['value' => 'activity-d', 'name' => 'Activity D', 'icon' => 'trophy', 'description' => 'Placeholder description for Activity D. Details will be provided soon.'],
    ],

    /*
    | Club options for the registration form.
    */
    'clubs' => [
        ['value' => 'club-a', 'name' => 'Club A'],
        ['value' => 'club-b', 'name' => 'Club B'],
        ['value' => 'club-c', 'name' => 'Club C'],
        ['value' => 'club-d', 'name' => 'Club D'],
        ['value' => 'club-e', 'name' => 'Club E'],
    ],

    'payment' => [
        'fee' => '₱1,500.00',
        'fee_note' => 'Temporary placeholder',
        'account_name' => 'Lions Club (Temporary placeholder)',
        'bank_name' => 'Bank Name (Temporary placeholder)',
        'account_number' => 'XXXX-XXXX-XXXX',
        'qr_image' => 'images/payment-qr-placeholder.svg',
        'max_upload_mb' => 5,
    ],

    'shirts' => [
        'male' => [
            'label' => 'Male Fit',
            'fit' => 'Classic straight cut · Front & back',
            'mockup' => 'images/shirt-mockup-male.jpg',
        ],
        'female' => [
            'label' => 'Female Fit',
            'fit' => 'Tailored contoured cut · Front & back',
            'mockup' => 'images/shirt-mockup-female.jpg',
        ],
    ],

    'contact' => [
        'email' => 'contact@example.com',
        'phone' => '+00 000 000 0000',
        'address' => 'Placeholder address, City, Country',
    ],

];
