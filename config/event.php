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
            'This section will contain a short introduction to the event. Placeholder text is shown here until the official event description is available.',
            'Use this space to describe the purpose of the event, who it is for, and what participants can expect when they join.',
        ],
        'points' => [
            'Placeholder point about the event purpose',
            'Placeholder point about who should attend',
            'Placeholder point about what to expect',
        ],
    ],

    /*
    | Sample highlights — replace with the official event highlights.
    */
    'highlights' => [
        ['icon' => 'heart', 'title' => 'Community Service', 'description' => 'Sample highlight describing a service-focused part of the event.'],
        ['icon' => 'users', 'title' => 'Fellowship', 'description' => 'Sample highlight describing opportunities to connect with fellow members.'],
        ['icon' => 'sparkles', 'title' => 'Inspiring Sessions', 'description' => 'Sample highlight describing talks or sessions during the event.'],
        ['icon' => 'award', 'title' => 'Recognition', 'description' => 'Sample highlight describing awards or recognition moments.'],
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

    'contact' => [
        'email' => 'contact@example.com',
        'phone' => '+00 000 000 0000',
        'address' => 'Placeholder address, City, Country',
    ],

];
