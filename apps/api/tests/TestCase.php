<?php

namespace Tests;

use App\Models\User;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    /** A panel user holding one of the roles in App\Support\Access. */
    protected function userWithRole(string $role, array $attributes = []): User
    {
        $user = User::create([
            'name' => $role.' User',
            'email' => strtolower(str_replace(' ', '-', $role)).'-'.uniqid().'@example.test',
            'password' => 'a-long-test-password',
            'is_active' => true,
            ...$attributes,
        ]);

        return $user->assignRole($role);
    }

    //
}
