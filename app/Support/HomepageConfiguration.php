<?php

namespace App\Support;

use App\Models\CmsMedia;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class HomepageConfiguration
{
    public const MAX_HERO_IMAGES = 8;

    public function __construct(private readonly HomepageContent $homepage) {}

    /** @return array<string, array<string, mixed>> */
    public function validate(mixed $content, bool $publishing = false): array
    {
        $rules = [
            'content' => ['required', 'array:'.implode(',', array_keys(HomepageContent::SECTIONS))],
        ];

        foreach ($this->homepage->approved() as $section => $fields) {
            $root = 'content.'.$section;
            $rules[$root] = ['required', 'array:'.implode(',', array_keys($fields))];
            $visible = ($content[$section]['visible'] ?? true) !== false;
            $required = $publishing && $visible;

            foreach ($fields as $field => $default) {
                $key = $root.'.'.$field;
                $rules[$key] = match ($field) {
                    'images' => [$publishing ? 'required' : 'present', 'list', 'max:'.self::MAX_HERO_IMAGES],
                    'image' => [$required && $section !== 'office' ? 'required' : 'present', 'nullable', 'array:media_id,alt'],
                    'interval' => ['required', 'integer', 'between:3000,15000', 'multiple_of:500'],
                    'button_route', 'secondary_route' => ['required', Rule::in(array_keys(HomepageContent::DESTINATIONS))],
                    'secondary_label' => [
                        $required && ($content[$section]['secondary_visible'] ?? true) ? 'required' : 'present',
                        'nullable', 'string', 'max:80',
                    ],
                    'disclaimer', 'description' => [$required && $section !== 'office' ? 'required' : 'present', 'nullable', 'string', 'max:1200'],
                    'heading' => [$required ? 'required' : 'present', 'nullable', 'string', 'max:150'],
                    default => is_bool($default) ? ['required', 'boolean:strict'] : [$required ? 'required' : 'present', 'nullable', 'string', 'max:80'],
                };
            }

            if (array_key_exists('image', $fields)) {
                $imageProvided = is_array($content[$section]['image'] ?? null);
                $rules[$root.'.image.media_id'] = [Rule::requiredIf($imageProvided), 'integer', 'min:1'];
                $rules[$root.'.image.alt'] = [$imageProvided ? 'present' : 'sometimes', 'nullable', 'string', 'max:250'];
            }
        }

        $rules['content.hero.images.*'] = ['required', 'array:media_id,alt,position'];
        $rules['content.hero.images.*.media_id'] = ['required', 'integer', 'min:1'];
        $rules['content.hero.images.*.alt'] = ['present', 'nullable', 'string', 'max:250'];
        $rules['content.hero.images.*.position'] = ['required', Rule::in(array_keys(HomepageContent::POSITIONS))];

        $validated = Validator::validate(['content' => $content], $rules)['content'];
        $this->verifyImageReferences($validated);

        if ($publishing) {
            $this->verifyPublicationRequirements($validated);
        }

        return $validated;
    }

    private function verifyImageReferences(array $content): void
    {
        $images = CmsMedia::query()->findMany($this->homepage->mediaIds($content))->keyBy('id');
        $available = $images->filter(fn (CmsMedia $image): bool => $image->isAvailable());
        $errors = [];

        foreach ($content as $section => $fields) {
            foreach ($fields['images'] ?? (isset($fields['image']) ? [$fields['image']] : []) as $index => $image) {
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

    private function verifyPublicationRequirements(array $content): void
    {
        $errors = [];

        if ($content['insurance']['visible'] && ! str_contains($content['insurance']['disclaimer'], HomepageContent::INSURANCE_NOTICE)) {
            $errors['content.insurance.disclaimer'] = 'Include the existing insurance verification notice in the disclaimer.';
        }

        if ($content['telepsychiatry']['visible'] && ! str_contains($content['telepsychiatry']['description'], HomepageContent::ALABAMA_REQUIREMENT)) {
            $errors['content.telepsychiatry.description'] = 'Retain the approved Alabama physical-location requirement.';
        }

        foreach (['introduction', 'telepsychiatry', 'office'] as $section) {
            $fields = $content[$section];
            if (($fields['visible'] ?? true) && isset($fields['image']) && blank($fields['image']['alt'] ?? null)) {
                $errors['content.'.$section.'.image.alt'] = 'Describe the photograph for visitors who use a screen reader.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }
    }
}
