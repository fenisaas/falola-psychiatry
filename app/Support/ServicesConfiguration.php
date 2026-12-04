<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ServicesConfiguration implements CmsPageConfiguration
{
    public function __construct(private readonly ServicesContent $page) {}

    /** @return array<string, array<string, mixed>> */
    public function validate(mixed $content, bool $publishing = false): array
    {
        $slugs = ServicesContent::slugs();
        $rules = [
            'content' => ['required', 'array:'.implode(',', array_keys(ServicesContent::SECTIONS))],
            'content.listing.order' => ['required', 'list', 'size:'.count($slugs)],
            'content.listing.order.*' => ['required', 'string', 'distinct:strict', Rule::in($slugs)],
            'content.listing.metadata' => ['required', 'array:'.implode(',', $slugs), 'required_array_keys:'.implode(',', $slugs)],
            'content.listing.metadata.*' => ['required', 'array:summary,alt'],
            'content.listing.metadata.*.summary' => $this->text($publishing, 500),
            'content.listing.metadata.*.alt' => $this->text($publishing, 250),
        ];

        foreach ($this->page->approved() as $section => $fields) {
            $root = 'content.'.$section;
            $required = $publishing && ($content[$section]['visible'] ?? true) === true;
            $rules[$root] = ['required', 'array:'.implode(',', array_keys($fields))];
            $rules[$root.'.heading'] = $this->text($required, 180);
            $rules[$root.'.description'] = $this->text($required, 1600);

            if ($section === 'listing') {
                continue;
            }

            $hasImage = is_array($content[$section]['image'] ?? null);
            $rules[$root.'.image'] = [$required ? 'required' : 'present', 'nullable', 'array:media_id,alt'];
            $rules[$root.'.image.media_id'] = [Rule::requiredIf($hasImage), 'integer', 'min:1'];
            $rules[$root.'.image.alt'] = $this->text($required && $section !== 'appointment', 250);
            if (! $hasImage) {
                $rules[$root.'.image.alt'] = ['sometimes', 'nullable', 'string', 'max:250'];
            }

            $rules[$root.'.position_x'] = $rules[$root.'.position_y'] = ['required', 'integer', 'between:0,100'];
            $rules[$root.'.primary_label'] = $this->text($required, 80);
            if (array_key_exists('secondary_label', $fields)) {
                $rules[$root.'.secondary_label'] = $this->text($required, 80);
            }
            if (array_key_exists('visible', $fields)) {
                $rules[$root.'.visible'] = ['required', 'boolean:strict'];
            }
        }

        $validated = Validator::validate(['content' => $content], $rules)['content'];
        $this->page->validateMediaReferences($validated);

        return $validated;
    }

    public function isComplete(array $content): bool
    {
        try {
            $this->validate($content, publishing: true);
        } catch (ValidationException) {
            return false;
        }

        return true;
    }

    /** @return list<string> */
    private function text(bool $required, int $limit): array
    {
        return [$required ? 'required' : 'present', 'nullable', 'string', 'max:'.$limit];
    }
}
