<?php

// Shop details shown across the store. Edit here; every page reads from this file.
return [
    'name' => 'Krishna Enterprises',
    'city' => 'Rewa',
    'full_name' => 'LookOn by Krishna Enterprises',
    'tagline' => 'Your Trusted Tech Partner',
    'lines' => ['CCTV', 'Computer', 'Accessories', 'IT Services'],
    'address' => [
        'line1' => 'Shop No. 01, Janta College Rd',
        'line2' => 'Near Janta College Gate, Anantpur',
        'line3' => 'Arun Nagar, Rewa, Madhya Pradesh 486001',
    ],
    'phones' => [
        ['label' => '074006 60023', 'tel' => '+917400660023'],
        ['label' => '88171 23606', 'tel' => '+918817123606'],
    ],
    // Number that receives WhatsApp orders, with country code and no "+".
    'whatsapp' => '918817123606',
    'email' => 'Krishnaenterprises97@gmail.com',

    // Social pages shown in the top bar and footer. Leave a link empty ('') to hide its icon.
    'social' => [
        'facebook' => '',
        'youtube' => '',
        'instagram' => '',
        'linkedin' => '',
    ],

    // The home page, the "Products" menu and the category pages (/category/<slug>) group the
    // store's categories into these "specialities". A speciality with no products is hidden,
    // unless 'always' is true: then its page says new stock is coming. tone: ink, blue, orange or green.
    //   types: the tiles and "Type" filter on its page. Each lists words looked for in product
    //          names; a product goes in the first type that matches. Without 'types' the page uses
    //          the store categories. Types with no products are hidden.
    //   banner: the picture at the top of the category page. side: the note under its filters.
    //   href 'whatsapp:<key>' opens WhatsApp with that message template from config/whatsapp.php.
    'specialities' => [
        ['key' => 'cctv', 'slug' => 'security', 'title' => 'Security Accessories', 'icon' => 'camera', 'tone' => 'ink',
            'banner' => '/market/cctv.jpg',
            'text' => 'Complete security for home, shop and office, with a free site visit and pro installation.',
            'categories' => ['cameras', 'power', 'network', 'cables'],
            'side' => ['title' => 'Free CCTV Site Visit', 'button' => 'Book Now', 'href' => 'whatsapp:cctv_visit', 'image' => '/catalog/dome-installation.jpg'],
        ],
        ['key' => 'mobile', 'slug' => 'mobile', 'title' => 'Mobile Accessories', 'icon' => 'smartphone', 'tone' => 'orange', 'always' => true,
            'banner' => '/market/mobile.jpg',
            'text' => 'Genuine chargers, cables, earphones and power banks from top brands at the best price.',
            'categories' => ['mobile'],
            'types' => [
                ['key' => 'chargers', 'label' => 'Chargers & Cables', 'match' => ['charger', 'cable', 'adapter']],
                ['key' => 'audio', 'label' => 'Earphones', 'match' => ['earphone', 'earbud', 'tws', 'neckband', 'headphone']],
                ['key' => 'powerbanks', 'label' => 'Power Banks', 'match' => ['power bank']],
                ['key' => 'protection', 'label' => 'Covers & Glass', 'match' => ['cover', 'case', 'glass', 'guard']],
            ],
            'side' => ['title' => 'Find the Right Charger', 'button' => 'Ask on WhatsApp', 'href' => 'whatsapp:mobile_charger'],
        ],
        ['key' => 'computer', 'slug' => 'computer', 'title' => 'Computer Accessories', 'icon' => 'monitor', 'tone' => 'blue',
            'banner' => '/market/computer.jpg',
            'text' => 'Keyboards, mice, toner and Wi-Fi adapters, with setup and upgrade support.',
            'categories' => ['computer'],
            'types' => [
                ['key' => 'mousepads', 'label' => 'Mouse Pads', 'match' => ['mouse pad']],
                ['key' => 'mouse', 'label' => 'Mouse', 'match' => ['mouse']],
                ['key' => 'keyboards', 'label' => 'Keyboards', 'match' => ['keyboard']],
                ['key' => 'headsets', 'label' => 'Headsets', 'match' => ['headset', 'headphone']],
                ['key' => 'pendrives', 'label' => 'Pen Drives', 'match' => ['flash drive', 'pen drive']],
                ['key' => 'storage', 'label' => 'SSD & Storage', 'match' => ['ssd', 'hdd', 'hard disk']],
                ['key' => 'printer', 'label' => 'Toner & Printer', 'match' => ['toner', 'cartridge', 'printer']],
                ['key' => 'ups', 'label' => 'UPS & Power', 'match' => ['ups']],
            ],
            'side' => ['title' => 'Computer Setup & Repair', 'button' => 'Book Now', 'href' => 'whatsapp:computer_service'],
        ],
    ],

    // The main menu's "Cameras" link points here, so this category's web address cannot change.
    'menu_category' => 'cameras',

    // true while the site runs on a temporary or free address: search engines are asked not to
    // list it, so the real domain later does not compete with it. Set HIDE_FROM_SEARCH=false
    // in .env once the real domain is live.
    'hide_from_search' => (bool) env('HIDE_FROM_SEARCH', false),

    // Admin sign-in. Set ADMIN_PASSWORD in .env.
    'admin_password' => env('ADMIN_PASSWORD'),

    // Printed on tax invoices (admin → Invoices). From the shop's existing invoice.
    'business' => [
        'legal_name' => 'KRISHNA ENTERPRISES',
        'trade_line' => 'Cameras · CCTV · Computer Accessories · Sales & Service',
        'gstin' => '23AYIPT6210D1ZP',
        'state' => 'Madhya Pradesh',
        'state_code' => '23',
        'address' => 'Shop No. 01, Janta College Road, Near Janta College Gate, Anantpur, Arun Nagar, Rewa (Ajigarha), Madhya Pradesh – 486001',
        'phone' => '7400660023',
        'email' => 'Krishnaenterprises97@gmail.com',
        'jurisdiction' => 'Rewa',
        'bank' => [
            'name' => 'Bandhan Bank',
            'account' => '20100081698810',
            'ifsc' => 'BDBL0002510',
            'holder' => 'KRISHNA ENTERPRISES',
        ],
        // From the shop's PhonePe QR. Invoices print a "scan to pay" QR for this ID with the amount
        // due filled in. Set UPI_ID= (empty) in .env to hide it.
        'upi_id' => env('UPI_ID', '7400660023@ybl'),
        'upi_name' => 'M/S KRISHNA ENTERPRISES',
        // Invoice numbers look like KE/2026-27/0001: prefix, financial year (April–March), counter.
        'invoice_prefix' => 'KE',
        'terms' => [
            'Goods once sold will not be taken back or exchanged.',
            "Warranty as per manufacturer's terms. Keep this invoice for warranty and service claims.",
            'Please check items and serial numbers at delivery; physical damage is not covered afterwards.',
            'Subject to Rewa jurisdiction only.',
        ],
    ],

    // AMC plans on the services page. Prices are per year, in rupees; "popular" highlights one plan.
    'amc_plans' => [
        ['name' => 'CCTV Basic AMC', 'for' => 'For homes', 'price' => 2499, 'popular' => false,
            'points' => ['Up to 4 cameras', '2 preventive visits / year', 'Phone support', '10% off on parts']],
        ['name' => 'CCTV Business AMC', 'for' => 'For shops & offices', 'price' => 4999, 'popular' => true,
            'points' => ['Up to 16 cameras + DVR/NVR', '4 preventive visits / year', 'Priority support (24h)', '15% off on parts', 'HDD health check']],
        ['name' => 'Computer AMC', 'for' => 'Per system / year', 'price' => 1499, 'popular' => false,
            'points' => ['Laptop / desktop care', '2 service visits / year', 'OS & antivirus check', '10% off on upgrades']],
    ],
];
