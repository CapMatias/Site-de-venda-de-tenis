<?php

// The storefront only calls auth/profile routes; admin and tooling routes stay out of the public HTML.
return [
    'except' => ['admin.*', 'horizon.*', 'sanctum.*', 'ignition.*', 'storage.*'],
];
