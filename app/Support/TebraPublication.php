<?php

namespace App\Support;

use App\Models\Administrator;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use Illuminate\Database\SQLiteDatabaseDoesNotExistException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use PDOException;

final class TebraPublication
{
    private const REQUEST_KEY = 'confirmed-tebra-configuration';

    public function __construct(
        private readonly TebraSnapshot $snapshot,
        private readonly AppointmentIntegrationContent $content,
        private readonly AppointmentIntegrationConfiguration $configuration,
    ) {}

    /** @return array{revision: CmsRevision, confirmed: bool} */
    public function publish(CmsPage $page, Administrator $actor, array $content, string $version): array
    {
        Gate::forUser($actor)->authorize('publish-website-content');
        $content = $this->configuration->validate($content, publishing: true);

        if ($page->slug !== AppointmentIntegrationContent::SLUG || DB::connection()->transactionLevel() !== 0) {
            throw new ReleaseFailure('Tebra publication requires its own transaction.');
        }

        $result = $this->snapshot->locked(function () use ($page, $actor, $content, $version): array {
            $revision = app(CmsRevisions::class)->publishChanges(
                $page, $actor, $this->content->pack($content), $version,
                beforePublish: fn () => $this->snapshot->pending(),
            );

            try {
                $this->snapshot->confirm($revision->id, $content);
            } catch (ReleaseFailure) {
                return ['revision' => $revision, 'confirmed' => false];
            }

            return ['revision' => $revision, 'confirmed' => true];
        });

        if ($result === null) {
            throw ValidationException::withMessages(['version' => 'Another Tebra publication is in progress. Try again.'])->status(409);
        }

        return $result;
    }

    public function reconcile(bool $wait = true): bool
    {
        if (DB::connection()->transactionLevel() !== 0) {
            return false;
        }

        return $this->snapshot->locked(function (): bool {
            $revision = $this->content->published();
            if ($revision === null) {
                $this->snapshot->pending();

                return false;
            }

            try {
                $content = $this->configuration->validate($this->content->unpack($revision), publishing: true);
            } catch (ValidationException) {
                $this->snapshot->pending();

                return false;
            }
            if ($this->snapshot->confirmed() !== ['state' => 'confirmed', 'revision' => $revision->id, 'content' => $content]) {
                $this->snapshot->confirm($revision->id, $content);
            }

            return true;
        }, wait: $wait) === true;
    }

    /** A null result permits the deployment defaults only on an uninitialized local site. */
    public function current(): ?array
    {
        $attributes = request()->attributes;
        if ($attributes->has(self::REQUEST_KEY)) {
            return $attributes->get(self::REQUEST_KEY);
        }

        $content = $this->resolve();
        $attributes->set(self::REQUEST_KEY, $content);

        return $content;
    }

    private function resolve(): ?array
    {
        try {
            if (! app()->isProduction() && ! Schema::hasTable('cms_pages')) {
                return $this->snapshot->hasHandoff() ? [] : null;
            }

            $revision = $this->content->published();
            if ($revision === null) {
                if (! app()->isProduction() && ! $this->snapshot->hasHandoff()
                    && ! CmsPage::query()->where('slug', AppointmentIntegrationContent::SLUG)->exists()) {
                    return null;
                }

                $this->repair();

                return [];
            }

            $content = $this->configuration->validate($this->content->unpack($revision), publishing: true);
        } catch (PDOException|SQLiteDatabaseDoesNotExistException) {
            $snapshot = $this->snapshot->confirmed();

            return $snapshot === null ? [] : $this->validatedFallback($snapshot['content']);
        } catch (ValidationException) {
            $this->repair();

            return [];
        }

        $snapshot = $this->snapshot->confirmed();
        if (($snapshot['revision'] ?? null) !== $revision->id || ($snapshot['content'] ?? null) !== $content) {
            $this->repair();
        }

        return $content;
    }

    private function repair(): void
    {
        try {
            $this->reconcile(wait: false);
        } catch (PDOException|ReleaseFailure) {
            // MySQL already established the settings for this request.
        }
    }

    private function validatedFallback(array $content): array
    {
        try {
            return $this->configuration->validate($content, publishing: true);
        } catch (ValidationException) {
            return [];
        }
    }
}
