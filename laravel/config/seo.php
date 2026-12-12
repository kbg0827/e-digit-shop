<?php

return [
    'agent_profiles' => env('EDIGIT_AGENT_PROFILES_JSON', '[]'),
    'agent_lastmod' => env('EDIGIT_AGENT_LASTMOD_JSON', '{}'),
    'site_url' => env('SITE_URL', env('APP_URL', 'http://localhost')),
    'default_description' => env('SEO_DEFAULT_DESCRIPTION', 'Produits BZZWORLD, formations digitales, ebooks et consultations : découvrez les offres E-Digit Shop et les tarifs selon votre pays.'),
    'indexnow_enabled' => env('INDEXNOW_ENABLED', false),
    'indexnow_key' => '8f7ac89f8acd92a59600398ea00276a09b86b6383b29774635d4910cce5255e3',
];
