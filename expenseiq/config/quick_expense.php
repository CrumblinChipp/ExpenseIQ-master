<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Quick expense: "what for?" buttons
    |--------------------------------------------------------------------------
    |
    | After picking a category in the Quick expense keypad, these buttons appear.
    | The picked one becomes the expense title (e.g. "Lunch"); with none picked
    | the title is the category name.
    |
    | Keys must match the category_name exactly. Categories that are not listed
    | here (including ones users create themselves) just show no extra buttons.
    |
    */

    'contexts' => [
        'Food & Drinks'  => ['Breakfast', 'Lunch', 'Dinner', 'Snack', 'Coffee'],
        'Grocery'        => ['Supermarket', 'Market', 'Convenience store'],
        'Transportation' => ['Grab', 'Taxi', 'Jeep', 'Tricycle', 'Bus', 'MRT/LRT'],
        'Housing'        => ['Rent', 'Electricity', 'Water', 'Internet'],
        'Health'         => ['Medicine', 'Doctor', 'Gym'],
        'Entertainment'  => ['Movie', 'Games', 'Streaming', 'Going out'],
    ],

];