<?php

namespace App\Console\Commands;

use App\Support\AdministratorAccounts;
use App\Support\AdminResetDelivery;
use App\Support\CmsInitializers;
use App\Support\ProvisionProductionOwner;
use App\Support\ReleaseFailure;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Sleep;
use Illuminate\Support\Str;
use PDO;
use Throwable;

class PrepareProductionRelease extends Command
{
    protected $signature = 'release:prepare';

    protected $description = 'Prepare the database, CMS and first Owner before starting the production web server';

    public function handle(CmsInitializers $cms, ProvisionProductionOwner $owner, AdministratorAccounts $accounts, AdminResetDelivery $delivery): int
    {
        $stage = 'runtime validation';

        try {
            $this->validateRuntime();

            $stage = 'waiting for MySQL';
            $this->info('Release: checking MySQL connectivity.');
            $connection = $this->connect();
            $connection->setReconnector(fn () => throw new ReleaseFailure('The locked MySQL connection was lost. Check the database and redeploy.'));

            $stage = 'acquiring the MySQL release lock';
            $pdo = $connection->getPdo();
            $lock = 'falola:release:'.substr(hash('sha256', $connection->getDatabaseName()), 0, 48);
            $query = $pdo->prepare('SELECT GET_LOCK(?, 90)');
            $query->execute([$lock]);

            if ((int) $query->fetchColumn() !== 1) {
                throw new ReleaseFailure('The MySQL release lock could not be acquired. Wait for the other deployment to finish and redeploy.');
            }

            try {
                $stage = 'applying forward migrations';
                $this->info('Release: applying pending migrations.');
                if ($this->callSilently('migrate', ['--database' => $connection->getName(), '--force' => true, '--no-interaction' => true]) !== self::SUCCESS) {
                    throw new ReleaseFailure('Migrations failed. Check MySQL schema permissions and the last pending migration before redeploying.');
                }

                $stage = 'initializing CMS modules';
                $initialized = $cms->initializeMissing();
                $this->info($initialized === [] ? 'Release: CMS history is already initialized.' : 'Release: initialized '.implode(', ', $initialized).'.');

                $stage = 'verifying Owner access';
                $provisioned = $owner->ensureReady($accounts, $delivery);
                $this->info($provisioned ? 'Release: SMTP accepted the first Owner activation email.' : 'Release: an active Owner already exists.');

                $stage = 'checking database readiness';
                $pdo->query('SELECT 1')->closeCursor();
            } finally {
                $query = $pdo->prepare('SELECT RELEASE_LOCK(?)');
                $query->execute([$lock]);
                if ((int) $query->fetchColumn() !== 1) {
                    throw new ReleaseFailure('The MySQL release lock was lost. Check the database connection and redeploy.');
                }
            }
        } catch (ReleaseFailure $exception) {
            $this->error("Release failed while {$stage}. ".$exception->getMessage());

            return self::FAILURE;
        } catch (Throwable) {
            $this->error("Release failed while {$stage}. Check the deployment configuration and prerequisites for this step.");

            return self::FAILURE;
        }

        $this->info('Release: ready to start Apache.');

        return self::SUCCESS;
    }

    private function validateRuntime(): void
    {
        if (! app()->isProduction() || config('app.debug') !== false || config('session.secure') !== true) {
            throw new ReleaseFailure('Set APP_ENV=production, APP_DEBUG=false and SESSION_SECURE_COOKIE=true.');
        }

        $url = config('app.url');
        $parts = is_string($url) ? parse_url($url) : false;
        if (! $parts || ($parts['scheme'] ?? null) !== 'https' || ! filter_var($url, FILTER_VALIDATE_URL)
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['query']) || isset($parts['fragment'])) {
            throw new ReleaseFailure('Set APP_URL to the public HTTPS address.');
        }

        try {
            app('encrypter');
        } catch (Throwable) {
            throw new ReleaseFailure('Set a valid APP_KEY in Easypanel and keep it across releases.');
        }

        if (config('database.default') !== 'mysql' || ! extension_loaded('pdo_mysql')) {
            throw new ReleaseFailure('Set DB_CONNECTION=mysql and use the PHP image with PDO MySQL.');
        }

        if (! extension_loaded('gd') || ! function_exists('imagejpeg') || ! function_exists('imagepng') || ! function_exists('imagewebp')) {
            throw new ReleaseFailure('GD must support JPEG, PNG and WebP. Rebuild the production image.');
        }

        if (config('cms.media_disk') !== 'local') {
            throw new ReleaseFailure('Set CMS_MEDIA_DISK=local for the Easypanel private media volume.');
        }

        foreach ([storage_path('framework/cache/data'), storage_path('framework/sessions'), storage_path('framework/views'), storage_path('logs'), app()->bootstrapPath('cache')] as $path) {
            if (! is_dir($path) || ! is_writable($path)) {
                throw new ReleaseFailure('Laravel runtime directories must be writable by the web server user. Check storage and bootstrap/cache.');
            }
        }

        $disk = Storage::disk('local');
        $probe = '.release-'.Str::uuid();

        try {
            if (! $disk->put($probe, $probe, 'private') || $disk->get($probe) !== $probe || ! $disk->delete($probe)) {
                throw new ReleaseFailure('The private media disk must allow writing, reading and deleting files.');
            }
        } catch (Throwable) {
            throw new ReleaseFailure('Check the permissions and free space of the private media volume.');
        }

        $manifestPath = public_path('build/manifest.json');
        if (! is_readable($manifestPath) || ! is_readable(public_path('build/fonts-manifest.json')) || is_file(public_path('hot'))) {
            throw new ReleaseFailure('Production Vite assets are missing or a development hot file is present. Rebuild the image.');
        }

        $manifest = json_decode(file_get_contents($manifestPath), true);
        foreach (['resources/css/app.css', 'resources/js/app.js', 'resources/css/admin.css', 'resources/js/admin.js'] as $entry) {
            $asset = $manifest[$entry]['file'] ?? null;
            if (! is_string($asset) || ! is_readable(public_path('build/'.$asset))) {
                throw new ReleaseFailure('The public and administration Vite entry points must be included in the image.');
            }
        }
    }

    private function connect(): Connection
    {
        $options = config('database.connections.mysql.options') ?? [];
        config(['database.connections.mysql.options' => [PDO::ATTR_TIMEOUT => 3] + $options]);

        for ($attempt = 1; $attempt <= 8; $attempt++) {
            try {
                $connection = DB::connection('mysql');
                $connection->getPdo()->query('SELECT 1')->closeCursor();

                return $connection;
            } catch (Throwable) {
                DB::purge('mysql');

                if ($attempt < 8) {
                    Sleep::for(2)->seconds();
                }
            }
        }

        throw new ReleaseFailure('MySQL is unavailable. Check the internal Easypanel host, port, database name and credentials.');
    }
}
