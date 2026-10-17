<?php

namespace Tests;

use Illuminate\Contracts\Auth\Authenticatable as UserContract;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use RuntimeException;

abstract class TestCase extends BaseTestCase
{
    /**
     * Tests wipe and rebuild their database. Refuse to start unless it is clearly a
     * test database, so a stale config cache can never point them at real data.
     */
    protected function setUpTraits()
    {
        $database = (string) config('database.connections.' . config('database.default') . '.database');

        if ($database !== ':memory:' && ! str_ends_with($database, '_test')) {
            throw new RuntimeException(
                "Refusing to run tests against the database [{$database}]. " .
                'Tests must use a database whose name ends in "_test" (see phpunit.xml). ' .
                'Run "php artisan config:clear" if the configuration is cached.'
            );
        }

        return parent::setUpTraits();
    }

    /**
     * A real sign-in stores the new account's password fingerprint in the session; actingAs() does
     * not. Forget the previous account's fingerprint so a test that switches accounts is not signed
     * out by AuthenticateSession, the middleware that signs out other devices after a password change.
     */
    public function actingAs(UserContract $user, $guard = null)
    {
        $this->app['session.store']->forget('password_hash_'.($guard ?? config('auth.defaults.guard')));

        return parent::actingAs($user, $guard);
    }
}
