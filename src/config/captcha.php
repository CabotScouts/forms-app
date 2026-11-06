<?php

return [
    'secret' => env('HCAPTCHA_SECRET', ''),
    'sitekey' => env('HCAPTCHA_SITEKEY', ''),
    'http_client' => \Buzz\LaravelHCaptcha\HttpClient::class,
    'options' => [
        'multiple' => false,
        'lang' => app()->getLocale(),
    ],
    'attributes' => [
        'theme' => 'light'
    ],
];
