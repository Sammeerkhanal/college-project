<?php

return [

    'name'     => 'Sajilo Ticketing Sewa',
    'currency' => 'Rs.',

    // Event categories offered on the platform (key => [label, icon]).
    'categories' => [
        'exhibitions' => ['label' => 'Exhibitions', 'icon' => '🖼️'],
        'concerts'    => ['label' => 'Concerts',    'icon' => '🎤'],
        'festivals'   => ['label' => 'Festivals',   'icon' => '🎉'],
        'movies'      => ['label' => 'Movies',      'icon' => '🎬'],
        'kids'        => ['label' => 'Kids',        'icon' => '🧸'],
        'party'       => ['label' => 'Party',       'icon' => '🪩'],
        'sports'      => ['label' => 'Sports',      'icon' => '⚽'],
    ],

    // Payment is simulated: no real gateway is contacted and no money moves.
    'payment_methods' => [
        'esewa'       => 'eSewa',
        'khalti'      => 'Khalti',
        'connect_ips' => 'ConnectIPS',
        'card'        => 'Debit / Credit Card',
    ],

    // Maximum tickets a customer can book in one order.
    'max_per_order' => 10,
];
