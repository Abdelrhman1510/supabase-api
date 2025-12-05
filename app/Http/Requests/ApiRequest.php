<?php

namespace App\Http\Requests;

use Illuminate\Http\Request;

/**
 * Custom API Request class with Supabase authentication properties
 *
 * @property string $supabaseUserId The authenticated user's ID from JWT sub claim
 * @property object $supabaseUser The full decoded JWT user object
 */
class ApiRequest extends Request
{
    /**
     * Supabase authenticated user ID (from JWT 'sub' claim)
     */
    public string $supabaseUserId;

    /**
     * Full decoded Supabase user object from JWT
     */
    public object $supabaseUser;
}
