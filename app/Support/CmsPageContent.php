<?php

namespace App\Support;

use App\Models\CmsMedia;
use App\Models\CmsPage;
use App\Models\CmsRevision;
use Illuminate\Support\Facades\Schema;
use Illuminate\Validation\ValidationException;
use Illuminate\View\View;

abstract class CmsPageContent
{
    public const SLUG = '';

    public const TITLE = '';

    public const SECTIONS = [];

    public const DESTINATIONS = [
        'about' => 'About the Practice',
        'services.index' => 'Services',
        'telepsychiatry' => 'Telepsychiatry',
        'patient-information' => 'Patient Information',
        'office-fees-policies' => 'Office Fees & Policies',
        'contact' => 'Contact',
        'appointments' => 'Appointments',
    ];

    /** @return array<string, array<string, mixed>> */
    abstract public function approved(): array;

    public function slug(): string
    {
        return static::SLUG;
    }

    public function title(): string
    {
        return static::TITLE;
    }

    /** @return array<string, list<string>> */
    public function sections(): array
    {
        return static::SECTIONS;
    }

    public function published(): ?CmsRevision
    {
        if (! app()->isProduction() && ! Schema::hasTable('cms_pages')) {
            return null;
        }

        return CmsRevision::query()->where('status', 'published')
            ->whereIn('cms_page_id', CmsPage::query()->where('slug', $this->slug())->select('id'))
            ->with('media')->first();
    }

    /** @param array<string, array<string, mixed>>|null $workingCopy */
    public function render(?CmsRevision $revision, bool $preview = false, bool $editor = false, ?array $workingCopy = null): View
    {
        $content = $workingCopy ?? ($revision === null ? $this->approved() : $this->unpack($revision));
        $media = $workingCopy !== null
            ? CmsMedia::query()->findMany($this->mediaIds($workingCopy))->keyBy('id')
            : $revision?->media->keyBy('id');

        $imageUrl = fn (array $image): string => isset($image['bundled_path'])
            ? asset($image['bundled_path'])
            : $media->get($image['media_id'])->url($preview);

        return view($this->slug(), [
            ...$this->publicViewData($content, $preview),
            'content' => $content,
            'imageUrl' => $imageUrl,
            'adminPreview' => $preview,
            'cmsEditorPreview' => $editor,
            'previewPageTitle' => $this->title(),
        ]);
    }

    /** @return array<string, mixed> */
    protected function publicViewData(array $content, bool $preview): array
    {
        return [];
    }

    /** @return array<string, array<string, mixed>> */
    public function unpack(CmsRevision $revision): array
    {
        return array_column($revision->sections, 'fields', 'key');
    }

    /** @return list<array{key: string, fields: array<string, mixed>, media_ids: list<int>}> */
    public function pack(array $content): array
    {
        $sections = [];

        foreach (array_keys($this->sections()) as $key) {
            $sections[] = ['key' => $key, 'fields' => $content[$key], 'media_ids' => $this->mediaIds([$content[$key]])];
        }

        return $sections;
    }

    /** @return list<int> */
    public function mediaIds(array $content): array
    {
        $ids = [];

        foreach ($content as $fields) {
            foreach ($this->images($fields) as $image) {
                if (isset($image['media_id'])) {
                    $ids[] = (int) $image['media_id'];
                }
            }
        }

        return array_values(array_unique($ids));
    }

    public function validateMediaReferences(array $content): void
    {
        $available = CmsMedia::query()->findMany($this->mediaIds($content))->keyBy('id')
            ->filter(fn (CmsMedia $image): bool => $image->isAvailable());
        $errors = [];

        foreach ($content as $section => $fields) {
            foreach ($this->images($fields) as $index => $image) {
                if (! $available->has((int) $image['media_id'])) {
                    $field = isset($fields['images']) ? 'images.'.$index : 'image';
                    $errors['content.'.$section.'.'.$field] = 'Choose an available image from the media picker.';
                }
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }

    /** @return array{bundled_path: string, alt: string} */
    protected function image(string $path, string $alt = ''): array
    {
        return ['bundled_path' => $path, 'alt' => $alt];
    }

    /** @return list<array<string, mixed>> */
    private function images(array $fields): array
    {
        return $fields['images'] ?? (isset($fields['image']) ? [$fields['image']] : []);
    }
}
