<?php

return [

    /*
    |--------------------------------------------------------------------------
    | Cloudinary
    |--------------------------------------------------------------------------
    |
    | All photos (avatars, vehicle photos, documents, maintenance, chat) and
    | voice notes are uploaded here. Leave the credentials empty to fall back
    | to the local "public" disk instead - see App\Services\MediaStorage.
    |
    */

    'cloud_name' => env('CLOUDINARY_CLOUD_NAME'),

    'api_key' => env('CLOUDINARY_API_KEY'),

    'api_secret' => env('CLOUDINARY_API_SECRET'),

    // Everything is uploaded under this folder so the account stays tidy.
    'folder' => env('CLOUDINARY_FOLDER', 'dormpay'),

];
