<?php

return [
    'proxies' => array_values(array_filter(
        array_map('trim', explode(',', (string) env('TRUSTED_PROXY_ADDRESSES', ''))),
        fn (string $address) => $address !== '' && ! in_array($address, ['*', '**'], true),
    )),
];
