<?php

namespace App\Support;

use App\Models\Administrator;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Str;
use Illuminate\Validation\ValidationException;

final class TestimonialCollection
{
    public const SLUG = 'testimonials';

    public const TITLE = 'Testimonials';

    private const EDITABLE = ['id', 'quote', 'name', 'rating', 'source', 'visible'];

    private const MATERIAL = ['quote', 'name', 'rating', 'source'];

    public function page(bool $working = true): ?CmsPage
    {
        if (! app()->isProduction() && ! Schema::hasTable('cms_pages')) {
            return null;
        }

        return CmsPage::query()->where('slug', self::SLUG)->with($working ? ['currentDraft', 'publishedRevision'] : ['publishedRevision'])->first();
    }

    public function rows(?CmsRevision $revision): array
    {
        return $revision === null ? [] : array_column($revision->sections, 'fields', 'key')['collection']['items'];
    }

    public function pack(array $rows): array
    {
        return [['key' => 'collection', 'fields' => ['items' => array_values($rows)]]];
    }

    public function hasEmbeddedRows(?CmsRevision $homepage): bool
    {
        $section = array_column($homepage?->sections ?? [], 'fields', 'key')['testimonials'] ?? [];

        return isset($section['entries']) || isset($section['items']);
    }

    /** Stored legacy Homepage entries, if a deployment has them. */
    public function embeddedRows(?CmsRevision $homepage): ?array
    {
        $section = array_column($homepage?->sections ?? [], 'fields', 'key')['testimonials'] ?? [];
        $rows = $section['entries'] ?? $section['items'] ?? null;

        if ($rows === null) {
            return null;
        }

        if (! is_array($rows) || ! array_is_list($rows)) {
            throw new ReleaseFailure('Existing Homepage testimonials need review before they can be imported.');
        }

        foreach ($rows as $row) {
            if (! is_array($row) || ! is_string($row['quote'] ?? null) || blank($row['quote'])
                || (isset($row['name']) && ! is_string($row['name']))
                || (isset($row['date']) && ! is_string($row['date']))
                || (isset($row['source']) && ! is_string($row['source']))
                || (isset($row['rating']) && (! is_int($row['rating']) || $row['rating'] < 1 || $row['rating'] > 5))
                || (isset($row['visible']) && ! is_bool($row['visible']))) {
                throw new ReleaseFailure('An existing Homepage testimonial needs review before it can be imported.');
            }
        }

        return $rows;
    }

    public function legacyRows(?CmsRevision $homepage): array
    {
        $entries = $this->embeddedRows($homepage) ?? TestimonialCatalog::all();

        return array_map(fn (array $entry, int $index): array => [
            'id' => 'legacy-'.($index + 1),
            'quote' => $entry['quote'],
            'name' => $entry['name'] ?? null,
            'date' => $entry['date'] ?? null,
            'rating' => $entry['rating'] ?? null,
            'source' => $entry['source'] ?? null,
            'visible' => $entry['visible'] ?? true,
            'ever_visible' => $entry['visible'] ?? true,
            'authorization' => null,
        ], $entries, array_keys($entries));
    }

    public function published(?CmsRevision $homepage = null): array
    {
        $page = $this->page(working: false);
        $rows = $page === null ? $this->legacyRows($homepage) : $this->rows($page->publishedRevision);

        return $this->publicEntries($rows);
    }

    public function historical(CmsRevision $homepage): array
    {
        $reference = array_column($homepage->sections, 'fields', 'key')['testimonials']['collection_revision'] ?? null;
        if ($reference === null) {
            return $this->publicEntries($this->legacyRows($homepage));
        }

        $collection = $this->page(working: false)?->revisions()->whereNotNull('published_at')->find($reference);

        return $this->publicEntries($this->rows($collection));
    }

    public function publicEntries(array $rows, ?string $included = null): array
    {
        $result = [];

        foreach ($rows as $row) {
            if (! $row['visible'] && $row['id'] !== $included) {
                continue;
            }

            $entry = ['name' => $row['name'], 'date' => $row['date'], 'quote' => $row['quote']];
            foreach (['rating', 'source'] as $field) {
                if (filled($row[$field])) {
                    $entry[$field] = $row[$field];
                }
            }

            $result[] = $entry;
        }

        return $result;
    }

    public function editable(array $rows): array
    {
        return array_map(fn (array $row): array => array_intersect_key($row, array_flip(self::EDITABLE)) + ['confirm' => false], $rows);
    }

    public function recorded(array $row): bool
    {
        return ($row['authorization']['fingerprint'] ?? null) === $this->fingerprint($row);
    }

    public function validate(mixed $input, array $working, Administrator $actor, bool $recordConfirmation = true): array
    {
        $validated = Validator::validate(['content' => $input], [
            'content' => ['required', 'array:items'],
            'content.items' => ['present', 'list'],
            'content.items.*' => ['required', 'array:id,quote,name,rating,source,visible,confirm', 'required_array_keys:id,quote,name,rating,source,visible,confirm'],
            'content.items.*.id' => ['required', 'string', 'distinct:strict', 'max:40'],
            'content.items.*.quote' => ['required', 'string', 'max:4000'],
            'content.items.*.name' => ['nullable', 'string', 'max:100'],
            'content.items.*.rating' => ['nullable', 'integer', 'between:1,5'],
            'content.items.*.source' => ['nullable', 'string', 'max:140'],
            'content.items.*.visible' => ['required', 'boolean:strict'],
            'content.items.*.confirm' => ['required', 'boolean:strict'],
        ])['content']['items'];

        $previous = array_column($working, null, 'id');
        if (array_diff(array_keys($previous), array_column($validated, 'id')) !== []) {
            throw ValidationException::withMessages(['content.items' => 'Keep existing testimonials in the collection. Withdraw them using visibility instead.']);
        }

        foreach ($validated as $index => &$row) {
            $before = $previous[$row['id']] ?? null;
            if ($before === null && ! Str::isUuid($row['id'])) {
                throw ValidationException::withMessages(["content.items.{$index}.id" => 'Add the testimonial from the editor.']);
            }

            $confirm = $row['confirm'];
            unset($row['confirm']);
            $row['rating'] = $row['rating'] === null ? null : (int) $row['rating'];
            $row['date'] = $before['date'] ?? null;
            $row['ever_visible'] = $before['ever_visible'] ?? false;
            $row['authorization'] = null;

            if ($before !== null && $this->recorded($before) && $this->fingerprint($before) === $this->fingerprint($row)) {
                $row['authorization'] = $before['authorization'];
            }
            if ($confirm && $recordConfirmation) {
                $row['authorization'] = [
                    'fingerprint' => $this->fingerprint($row),
                    'administrator_id' => $actor->id,
                    'recorded_at' => now()->toIso8601String(),
                ];
            }
        }

        return $validated;
    }

    public function forPublication(array $rows, array $published): array
    {
        $live = array_column($published, null, 'id');
        $errors = [];

        foreach ($rows as $index => &$row) {
            if (! $row['visible']) {
                continue;
            }

            $previous = $live[$row['id']] ?? null;
            $unchanged = $previous && $previous['visible'] && $this->fingerprint($previous) === $this->fingerprint($row);
            if (! $unchanged && ! $this->recorded($row)) {
                $errors["content.items.{$index}.confirm"] = 'Confirm publication authorization for this exact quote, attribution, rating and source.';
            }
            $row['ever_visible'] = true;
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $rows;
    }

    public function restoreEntry(array $current, array $historical): array
    {
        $restored = array_replace($current, array_intersect_key($historical, array_flip(self::MATERIAL)));
        if ($this->fingerprint($current) !== $this->fingerprint($restored)) {
            $restored['authorization'] = null;
        }

        return $restored;
    }

    public function reordered(array $working, array $historical): array
    {
        $byId = array_column($working, null, 'id');
        $sorted = [];
        foreach ($historical as $row) {
            if (isset($byId[$row['id']])) {
                $sorted[] = $byId[$row['id']];
                unset($byId[$row['id']]);
            }
        }

        return [...$sorted, ...array_values($byId)];
    }

    private function fingerprint(array $row): string
    {
        return hash('sha256', serialize(array_map(fn (string $key): mixed => $row[$key] ?? null, self::MATERIAL)));
    }
}
