<?php

namespace App\Support;

use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class AboutConfiguration implements CmsPageConfiguration
{
    public const MAX_PARAGRAPHS = 12;

    public const MAX_EDUCATION_ENTRIES = 12;

    public const MAX_LINKS = 12;

    public const MAX_APPOINTMENTS = 30;

    public function __construct(private readonly AboutContent $page) {}

    /** @return array<string, array<string, mixed>> */
    public function validate(mixed $content, bool $publishing = false): array
    {
        $rules = ['content' => ['required', 'array:'.implode(',', array_keys(AboutContent::SECTIONS))]];

        foreach ($this->page->approved() as $section => $fields) {
            $root = 'content.'.$section;
            $required = $publishing && ($content[$section]['visible'] ?? true) === true;
            $rules[$root] = ['required', 'array:'.implode(',', array_keys($fields))];

            foreach (array_keys($fields) as $field) {
                $rules[$root.'.'.$field] = match ($field) {
                    'image' => [$required ? 'required' : 'present', 'nullable', 'array:media_id,alt'],
                    'position_x', 'position_y' => ['required', 'integer', 'between:0,100'],
                    'secondary_route' => ['required', Rule::in(array_keys(AboutContent::DESTINATIONS))],
                    'visible', 'accordion_visible' => ['required', 'boolean:strict'],
                    'heading' => $this->text($required, 180),
                    'description' => $this->text($required, 1600),
                    'accordion_title' => $this->text($publishing && ($content['recognition']['accordion_visible'] ?? true) === true, 120),
                    'paragraphs' => [$required ? 'required' : 'present', 'list', 'max:'.self::MAX_PARAGRAPHS],
                    'entries' => [$required ? 'required' : 'present', 'list', 'max:'.self::MAX_EDUCATION_ENTRIES],
                    'links' => ['present', 'list', 'max:'.self::MAX_LINKS],
                    'appointments' => [
                        $publishing && ($content['recognition']['accordion_visible'] ?? true) === true ? 'required' : 'present',
                        'list', 'max:'.self::MAX_APPOINTMENTS,
                    ],
                    default => $this->text($required, 80),
                };
            }

            if (array_key_exists('image', $fields)) {
                $provided = is_array($content[$section]['image'] ?? null);
                $rules[$root.'.image.media_id'] = [Rule::requiredIf($provided), 'integer', 'min:1'];
                $rules[$root.'.image.alt'] = [$provided ? 'present' : 'sometimes', 'nullable', 'string', 'max:250'];
            }
        }

        $rules += [
            'content.biography.paragraphs.*' => ['required', 'array:text,style'],
            'content.biography.paragraphs.*.text' => $this->text($publishing, 2000),
            'content.biography.paragraphs.*.style' => ['required', Rule::in(array_keys(AboutContent::PARAGRAPH_STYLES))],
            'content.education.entries.*' => ['required', 'array:title,institution,dates'],
            'content.education.entries.*.title' => $this->text($publishing, 160),
            'content.education.entries.*.institution' => $this->text($publishing, 220),
            'content.education.entries.*.dates' => $this->text($publishing, 120),
            'content.publications.links.*' => ['required', 'array:label,url,style'],
            'content.publications.links.*.label' => $this->text($publishing, 150),
            'content.publications.links.*.url' => [
                'bail', ...$this->text($publishing, 2048), 'url:https',
                function (string $attribute, mixed $value, Closure $fail): void {
                    $parts = parse_url($value);
                    if (isset($parts['user']) || isset($parts['pass'])) {
                        $fail('Use an HTTPS link without embedded credentials.');
                    }
                },
            ],
            'content.publications.links.*.style' => ['required', Rule::in(array_keys(AboutContent::LINK_STYLES))],
            'content.recognition.paragraphs.*' => ['required', 'array:text'],
            'content.recognition.paragraphs.*.text' => $this->text($publishing, 2000),
            'content.recognition.appointments.*' => ['required', 'array:role,organization,dates'],
            'content.recognition.appointments.*.role' => $this->text($publishing, 180),
            'content.recognition.appointments.*.organization' => $this->text($publishing, 220),
            'content.recognition.appointments.*.dates' => $this->text($publishing, 120),
        ];

        $validated = Validator::validate(['content' => $content], $rules)['content'];
        $this->page->validateMediaReferences($validated);

        if ($publishing) {
            $errors = [];

            foreach (['introduction', 'biography'] as $section) {
                if (blank($validated[$section]['image']['alt'])) {
                    $errors['content.'.$section.'.image.alt'] = 'Describe the photograph for visitors who use a screen reader.';
                }
            }

            if ($errors !== []) {
                throw ValidationException::withMessages($errors);
            }
        }

        return $validated;
    }

    /** @return list<string> */
    private function text(bool $required, int $limit): array
    {
        return [$required ? 'required' : 'present', 'nullable', 'string', 'max:'.$limit];
    }
}
