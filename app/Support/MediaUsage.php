<?php

namespace App\Support;

use App\Models\CmsMedia;
use App\Models\CmsRevision;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Str;

final class MediaUsage
{
    /**
     * @param  Collection<int, CmsMedia>  $assets
     * @return array<int, list<array{page: string, section: string, state: string, revision: ?int, editor: ?string, preview: ?string}>>
     */
    public function locations(Collection $assets): array
    {
        $known = $assets->keyBy('id');
        $bundled = $assets->where('disk', 'bundled')->pluck('id', 'path');
        $locations = [];
        $published = [];
        $homepageInsuranceVisible = null;

        foreach (CmsRevision::query()->with(['page:id,slug,title', 'media:id'])->lazyById() as $revision) {
            $page = $revision->page;
            if ($page->slug === InsuranceCollection::SLUG && $homepageInsuranceVisible === null) {
                $homepage = app(HomepageContent::class);
                $live = $homepage->published();
                $homepageInsuranceVisible = ($live ? $homepage->unpack($live) : $homepage->approved())['insurance']['visible'];
            }
            if ($revision->status === 'published') {
                $published[$page->slug] = $revision;
            }
            $seen = [];
            foreach ($revision->sections as $section) {
                $fields = $section['fields'] ?? [];
                $name = Str::headline($section['key']);
                $sectionReferences = $this->references($fields);
                if ($page->slug === WebsiteSettingsContent::SLUG && $section['key'] === 'branding') {
                    foreach (['header_logo', 'footer_logo'] as $placement) {
                        if (($fields[$placement]['media_id'] ?? null) === null) {
                            $sectionReferences[] = ['asset' => WebsiteSettingsContent::LOGO_PATH, 'placement' => [$placement]];
                        }
                    }
                }
                $fieldIds = array_map(fn (array $reference): ?int => is_int($reference['asset']) ? $reference['asset'] : $bundled->get($reference['asset']), $sectionReferences);
                foreach ($section['media_ids'] ?? [] as $id) {
                    if (! in_array((int) $id, $fieldIds, true)) {
                        $sectionReferences[] = ['asset' => (int) $id, 'placement' => []];
                    }
                }
                foreach ($sectionReferences as $reference) {
                    $id = is_int($reference['asset']) ? $reference['asset'] : $bundled->get($reference['asset']);
                    if (! $known->has($id)) {
                        continue;
                    }
                    $seen[$id] = true;
                    $visible = ($fields['visible'] ?? true)
                        && (! isset($fields['public_media_ids']) || in_array($id, $fields['public_media_ids'], true))
                        && ($page->slug !== InsuranceCollection::SLUG || $homepageInsuranceVisible);
                    $label = $this->placementLabel($name, $reference['placement']);
                    $locations[$id][] = $this->location($page->slug, $page->title, $label, $this->state($revision, $visible), $revision);
                }
            }
            foreach ($revision->media as $asset) {
                if ($known->has($asset->id) && ! isset($seen[$asset->id])) {
                    $locations[$asset->id][] = $this->location($page->slug, $page->title, 'Revision attachment', $this->state($revision, false), $revision);
                }
            }
        }

        foreach ($this->approvedContent() as $content) {
            if (isset($published[$content->slug()])) {
                continue;
            }
            foreach ($content->approved() as $key => $fields) {
                if (($fields['visible'] ?? true) === false) {
                    continue;
                }
                foreach ($this->references($fields) as $reference) {
                    $id = $bundled->get($reference['asset']);
                    if ($id !== null) {
                        $locations[$id][] = $this->location($content->slug(), $content->title(), $this->placementLabel(Str::headline($key), $reference['placement']), 'published');
                    }
                }
            }
        }

        $static = [
            'images/home/logo-mark-transparent.png' => [
                ['administration', 'Administration', 'Sidebar branding'],
            ],
            'images/contact/hero.webp' => [['contact', 'Contact', 'Hero']],
            'images/contact/appointment-cta.webp' => [['contact', 'Contact', 'Appointment call to action']],
        ];
        if (! isset($published[WebsiteSettingsContent::SLUG])) {
            $static[WebsiteSettingsContent::LOGO_PATH][] = ['site', 'Shared website', 'Default header and footer branding'];
        }
        foreach ($static as $path => $uses) {
            if ($id = $bundled->get($path)) {
                foreach ($uses as [$slug, $page, $section]) {
                    $locations[$id][] = $this->location($slug, $page, $section, $slug === 'administration' ? 'retained' : 'published');
                }
            }
        }

        $this->addServiceCards($locations, $published, $bundled);

        $priority = ['published' => 0, 'draft' => 1, 'retained' => 2, 'historical' => 3];
        foreach ($locations as &$uses) {
            usort($uses, fn (array $left, array $right): int => $priority[$left['state']] <=> $priority[$right['state']]
                ?: ($right['revision'] ?? 0) <=> ($left['revision'] ?? 0));
        }

        return $locations;
    }

    /** @return list<int> */
    public function assetIds(array $sections): array
    {
        return array_values(array_unique(array_filter(array_column($this->references($sections, includeLists: true), 'asset'), is_int(...))));
    }

    public function isReferenced(int $id): bool
    {
        if (DB::table('cms_revision_media')->where('cms_media_id', $id)->lockForUpdate()->first()) {
            return true;
        }

        foreach (CmsRevision::query()->select(['id', 'sections'])->lazyById() as $revision) {
            if (in_array($id, $this->assetIds($revision->sections), true)) {
                return true;
            }
        }

        return false;
    }

    /** @return list<array{asset: int|string, placement: list<int|string>}> */
    private function references(array $fields, array $placement = [], bool $includeLists = false): array
    {
        $references = [];
        foreach ($fields as $key => $value) {
            if ($key === 'media_id' && (is_int($value) || (is_string($value) && ctype_digit($value)))) {
                $references[] = ['asset' => (int) $value, 'placement' => $placement];
            } elseif ($key === 'bundled_path' && is_string($value)) {
                $references[] = ['asset' => $value, 'placement' => $placement];
            } elseif ($includeLists && in_array($key, ['media_ids', 'public_media_ids'], true) && is_array($value)) {
                foreach ($value as $id) {
                    if (is_int($id) || (is_string($id) && ctype_digit($id))) {
                        $references[] = ['asset' => (int) $id, 'placement' => $placement];
                    }
                }
            } elseif (is_array($value)) {
                array_push($references, ...$this->references($value, [...$placement, $key], $includeLists));
            }
        }

        return $references;
    }

    private function placementLabel(string $name, array $placement): string
    {
        if ($placement === [] || $placement === ['image']) {
            return $name;
        }
        $parts = array_map(fn (string|int $key): string => is_int($key) ? (string) ($key + 1) : Str::headline($key), $placement);

        return $name.' · '.implode(' ', $parts);
    }

    private function state(CmsRevision $revision, bool $visible): string
    {
        return match ($revision->status) {
            'published' => $visible ? 'published' : 'retained',
            'draft' => 'draft',
            default => 'historical',
        };
    }

    private function location(string $slug, string $page, string $section, string $state, ?CmsRevision $revision = null): array
    {
        [$editor, $parameters] = match (true) {
            $slug === 'home' => ['admin.homepage.edit', []],
            $slug === InsuranceCollection::SLUG => ['admin.insurance.index', []],
            $slug === WebsiteSettingsContent::SLUG => ['admin.website-settings.edit', []],
            str_starts_with($slug, 'service-') => ['admin.service.edit', ['service' => substr($slug, 8)]],
            in_array($slug, ['about', 'services', ...PracticePageContent::slugs()], true) => ['admin.'.$slug.'.edit', []],
            default => [null, []],
        };
        $preview = $editor === null ? null : Str::beforeLast($editor, '.').'.preview';

        return [
            'page' => $page,
            'section' => $section,
            'state' => $state,
            'revision' => $revision?->number,
            'editor' => $editor && app('router')->has($editor) ? route($editor, $parameters, absolute: false) : null,
            'preview' => $revision && $preview && app('router')->has($preview)
                ? route($preview, $parameters + ['revision' => $revision->id, 'history' => 1], absolute: false) : null,
        ];
    }

    /** @return list<CmsPageContent> */
    private function approvedContent(): array
    {
        return [
            app(HomepageContent::class), app(AboutContent::class), app(ServicesContent::class),
            ...array_map(fn (string $slug): CmsPageContent => new PracticePageContent($slug), PracticePageContent::slugs()),
            ...array_map(fn (string $slug): CmsPageContent => new IndividualServiceContent($slug), ServicePageCatalog::slugs()),
        ];
    }

    private function addServiceCards(array &$locations, array $published, Collection $bundled): void
    {
        $services = app(ServicesContent::class);
        $home = app(HomepageContent::class);
        $listing = isset($published['services']) ? $services->unpack($published['services'])['listing'] : $services->approved()['listing'];
        $homepage = isset($published['home']) ? $home->unpack($published['home']) : $home->approved();
        foreach (ServicesContent::cards($listing) as $card) {
            $id = $card['mediaId'] ?? $bundled->get('images/home/'.$card['image']);
            if ($id === null) {
                continue;
            }
            if ($listing['visible'] ?? true) {
                $locations[$id][] = $this->location('services', 'Services Overview', $card['name'].' service card', 'published');
            }
            if ($homepage['services']['visible'] ?? true) {
                $locations[$id][] = $this->location('home', 'Homepage', $card['name'].' service card', 'published');
            }
        }
    }
}
