<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Public site identity
    |--------------------------------------------------------------------------
    |
    | Canonical URLs, the sitemap, llms.txt and structured data all use this
    | address, whatever host or APP_URL the request came in on.
    |
    */

    'url' => rtrim((string) env('SEO_URL', 'https://khordquiz.com'), '/'),

    'name' => 'KhordQuiz',

    'description' => 'KhordQuiz is an ear-training app that helps musicians recognize notes, intervals, chords, melodies, scales and progressions by ear through interactive audio quizzes.',

    'email' => 'admin@khordquiz.com',

    // Named as the operator in the Terms of Service and Privacy Policy.
    'operator' => 'KingsleyKhordpiano, LLC',

    'logo' => ['path' => '/images/logo-mark.png', 'width' => 287, 'height' => 192],

    'share_image' => [
        'path' => '/images/og-image.png',
        'width' => 1200,
        'height' => 630,
        'alt' => 'KhordQuiz – chord quizzes and online ear training',
    ],

    /*
    |--------------------------------------------------------------------------
    | Official profiles
    |--------------------------------------------------------------------------
    |
    | Full URLs of KhordQuiz's own social and app store pages, used for the
    | schema.org "sameAs" property. Only add profiles KhordQuiz controls; the
    | property is left out while this is empty.
    |
    */

    'same_as' => [],

    /*
    |--------------------------------------------------------------------------
    | Content Signals
    |--------------------------------------------------------------------------
    |
    | The site's stated preference for how crawlers may use its content, e.g.
    | "search=yes, ai-input=yes, ai-train=no". Nothing is published while this
    | is null. When it is set, public pages send it as a Content-Signal header,
    | and public/robots.txt must carry the same line under "User-agent: *".
    |
    */

    'content_signal' => null,

];
