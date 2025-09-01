<?php

return [
    'accounts' => [
        'default' => [
            'host'          => env('IMAP_HOST', 'localhost'),
            'port'          => env('IMAP_PORT', 993),
            'encryption'    => env('IMAP_ENCRYPTION', 'ssl'),
            'validate_cert' => env('IMAP_VALIDATE_CERT', true),
            'username'      => env('IMAP_USERNAME'),
            'password'      => env('IMAP_PASSWORD'),
            'protocol'      => env('IMAP_PROTOCOL', 'imap'),
            'authentication' => env('IMAP_AUTHENTICATION', 'password'),
        ],
    ],
    'options' => [
        'debug' => env('IMAP_DEBUG', false),
        'delimiter' => '/',
        'fetch' => 'FULL',
        'sequence' => 'UID',
        'fetch_body' => true,
        'fetch_flags' => true,
        'fetch_attachment' => true,
        'fetch_attachment_info' => true,
        'dispositions' => ['attachment', 'inline'],
        'strict' => false,
        'rfc822' => true,
        'uid' => true,
        'cache' => [
            'enabled' => env('IMAP_CACHE_ENABLED', true),
            'driver' => env('IMAP_CACHE_DRIVER', 'file'),
            'ttl' => env('IMAP_CACHE_TTL', 300),
        ],
    ],
]; 