<?php

return [
    'see_order' => 'See my order',
    'see_request' => 'See my request',
    'answer' => 'See the price and reply',
    'question' => 'Any question?',
    'help' => 'To receive updates by e-mail.',
    'order' => [
        'new' => ['Order :number received', 'We have received your order. We will call you to confirm it.'],
        'confirmed' => ['Order :number confirmed', 'Your order is confirmed. We are preparing it.'],
        'ready' => ['Order :number ready', 'Your order is waiting for you in store. You pay in cash there.'],
        'shipped' => ['Order :number shipped', 'Your order is on its way. You pay in cash when it arrives.'],
        'cancelled' => ['Order :number cancelled', 'Your order is cancelled. You have nothing to pay.'],
    ],
    'custom' => [
        'new' => 'Request :number received',
        'quoted' => 'The price for your request :number is ready',
        'making' => 'Request :number in production',
        'ready' => 'Request :number ready',
        'cancelled' => 'Request :number cancelled',
    ],
];
