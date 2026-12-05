<?php

namespace App\Console\Commands;

use App\Support\CmsInitializers;
use App\Support\ContactPublication;
use App\Support\InitialOwnerRegistration;
use App\Support\ProductionDatabase;
use App\Support\ProductionReadiness;
use App\Support\ReleaseFailure;
use App\Support\TebraPublication;
use Illuminate\Console\Command;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Sleep;
use Throwable;

class PrepareProductionRelease extends Command
{
    protected $signature = 'release:prepare';

    protected $description = 'Prepare the database, CMS and initial Owner registration before starting the web server';

    public function handle(
        CmsInitializers $cms,
        InitialOwnerRegistration $registration,
        ProductionDatabase $database,
        ProductionReadiness $readiness,
        TebraPublication $tebra,
        ContactPublication $contact,
    ): int {
        $stage = 'runtime validation';

        try {
            $readiness->validateRuntime();

            $stage = 'validating MySQL configuration';
            $database->connection();

            $stage = 'checking private media storage';
            $readiness->verifyStorage(probeWrites: true);

            $stage = 'waiting for MySQL';
            $this->info('Release: checking MySQL connectivity.');
            $connection = $this->connect($database);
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

                $stage = 'checking the migrated database schema';
                $readiness->verifySchema($connection);

                $stage = 'initializing CMS modules';
                $initialized = $cms->initializeMissing();
                $this->info($initialized === [] ? 'Release: CMS history is already initialized.' : 'Release: initialized '.implode(', ', $initialized).'.');

                $stage = 'confirming published Tebra settings';
                if (! $tebra->reconcile()) {
                    throw new ReleaseFailure('The approved Tebra settings could not be confirmed.');
                }

                $stage = 'confirming the published practice telephone';
                if (! $contact->reconcile()) {
                    throw new ReleaseFailure('The published practice telephone could not be confirmed.');
                }

                $stage = 'initializing Owner registration';
                $this->info('Release: '.$registration->initialize());

                $stage = 'checking application readiness';
                $readiness->verifyInitialized($cms);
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

    private function connect(ProductionDatabase $database): Connection
    {
        for ($attempt = 1; $attempt <= 8; $attempt++) {
            try {
                $connection = $database->connection();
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
