<?php

namespace App\Broadcasting;

use App\Models\User;

class Product
{
    /**
     * Create a new channel instance.
     */
    public function __construct()
    {
        //
    }

    /**
     * Authenticate the user's access to the channel.
     */
    public function join(User $user): array|bool
    {
        return true; // everyone's access
    }
}
