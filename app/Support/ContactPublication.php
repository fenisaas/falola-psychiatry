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

final class ContactPublication
{
    public function __construct(
        private readonly ContactPhoneSnapshot $snapshot,
        private readonly ContactInformationContent $content,
        private readonly ContactInformationConfiguration $configuration,
        private readonly CmsRevisions $revisions,
    ) {}

    /** @return array{revision: CmsRevision, confirmed: bool} */
    public function publish(CmsPage $page, Administrator $actor, mixed $content, string $version): array
    {
        Gate::forUser($actor)->authorize('publish-website-content');
        $content = $this->configuration->validate($content, publishing: true);

        if ($page->slug !== ContactInformationContent::SLUG || DB::connection()->transactionLevel() !== 0) {
            throw new ReleaseFailure('Telephone publication requires its own transaction.');
        }

        $phone = $this->phone($content);
        $result = $this->snapshot->locked(function () use ($page, $actor, $content, $version, $phone): array {
            $revision = $this->revisions->publishChanges(
                $page, $actor, $this->content->pack($content), $version,
                beforePublish: function () use ($page, $phone): void {
                    $previous = $this->phoneFromRevision($page->publishedRevision()->first());
                    if ($previous !== $phone || ($this->snapshot->confirmed()['content'] ?? null) !== $previous) {
                        $this->snapshot->pending();
                    }
                },
            );

            try {
                $this->snapshot->confirm($revision->id, $phone);
            } catch (ReleaseFailure) {
                return ['revision' => $revision, 'confirmed' => false];
            }

            return ['revision' => $revision, 'confirmed' => true];
        });

        if ($result === null) {
            throw ValidationException::withMessages(['version' => 'Another contact publication is in progress. Try again.'])->status(409);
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
            $phone = $this->phoneFromRevision($revision);
            if ($phone === null) {
                $this->snapshot->pending();

                return false;
            }

            if (! $this->matches($revision, $phone)) {
                $this->snapshot->confirm($revision->id, $phone);
            }

            return true;
        }, wait: $wait) === true;
    }

    /** @return array<string, mixed> */
    public function current(): array
    {
        $attributes = request()->attributes;
        if (! $attributes->has('publishedContactDetails')) {
            $attributes->set('publishedContactDetails', $this->resolve());
        }

        return $attributes->get('publishedContactDetails');
    }

    private function resolve(): array
    {
        try {
            $revision = $this->content->published();
            if ($revision === null) {
                if (! app()->isProduction() && ! $this->snapshot->hasHandoff()
                    && (! Schema::hasTable('cms_pages') || ! CmsPage::query()->where('slug', ContactInformationContent::SLUG)->exists())) {
                    return $this->content->presentation($this->content->approved());
                }

                $this->repair();

                return $this->content->unavailable();
            }
        } catch (PDOException|SQLiteDatabaseDoesNotExistException $failure) {
            // A reachable database with an incompatible schema cannot establish publication freshness.
            $phone = in_array((string) $failure->getCode(), ['42S02', '42S22'], true)
                ? null : ($this->snapshot->confirmed()['content'] ?? null);

            return $this->content->unavailable($phone);
        }

        $content = $this->content->unpack($revision);
        $phone = $this->phone($content);
        if ($phone === null || ! $this->matches($revision, $phone)) {
            $this->repair();
        }

        if ($phone === null) {
            return $this->content->unavailable();
        }

        return $this->content->presentation($content);
    }

    private function repair(): void
    {
        try {
            $this->reconcile(wait: false);
        } catch (PDOException|SQLiteDatabaseDoesNotExistException|ReleaseFailure) {
            // The authoritative database query already determined this response.
        }
    }

    private function matches(CmsRevision $revision, array $phone): bool
    {
        return $this->snapshot->confirmed() === ['state' => 'confirmed', 'revision' => $revision->id, 'content' => $phone];
    }

    private function phoneFromRevision(?CmsRevision $revision): ?array
    {
        return $revision === null ? null : $this->phone($this->content->unpack($revision));
    }

    /** @return array{number: string, label: string}|null */
    private function phone(array $content): ?array
    {
        $number = $content['contact']['phone'] ?? null;
        $label = $content['contact']['phone_label'] ?? null;

        return ContactInformationConfiguration::validPhone($number, $label) ? compact('number', 'label') : null;
    }
}
