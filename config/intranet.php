<?php

return [

    /*
    | Only Google accounts on this Workspace domain can sign in.
    */
    'google_domain' => env('INTRANET_GOOGLE_DOMAIN', 'cranleigh.org'),

    /*
    | New users whose email matches this regular expression get the "pupil" role on first
    | sign-in; everyone else gets "staff". A super admin can change either afterwards.
    | Leave empty to treat everyone as staff. Example: '/^\d{2}[a-z]+@cranleigh\.org$/'
    */
    'pupil_email_pattern' => env('INTRANET_PUPIL_EMAIL_PATTERN'),

];
