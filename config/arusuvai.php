<?php

/*
|--------------------------------------------------------------------------
| Arusuvai Star Restaurant LLC – site settings
|--------------------------------------------------------------------------
| Everything the sketch shows (plans, prices, menu, contacts, demo users)
| lives here so the client can review and tweak without touching views.
| Prices are in AED and are ALWAYS re-calculated on the server before a
| Stripe Checkout session is created.
*/

return [

    'brand' => [
        'name'       => 'Arusuvai Star Restaurant LLC',
        'tagline'    => 'The Authentic Flavors of India',
        'location'   => 'Al Quoz Industrial Area 1',
        'address'    => 'Al Quoz Industrial Area 1, Opposite Al Khail Mall, Old Grand City Mall, Al Quoz, Dubai',
        'support'    => '0566199944',          // main number (payments, support, orders)
        'delivery'   => '0522379660',          // delivery enquiries
        // All contact numbers from the menu flyer, main number first.
        'phones'     => ['0566199944', '0522379660', '0522378209', '0522379591'],
        // Areas we deliver the monthly mess service to (as printed on the flyer).
        'delivery_areas' => ['DIP 1', 'DIP 2', 'Jebel Ali 1', 'Discovery Garden', 'Al Quoz', 'Karama'],
        'whatsapp'   => '971566199944',
        'email'      => 'hello@arusuvai.ae',
        'currency'   => 'AED',
    ],

    'stripe' => [
        'key'        => env('STRIPE_KEY'),
        'secret'     => env('STRIPE_SECRET'),
        'webhook_secret' => env('STRIPE_WEBHOOK_SECRET'),
        'currency'   => 'aed',
        // XAMPP on Windows often ships without a CA bundle. Set
        // STRIPE_VERIFY_SSL=false only on a local dev machine.
        'verify_ssl' => env('STRIPE_VERIFY_SSL', true),
    ],

    'languages' => [
        'en' => ['label' => 'English',  'native' => 'English'],
        'ta' => ['label' => 'Tamil',    'native' => 'தமிழ்'],
        'ml' => ['label' => 'Malayalam','native' => 'മലയാളം'],
        'hi' => ['label' => 'Hindi',    'native' => 'हिन्दी'],
    ],

    // Day options
    'schedules' => [
        'mon-sun' => ['label' => 'With Sunday',    'short' => 'Mon–Sun', 'days' => 7],
        'mon-sat' => ['label' => 'Without Sunday', 'short' => 'Mon–Sat', 'days' => 6],
    ],

    // Default plans: seeded into the `plans` table by php artisan db:seed.
    // After that, edit plans in Admin → Plans & Prices.
    'default_plans' => [
        'three' => [
            'name'       => '3 Meals Plan',
            'meals'      => 3,
            'subtitle'   => 'Breakfast + Lunch + Dinner',
            'badge'      => 'Most loved',
            'color'      => 'turmeric',
            'icon'       => '🌿',
            'featured'   => true,
            'active'     => true,
            'sort'       => 3,
            'prices'     => ['mon-sun' => 500, 'mon-sat' => 450],
            'early_stop' => 19,
            'perks'      => ['All three meals, every selected day', 'Free menu changes', 'Priority delivery slot', 'Pause on leave days'],
        ],
        'two' => [
            'name'       => '2 Meals Plan',
            'meals'      => 2,
            'subtitle'   => 'Pick any two meals',
            'badge'      => 'Best value',
            'color'      => 'leaf',
            'icon'       => '🍱',
            'featured'   => false,
            'active'     => true,
            'sort'       => 2,
            'prices'     => ['mon-sun' => 350, 'mon-sat' => 330],
            'early_stop' => 15,
            'perks'      => ['Choose your two meals', 'Free menu changes', 'Pause on leave days'],
        ],
        'one' => [
            'name'       => '1 Meal Plan',
            'meals'      => 1,
            'subtitle'   => 'Breakfast, lunch or dinner',
            'badge'      => 'Starter',
            'color'      => 'sky',
            'icon'       => '🍛',
            'featured'   => false,
            'active'     => true,
            'sort'       => 1,
            'prices'     => ['mon-sun' => 250, 'mon-sat' => 230],
            'early_stop' => 9,
            'perks'      => ['One meal you choose', 'Menu change on request', 'Pause on leave days'],
        ],
    ],

    // Starting coupons (seeded into the coupons table; manage them in Admin → Offers & Coupons)
    'default_coupons' => [
        'WELCOME10' => ['type' => 'percent', 'value' => 10, 'label' => '10% off your first month'],
        'BDAY20'    => ['type' => 'percent', 'value' => 20, 'label' => '20% birthday offer'],
    ],

    'meal_slots' => [
        'breakfast' => ['label' => 'Breakfast', 'time' => '6:30 – 8:30 AM', 'icon' => '☀️'],
        'lunch'     => ['label' => 'Lunch',     'time' => '12:00 – 1:30 PM', 'icon' => '🍛'],
        'dinner'    => ['label' => 'Dinner',    'time' => '7:30 – 9:30 PM', 'icon' => '🌙'],
    ],

    // Starting weekly menu, seeded into the dishes / menu_items tables by php artisan db:seed.
    // After that, edit the menu in Admin → Menu & Meals. img = file in public/assets/img
    'default_menu' => [
        'Monday' => [
            'breakfast' => ['Idli, Sambar & Coconut Chutney', 'd-chutney.jpg', 'TN'],
            'lunch'     => ['Rice, Sambar, Poriyal, Rasam, Curd', 'd-plainrice.jpg', 'TN'],
            'dinner'    => ['Chapati & Veg Kurma', 'd-curry.jpg', 'TN'],
        ],
        'Tuesday' => [
            'breakfast' => ['Puttu & Kadala Curry', 's-dal.jpg', 'KL'],
            'lunch'     => ['Kerala Matta Rice, Avial, Thoran, Pappadam', 's-rice.jpg', 'KL'],
            'dinner'    => ['Appam & Vegetable Stew', 's-avial.jpg', 'KL'],
        ],
        'Wednesday' => [
            'breakfast' => ['Ghee Roast Dosa & Tomato Chutney', 'd-dosa.jpg', 'TN'],
            'lunch'     => ['Veg Pulao, Raita & Beetroot Pachadi', 'd-rice.jpg', 'TN'],
            'dinner'    => ['Parotta & Salna', 'd-curry.jpg', 'TN'],
        ],
        'Thursday' => [
            'breakfast' => ['Ven Pongal, Vada & Sambar', 'd-sambar.jpg', 'TN'],
            'lunch'     => ['Rice, Kootu, Poriyal, Rasam, Payasam', 's-rasam.jpg', 'TN'],
            'dinner'    => ['Idiyappam & Egg / Veg Curry', 'd-poriyal.jpg', 'KL'],
        ],
        'Friday' => [
            'breakfast' => ['Upma & Coconut Chutney', 'd-chutney.jpg', 'TN'],
            'lunch'     => ['Chicken / Veg Biryani & Raita', 'd-rice.jpg', 'TN'],
            'dinner'    => ['Chapati & Paneer Butter Masala', 'd-curry.jpg', 'TN'],
        ],
        'Saturday' => [
            'breakfast' => ['Masala Dosa & Sambar', 'd-dosa.jpg', 'TN'],
            'lunch'     => ['Fish Curry Meals / Veg Meals', 's-thoran.jpg', 'KL'],
            'dinner'    => ['Kothu Parotta & Raita', 'd-poriyal.jpg', 'TN'],
        ],
        'Sunday' => [
            'breakfast' => ['Poori & Potato Masala', 'd-salad.jpg', 'TN'],
            'lunch'     => ['Sunday Special Sadya with Payasam', 's-payasam.jpg', 'KL'],
            'dinner'    => ['Dosa, Sambar & Chutney', 'd-dosa.jpg', 'TN'],
        ],
    ],

];
