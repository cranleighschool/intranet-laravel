<?php

return [

    /*
    | Only Google accounts on this Workspace domain can sign in.
    */
    'google_domain' => env('INTRANET_GOOGLE_DOMAIN', 'cranleigh.org'),

    /*
    | The GitHub release that's live, e.g. v1.2.3, shown at the bottom right of the footer. intranet-deploy puts
    | each release in a folder named after its tag, so it's read from that folder's name. It's null anywhere
    | else, such as locally, and then the footer shows nothing.
    */
    'release' => preg_match('/^v\d+\.\d+\.\d+$/', basename(base_path())) === 1 ? basename(base_path()) : null,

    'github_repository' => 'cranleighschool/intranet-laravel',

];
