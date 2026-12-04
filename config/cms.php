<?php

return [
    'media_disk' => env('CMS_MEDIA_DISK', 'local'),
    'initializers' => [
        'home' => 'cms:initialize-homepage',
        'about' => 'cms:initialize-about',
        'services' => 'cms:initialize-services',
    ],
];
