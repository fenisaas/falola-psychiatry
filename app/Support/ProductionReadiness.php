<?php

namespace App\Support;

use App\Models\CmsPage;
use Illuminate\Database\Connection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use PDO;
use Throwable;

final class ProductionReadiness
{
    public function validateRuntime(): void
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

        if (! extension_loaded('gd') || ! function_exists('imagejpeg') || ! function_exists('imagepng') || ! function_exists('imagewebp')) {
            throw new ReleaseFailure('GD must support JPEG, PNG and WebP. Rebuild the production image.');
        }

        foreach ([storage_path('framework/cache/data'), storage_path('framework/sessions'), storage_path('framework/views'), storage_path('logs'), app()->bootstrapPath('cache')] as $path) {
            if (! is_dir($path) || ! is_writable($path)) {
                throw new ReleaseFailure('Laravel runtime directories must be writable by the web server user. Check storage and bootstrap/cache.');
            }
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

    public function verifyStorage(bool $probeWrites = false): void
    {
        $root = storage_path('app/private');
        if (config('cms.media_disk') !== 'local' || config('filesystems.disks.local.driver') !== 'local' || config('filesystems.disks.local.root') !== $root) {
            throw new ReleaseFailure('Set CMS_MEDIA_DISK=local and use the private Easypanel media path.');
        }

        clearstatcache(true, $root);
        if (! is_dir($root) || ! is_readable($root) || ! is_writable($root)) {
            throw new ReleaseFailure('The private media volume must be readable and writable by the web server user.');
        }

        if (! $probeWrites) {
            return;
        }

        $disk = Storage::disk('local');
        $probe = '.release-'.Str::uuid();

        try {
            if (! $disk->put($probe, $probe, 'private')) {
                throw new ReleaseFailure('The private media probe could not be written.');
            }

            try {
                $readable = $disk->get($probe) === $probe;
            } finally {
                $deleted = $disk->delete($probe);
            }

            if (! $readable || ! $deleted) {
                throw new ReleaseFailure('The private media probe could not be read and removed.');
            }
        } catch (Throwable) {
            throw new ReleaseFailure('Check the permissions and free space of the private media volume.');
        }
    }

    public function verifySchema(Connection $connection): void
    {
        if ($connection->getPdo()->getAttribute(PDO::ATTR_DRIVER_NAME) !== 'mysql') {
            throw new ReleaseFailure('The connected production PDO driver must be MySQL.');
        }

        $tables = [
            config('database.migrations.table') => ['migration', 'batch'],
            'administrators' => ['id', 'name', 'email', 'password', 'role', 'active', 'session_version', 'must_change_password', 'two_factor_secret', 'two_factor_recovery_codes', 'two_factor_last_step', 'remember_token', 'created_at', 'updated_at'],
            'administrator_account_lock' => ['id', 'initial_owner_established_at'],
            'initial_owner_authorizations' => ['id', 'token_hash', 'email', 'activated_at', 'expires_at', 'consumed_at', 'invalidated_at'],
            'administrator_password_reset_tokens' => ['email', 'token', 'created_at'],
            'admin_activities' => ['id', 'administrator_id', 'actor_name', 'subject', 'action', 'publication_status', 'is_content', 'created_at'],
            'cms_pages' => ['id', 'slug', 'title', 'layout', 'created_at', 'updated_at'],
            'cms_revisions' => ['id', 'cms_page_id', 'number', 'status', 'sections', 'created_by', 'published_by', 'restored_from_id', 'published_at', 'created_at', 'updated_at'],
            'cms_media' => ['id', 'disk', 'path', 'mime_type', 'alt_text', 'uploaded_by', 'original_name', 'width', 'height', 'byte_size', 'created_at', 'updated_at'],
            'cms_revision_media' => ['cms_revision_id', 'cms_media_id'],
            'cms_media_deletions' => ['media_id', 'disk', 'path', 'name', 'requested_at'],
            'appointment_integration_verifications' => ['cms_revision_id', 'administrator_id', 'actor_name', 'fingerprint', 'type', 'result', 'created_at'],
        ];

        if (config('session.driver') === 'database') {
            $tables[config('session.table')] = ['id', 'user_id', 'ip_address', 'user_agent', 'payload', 'last_activity'];
        }

        if (config('cache.default') === 'database') {
            $tables[config('cache.stores.database.table')] = ['key', 'value', 'expiration'];
            $tables[config('cache.stores.database.lock_table') ?? 'cache_locks'] = ['key', 'owner', 'expiration'];
        }

        foreach ($tables as $table => $columns) {
            try {
                $connection->table($table)->limit(1)->get($columns);
            } catch (Throwable) {
                throw new ReleaseFailure('The required database schema is incomplete or unreadable. Check migrations and database permissions.');
            }
        }

        if (! $connection->table('administrator_account_lock')->where('id', 1)->exists()) {
            throw new ReleaseFailure('The administrator account lock is missing. Check the administrator migration.');
        }
    }

    public function verifyInitialized(CmsInitializers $cms): void
    {
        $cms->verifyInitialized();

        if (! CmsPage::query()->where('slug', WebsiteSettingsContent::SLUG)->has('publishedRevision')->exists()) {
            throw new ReleaseFailure('The Website Settings module requires a published revision.');
        }

    }
}
