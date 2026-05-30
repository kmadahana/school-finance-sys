<?php

return [

    /*
     * How many users may hold a given role at once. A role NOT listed here is
     * unlimited (e.g. admin). Enforced in the backend when assigning roles —
     * see App\Livewire admin user management.
     */
    'limits' => [
        'principal' => 1,
        'deputy_principal' => 2,
        'bursar' => 2,
    ],

];
