<?php

namespace Tests\Feature;

use App\Providers\AppServiceProvider;
use App\Support\ProductionDatabase;
use App\Support\ReleaseFailure;
use Illuminate\Cache\RateLimiter;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Route;
use PDOException;
use PHPUnit\Framework\Attributes\TestWith;
use Tests\TestCase;

class ApplicationReadinessTest extends TestCase
{
    #[TestWith(['production', 'array', 'database'])]
    #[TestWith(['production', 'file', 'file'])]
    #[TestWith(['local', 'cookie', 'cookie'])]
    public function test_session_storage_uses_the_production_policy_only_when_required(string $environment, string $configured, string $expected): void
    {
        $this->app->instance('env', $environment);
        config(['session.driver' => $configured]);

        (new AppServiceProvider($this->app))->register();

        $this->assertSame($expected, $this->app['session']->getDefaultDriver());
    }

    public function test_missing_production_database_selection_keeps_readiness_and_admin_closed(): void
    {
        $this->app->instance('env', 'production');
        $this->assertFalse($this->app->resolved(RateLimiter::class));
        config(['database.default' => null, 'app.debug' => false, 'cache.default' => 'database', 'session.driver' => 'database']);

        $this->get('/live')->assertOk()->assertExactJson(['status' => 'live']);
        $this->get('/up')->assertServiceUnavailable()->assertExactJson(['status' => 'unavailable']);
        $this->get('/admin/login')->assertServiceUnavailable();
        $this->get('/')->assertServiceUnavailable();
    }

    public function test_missing_individual_mysql_settings_are_named_without_printing_configured_values(): void
    {
        $this->configureMysql([
            'host' => null,
            'port' => null,
            'database' => 'private-database-name',
            'password' => null,
        ]);

        $this->expectException(ReleaseFailure::class);
        $this->expectExceptionMessageMatches('/^Set DB_HOST, DB_PORT, DB_PASSWORD in Easypanel\.$/');

        app(ProductionDatabase::class)->connection();
    }

    public function test_a_database_url_cannot_override_explicit_mysql_configuration(): void
    {
        $this->configureMysql(['url' => 'sqlite://localhost/%3Amemory%3A']);

        $this->get('/up')->assertServiceUnavailable()->assertExactJson(['status' => 'unavailable']);
        $this->get('/live')->assertOk();
        $this->expectException(ReleaseFailure::class);
        $this->expectExceptionMessage('Remove DB_URL in Easypanel.');

        app(ProductionDatabase::class)->connection();
    }

    public function test_effective_sqlite_driver_is_rejected_even_if_connection_is_named_mysql(): void
    {
        $this->configureMysql(['driver' => 'sqlite', 'database' => ':memory:']);

        $this->get('/up')->assertServiceUnavailable();
        $this->get('/admin/login')->assertServiceUnavailable();
        $this->expectException(ReleaseFailure::class);
        $this->expectExceptionMessage('The effective production database driver must be MySQL.');

        app(ProductionDatabase::class)->connection();
    }

    public function test_database_session_and_cache_connections_cannot_select_a_different_driver_in_production(): void
    {
        $this->configureMysql(['driver' => 'mysql']);
        config(['session.connection' => 'sqlite']);

        $this->expectException(ReleaseFailure::class);
        $this->expectExceptionMessage('Set SESSION_CONNECTION to mysql or leave it unset.');

        app(ProductionDatabase::class)->connection();
    }

    public function test_production_database_failures_keep_bindings_and_driver_details_out_of_logs_and_responses(): void
    {
        $this->configureMysql([]);
        Log::spy();
        Route::get('/test-contact-db-error', function (): never {
            throw new QueryException('private-connection-fixture', 'select ?', ['private-binding-fixture'], new PDOException('private-driver-detail-fixture'));
        })->name('admin.contact-information.test-error');

        $this->getJson('/test-contact-db-error')->assertServiceUnavailable()
            ->assertDontSee('private-connection-fixture')->assertDontSee('private-binding-fixture')->assertDontSee('private-driver-detail-fixture');
        Log::shouldHaveReceived('error', ['Database operation failed.', ['route' => 'admin.contact-information.test-error']])->once();
        Log::shouldHaveReceived('error')->once();
    }

    /** @param array<string, mixed> $overrides */
    private function configureMysql(array $overrides): void
    {
        $this->app->instance('env', 'production');
        config([
            'app.debug' => false,
            'database.default' => 'mysql',
            'database.connections.mysql' => array_replace([
                'driver' => 'mysql',
                'host' => '127.0.0.1',
                'port' => 3306,
                'database' => 'falola',
                'username' => 'falola',
                'password' => 'local-test-value',
            ], $overrides),
        ]);
        DB::purge('mysql');
    }
}
