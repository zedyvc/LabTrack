<?php

namespace Tests;

use App\Models\User;
use App\Support\Permissions;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;

abstract class TestCase extends BaseTestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Permissions::seedDefaults();
    }

    protected function admin(): User
    {
        return User::factory()->admin()->create();
    }

    protected function custodian(): User
    {
        return User::factory()->custodian()->create();
    }

    protected function reporter(string $type = 'student'): User
    {
        return User::factory()->reporter($type)->create();
    }
}
