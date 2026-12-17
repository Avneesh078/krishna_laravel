<?php

/*
 * WhatsApp messages customers send to the shop. Every WhatsApp button on the site opens one of
 * these, already formatted (see App\Support\WaMessage). Edit the wording here.
 *
 *   icon, title  heading line, shown in bold capitals
 *   intro        the request itself
 *   fill         lines the customer completes before pressing send ("▸ Name: ")
 *   fill_title   heading above those lines (default "📝 My details")
 *
 * The page the customer was on is added at the end as a link, so WhatsApp shows its preview.
 * In config/site.php a button link 'whatsapp:<key>' opens the template with that key.
 */

$visitDetails = ['Name', 'Area / address', 'Place (Home / Shop / Office)', 'Cameras needed (approx.)', 'Preferred day & time'];
$bulkDetails = ['Business name', 'City', 'Products & quantity', 'GST number (optional)'];

return [
    'templates' => [
        'general' => [
            'icon' => '💬', 'title' => 'New enquiry',
            'intro' => 'I have a question.',
            'fill' => ['Name', 'Area', 'My question'],
        ],
        'help' => [
            'icon' => '💬', 'title' => 'Need help',
            'intro' => 'I need some help. Please guide me.',
            'fill' => ['Name', 'Area', 'I am looking for'],
        ],

        // CCTV & security
        'cctv_visit' => [
            'icon' => '🛡️', 'title' => 'Free CCTV site visit',
            'intro' => 'I want to book a *free CCTV site visit*.',
            'fill' => $visitDetails,
        ],

        // Mobile accessories
        'mobile_charger' => [
            'icon' => '🔌', 'title' => 'Right charger for my phone',
            'intro' => 'Please suggest the right charger / accessories for my phone.',
            'fill' => ['Phone brand & model', 'I need (Charger / Cable / Glass / Earphones / Power bank)', 'Name'],
            'fill_title' => '📱 *My phone*',
        ],

        // Computer
        'computer_service' => [
            'icon' => '💻', 'title' => 'Computer setup / repair',
            'intro' => 'I need *computer setup or repair*.',
            'fill' => ['Name', 'Area / address', 'Device (Desktop / Laptop / Printer)', 'Problem', 'Preferred visit time'],
        ],

        // Store pages
        'range' => [
            'icon' => '🛍️', 'title' => 'Product enquiry',
            'intro' => 'Please share today’s range and prices.',
            'fill' => ['Product / brand I want', 'Quantity', 'Name', 'Area'],
        ],
        'product_video' => [
            'icon' => '🎥', 'title' => 'Live product video',
            'intro' => 'Please send me a *live video* of the product I want to buy.',
            'fill' => ['Product name', 'Name'],
        ],
        'amc_plan' => [
            'icon' => '📋', 'title' => 'AMC plan',
            'intro' => 'I want an *AMC plan*. Please share the details.',
            'fill' => ['Name', 'Area / address', 'Number of cameras / devices'],
        ],
        'order_question' => [
            'icon' => '📦', 'title' => 'Order question',
            'intro' => 'I have a question about my order.',
            'fill' => ['My question'],
        ],
        'forgot_password' => [
            'icon' => '🔑', 'title' => 'Forgot password',
            'intro' => 'I forgot my account password. Please help me reset it.',
            'fill' => ['Registered mobile number', 'Name'],
            'fill_title' => '👤 *My account*',
        ],

        // Product page (the product's name, price and link are added automatically)
        'product_buy' => ['icon' => '🛒', 'title' => 'Buy request', 'intro' => 'I want to buy this product. Please confirm price and availability.',
            'fill' => ['Name', 'Pickup or delivery', 'Area / address']],
        'product_restock' => ['icon' => '🔔', 'title' => 'Back-in-stock alert', 'intro' => 'Please tell me when this product is back in stock.', 'fill' => ['Name']],
        'product_question' => ['icon' => '❓', 'title' => 'Product question', 'intro' => 'I have a question about this product.', 'fill' => ['My question', 'Name']],
        'product_help' => ['icon' => '🧑‍🔧', 'title' => 'Ask an expert', 'intro' => 'I need help choosing / using this product.', 'fill' => ['My question', 'Name']],
        'product_bulk' => ['icon' => '🤝', 'title' => 'Bulk / dealer quote', 'intro' => 'Please send a *bulk / dealer quote* for this product.',
            'fill' => ['Quantity', 'Business name', 'City'], 'fill_title' => '🏢 *Business details*'],
        'product_spec' => ['icon' => '📄', 'title' => 'Spec sheet request', 'intro' => 'Please send me the *full specification sheet* for this product.', 'fill' => ['Name']],
        'product_visit' => ['icon' => '🛡️', 'title' => 'Free CCTV site visit', 'intro' => 'I want a *free CCTV site visit*. I am looking at this product.',
            'fill' => $visitDetails],

        // Dealers
        'dealer_join' => [
            'icon' => '🤝', 'title' => 'Become a dealer',
            'intro' => 'I want to become a dealer. Please help me register.',
            'fill' => ['Business name', 'Owner name', 'City', 'Products I deal in'],
            'fill_title' => '🏢 *Business details*',
        ],
        'dealer_sent' => ['icon' => '✅', 'title' => 'Dealer application sent', 'intro' => 'I have sent my dealer application.'],
        'dealer_desk' => ['icon' => '🏢', 'title' => 'Dealer desk', 'intro' => 'I need help with my dealer account.', 'fill' => ['My question'], 'fill_title' => '💬 *Message*'],
    ],
];
