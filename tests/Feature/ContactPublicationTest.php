<?php

namespace Tests\Feature;

use App\Models\Administrator;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use App\Support\AppointmentIntegrationContent;
use App\Support\ContactInformationContent;
use App\Support\ContactPhoneSnapshot;
use App\Support\ContactPublication;
use App\Support\TebraPublication;
use App\Support\TebraSnapshot;
use Illuminate\Foundation\Testing\DatabaseMigrations;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Str;
use Illuminate\Testing\TestResponse;
use PDO;
use PDOException;
use Tests\TestCase;

class ContactPublicationTest extends TestCase
{
    use DatabaseMigrations;

    private const PHONE = '+12025550121';

    private const LABEL = '(202) 555-0121';

    private string $storage;

    protected function setUp(): void
    {
        parent::setUp();
        $this->storage = sys_get_temp_dir().'/falola-contact-'.Str::uuid();
        File::ensureDirectoryExists($this->storage.'/app/private');
        $this->app->useStoragePath($this->storage);
        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);

        $this->artisan('cms:initialize-contact-information')->assertSuccessful();
        $this->artisan('cms:initialize-appointment-integration')->assertSuccessful();
        $this->assertTrue(app(ContactPublication::class)->reconcile());
        $this->assertTrue(app(TebraPublication::class)->reconcile());
    }

    protected function tearDown(): void
    {
        parent::tearDown();

        File::deleteDirectory($this->storage);
    }

    public function test_publication_updates_every_existing_contact_surface_and_preserves_independent_tebra_drafts(): void
    {
        $this->login();
        $contact = $this->working();
        $tebra = CmsPage::query()->where('slug', AppointmentIntegrationContent::SLUG)->sole();
        $tebraContent = app(AppointmentIntegrationContent::class)->unpack($tebra->publishedRevision);
        $tebraContent['scheduling']['url'] = 'https://d2oe0ra32qx05a.cloudfront.net/?practiceKey=independent_draft';
        $draft = $this->putJson(route('admin.appointment-integration.draft'), ['content' => $tebraContent, 'version' => $tebra->publishedRevision->version()])->assertOk();
        $tebraFile = app(TebraSnapshot::class)->confirmed();

        $contact['content']['location']['street'] = '100 Example Road';
        $contact['content']['map']['confirmed_address'] = '100 Example Road Suite 114-A, Trussville, AL 35235';
        $this->publish($contact)->assertOk()->assertJsonPath('handoffConfirmed', true);
        $this->assertSame($tebraFile, app(TebraSnapshot::class)->confirmed());
        $this->assertSame($draft->json('version'), $tebra->fresh()->currentDraft->version());
        $this->assertSame([
            'state' => 'confirmed',
            'revision' => $this->page()->publishedRevision->id,
            'content' => ['number' => self::PHONE, 'label' => self::LABEL],
        ], app(ContactPhoneSnapshot::class)->confirmed());
        $this->assertSame(0600, fileperms($this->path()) & 0777);
        $this->get('/storage/contact-phone/publication.json')->assertForbidden()->assertDontSee(self::PHONE);

        foreach (['/', '/about', '/services', '/services/adhd', '/telepsychiatry', '/contact', '/appointments', '/patient-portal', '/office-fees-policies', '/patient-information'] as $path) {
            $this->get($path)->assertOk()->assertSee('tel:'.self::PHONE)->assertSee(self::LABEL)
                ->assertDontSee('tel:+16593466314')->assertDontSee('independent_draft');
        }
        $this->get('/office-fees-policies')->assertSee('call or text '.self::LABEL)->assertDontSee('(659)346 6314');
        $this->get('/contact')->assertSee('contact@example.test')->assertSee('100+Example+Road')->assertDontSee('3516+Vann+Road');
        $this->get('/')->assertSee('100+Example+Road')->assertSee('data-office-building-photo', false);
        $this->get('/appointments')->assertViewHas('iframeEnabled', true)->assertSee(':src="schedulerUrl"', false);
    }

    public function test_tebra_publication_keeps_a_private_contact_draft_and_the_confirmed_telephone(): void
    {
        $this->login();
        $contact = $this->working();
        $draft = $this->putJson(route('admin.contact-information.draft'), $contact)->assertOk();
        $before = File::get($this->path());
        $tebra = CmsPage::query()->where('slug', AppointmentIntegrationContent::SLUG)->sole();
        $content = app(AppointmentIntegrationContent::class)->unpack($tebra->publishedRevision);
        $content['scheduling']['url'] = 'https://d2oe0ra32qx05a.cloudfront.net/?practiceKey=tebra_only';
        $this->postJson(route('admin.appointment-integration.publish'), ['content' => $content, 'version' => $tebra->publishedRevision->version(), 'confirmed' => true])->assertOk();
        $this->assertSame($before, File::get($this->path()));
        $this->assertSame($draft->json('version'), $this->page()->currentDraft->version());
        $this->offline(function (): void {
            $this->get('/appointments')->assertOk()->assertSee('tebra_only')->assertSee('tel:+16593466314')->assertDontSee(self::PHONE);
        });
    }

    public function test_outage_matrix_keeps_only_independently_confirmed_patient_channels(): void
    {
        $this->login();
        $this->publish($this->working())->assertOk();

        $phone = app(ContactPhoneSnapshot::class);
        $tebra = app(TebraSnapshot::class);
        $this->offline(function (): void {
            foreach (['/contact', '/appointments', '/patient-portal'] as $path) {
                $this->get($path)->assertOk()->assertHeader('Cache-Control', 'no-store, private')->assertSee(self::LABEL)
                    ->assertDontSee('Example Road')->assertDontSee('Vann Road')->assertDontSee('contact@example.test')->assertDontSee('Fax:');
            }
        });
        $tebra->locked(fn () => $tebra->pending());
        $this->offline(function (): void {
            $this->get('/appointments')->assertOk()->assertSee('Online Scheduling Is Temporarily Unavailable')->assertSee(self::LABEL);
            $this->get('/patient-portal')->assertOk()->assertSee('Portal Link Temporarily Unavailable')->assertSee(self::LABEL);
        });

        $this->assertTrue(app(TebraPublication::class)->reconcile());
        $phone->locked(fn () => $phone->pending());
        $this->offline(function (): void {
            $this->get('/contact')->assertServiceUnavailable()->assertHeader('Retry-After', '60')->assertDontSee(self::LABEL);
            $this->get('/appointments')->assertOk()->assertViewHas('iframeEnabled', true)->assertDontSee(self::LABEL);
            $this->get('/patient-portal')->assertOk()->assertSee('Open Patient Portal')->assertDontSee(self::LABEL);
        });

        $tebra->locked(fn () => $tebra->pending());
        $this->offline(function (): void {
            foreach (['/contact', '/appointments', '/patient-portal'] as $path) {
                $this->get($path)->assertServiceUnavailable()->assertDontSee('tel:')->assertDontSee('mailto:')->assertDontSee('SQLSTATE');
            }
        });
        $this->assertTrue(app(ContactPublication::class)->reconcile());
        $this->assertNotNull($phone->confirmed());
        $this->assertNull($tebra->confirmed());
        $this->get('/contact')->assertOk()->assertSee(self::LABEL);
    }

    public function test_non_telephone_publication_keeps_the_confirmed_copy_continuously_available(): void
    {
        $this->login();
        $baseline = app(ContactPhoneSnapshot::class)->confirmed();
        $payload = $this->working();
        $payload['content']['contact']['phone'] = '+16593466314';
        $payload['content']['contact']['phone_label'] = '(659) 346-6314';

        CmsRevision::updating(function (CmsRevision $revision) use ($baseline): void {
            if ($revision->status === 'published' && $revision->isDirty('status')) {
                $this->assertSame($baseline, app(ContactPhoneSnapshot::class)->confirmed());
            }
        });
        $this->publish($payload)->assertOk()->assertJsonPath('handoffConfirmed', true);
        $after = app(ContactPhoneSnapshot::class)->confirmed();
        $this->assertSame($baseline['content'], $after['content']);
        $this->assertNotSame($baseline['revision'], $after['revision']);
    }

    public function test_stale_and_unconfirmed_address_publications_leave_the_confirmed_copy_intact(): void
    {
        $this->login();
        $baseline = File::get($this->path());
        $payload = $this->working();
        $newAddress = $payload;
        $newAddress['content']['location']['street'] = '100 Example Road';
        $newAddress['content']['map']['show_map'] = false;
        $newAddress['content']['map']['show_directions'] = false;
        $this->publish($newAddress)->assertUnprocessable()->assertJsonValidationErrors('content.map.confirmed_address');
        $this->putJson(route('admin.contact-information.draft'), $payload)->assertOk();
        $this->publish($payload)->assertConflict();
        $this->assertSame($baseline, File::get($this->path()));
    }

    public function test_storage_write_failure_before_commit_prevents_a_telephone_replacement(): void
    {
        $this->login();
        $revision = $this->page()->publishedRevision->id;
        $directory = dirname($this->path());
        chmod($directory, 0500);
        try {
            $this->publish($this->working())->assertServiceUnavailable()->assertDontSee($directory);
        } finally {
            chmod($directory, 0700);
        }
        $this->assertSame($revision, $this->page()->publishedRevision->id);
        $this->assertSame($revision, app(ContactPhoneSnapshot::class)->confirmed()['revision']);
    }

    public function test_post_commit_storage_failure_leaves_pending_until_healthy_reconciliation(): void
    {
        $this->login();
        $directory = dirname($this->path());
        CmsRevision::updating(static function (CmsRevision $revision) use ($directory): void {
            if ($revision->status === 'published' && $revision->isDirty('status')) {
                chmod($directory, 0500);
            }
        });
        try {
            $this->publish($this->working())->assertAccepted()->assertJsonPath('handoffConfirmed', false);
            $this->assertNull(app(ContactPhoneSnapshot::class)->confirmed());
            $this->offline(fn () => $this->get('/contact')->assertServiceUnavailable()->assertDontSee('tel:'));
        } finally {
            chmod($directory, 0700);
        }

        $this->get('/contact')->assertOk()->assertSee(self::LABEL);
        $this->offline(fn () => $this->get('/contact')->assertOk()->assertSee(self::LABEL)->assertDontSee('(659) 346-6314'));
    }

    public function test_database_commit_failure_leaves_pending_then_reconciles_the_still_published_number(): void
    {
        $this->login();
        $connection = DB::connection();
        $pdo = $connection->getPdo();
        $failingPdo = $this->getMockBuilder(PDO::class)->disableOriginalConstructor()
            ->onlyMethods(['prepare', 'exec', 'getAttribute', 'lastInsertId', 'beginTransaction', 'inTransaction', 'rollBack', 'commit'])->getMock();
        foreach (['prepare', 'exec', 'getAttribute', 'lastInsertId', 'beginTransaction', 'inTransaction', 'rollBack'] as $method) {
            $failingPdo->method($method)->willReturnCallback($pdo->{$method}(...));
        }
        $failingPdo->expects($this->once())->method('commit')->willReturnCallback(static function () use ($pdo): never {
            $pdo->rollBack();
            throw new PDOException('Injected database commit failure.');
        });
        $connection->setPdo($failingPdo);

        try {
            $this->publish($this->working())->assertServiceUnavailable()->assertDontSee('Injected database commit failure');
        } finally {
            $connection->setPdo($pdo);
        }

        $this->assertNull(app(ContactPhoneSnapshot::class)->confirmed());
        $this->offline(fn () => $this->get('/contact')->assertServiceUnavailable()->assertDontSee('tel:'));
        $this->get('/contact')->assertOk()->assertSee('(659) 346-6314')->assertDontSee(self::LABEL);
        $this->offline(fn () => $this->get('/contact')->assertOk()->assertSee('tel:+16593466314'));
    }

    public function test_missing_tampered_invalid_and_wrong_key_files_are_rejected_and_can_recover(): void
    {
        $snapshot = app(ContactPhoneSnapshot::class);
        $original = File::get($this->path());
        $key = config('app.key');
        $data = json_decode(json_decode($original, true)['payload'], true);
        $data['content']['email'] = 'example@example.test';
        $payload = json_encode($data);
        $signed = json_encode(['payload' => $payload, 'signature' => hash_hmac('sha256', "falola:contact-phone-publication:v1\n".$payload, $key)]);

        foreach ([null, '{broken json', str_replace('346-6314', '346-6315', $original), $signed] as $damaged) {
            $damaged === null ? File::delete($this->path()) : File::put($this->path(), $damaged);
            $this->offline(fn () => $this->get('/contact')->assertServiceUnavailable()->assertDontSee('tel:'));
            $this->get('/contact')->assertOk()->assertSee('(659) 346-6314');
            $this->assertNotNull($snapshot->confirmed());
        }

        config(['app.key' => 'base64:'.base64_encode(random_bytes(32))]);
        $this->offline(fn () => $this->get('/contact')->assertServiceUnavailable()->assertDontSee('tel:'));
        $this->get('/contact')->assertOk()->assertSee('(659) 346-6314');
        $this->assertNotNull($snapshot->confirmed());
    }

    private function login(): void
    {
        $owner = Administrator::factory()->owner()->create();
        $this->actingAs($owner, 'admin')->withSession(['admin.session_version' => $owner->session_version]);
    }

    private function page(): CmsPage
    {
        return CmsPage::query()->where('slug', ContactInformationContent::SLUG)->sole();
    }

    private function working(): array
    {
        $revision = $this->page()->publishedRevision;
        $content = app(ContactInformationContent::class)->unpack($revision);
        $content['contact']['phone'] = self::PHONE;
        $content['contact']['phone_label'] = self::LABEL;
        $content['contact']['email'] = 'contact@example.test';

        return ['content' => $content, 'version' => $revision->version()];
    }

    private function publish(array $payload): TestResponse
    {
        return $this->postJson(route('admin.contact-information.publish'), $payload + ['confirmed' => true]);
    }

    private function path(): string
    {
        return $this->storage.'/app/private/contact-phone/publication.json';
    }

    private function offline(callable $callback): void
    {
        $connection = DB::getDefaultConnection();
        config(['database.connections.contact_offline' => ['driver' => 'sqlite', 'database' => $this->storage.'/offline.sqlite']]);
        DB::setDefaultConnection('contact_offline');
        try {
            $callback();
        } finally {
            DB::setDefaultConnection($connection);
        }
    }
}
