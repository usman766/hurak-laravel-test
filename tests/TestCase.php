<?php

namespace Tests;

use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /**
     * Create an authenticated user and return the user instance.
     */
    protected function createAuthenticatedUser($attributes = [])
    {
        $user = \App\Models\User::factory()->create($attributes);
        $this->actingAs($user, 'sanctum');
        return $user;
    }

    /**
     * Create and authenticate as admin user.
     */
    protected function authenticateAsAdmin()
    {
        return $this->createAuthenticatedUser([
            'name' => 'Admin User',
            'email' => 'admin@test.com'
        ]);
    }
}
