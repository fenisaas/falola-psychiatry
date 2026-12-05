<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class PracticePageConfiguration implements CmsPageConfiguration
{
    public function __construct(private readonly PracticePageContent $page) {}

    public function validate(mixed $content, bool $publishing = false): array
    {
        $defaults = $this->page->approved();
        $rules = $this->rules('content', $defaults, $publishing);
        $rules['content.seo.title'] = [$publishing ? 'required' : 'nullable', 'string', 'max:120'];
        $rules['content.seo.description'] = [$publishing ? 'required' : 'nullable', 'string', 'max:320'];

        $validated = Validator::validate(['content' => $content], $rules)['content'];
        $this->page->validateMediaReferences($validated);

        if ($publishing) {
            $this->verifyLocationRequirement($validated, $defaults);
        }

        return $validated;
    }

    /** @return array<string, array<int, mixed>> */
    private function rules(string $path, mixed $default, bool $publishing): array
    {
        if ($path === 'content.policies.order') {
            return [
                $path => ['required', 'list', 'size:'.count(PracticePageContent::POLICY_KEYS)],
                $path.'.*' => ['required', 'string', 'distinct:strict', Rule::in(PracticePageContent::POLICY_KEYS)],
            ];
        }

        if (str_ends_with($path, '.image')) {
            return [
                $path => ['required', 'array:media_id,alt', 'required_array_keys:media_id,alt'],
                $path.'.media_id' => ['required', 'integer', 'min:1'],
                $path.'.alt' => [$publishing && $path !== 'content.appointment.image' ? 'required' : 'nullable', 'string', 'max:250'],
            ];
        }

        if (is_int($default)) {
            return [$path => ['required', 'integer', 'between:0,100']];
        }

        if (is_bool($default)) {
            return [$path => ['required', 'boolean:strict']];
        }

        if (is_string($default)) {
            $field = str($path)->afterLast('.')->toString();
            $limit = match (true) {
                str_ends_with($field, '_label') => 100,
                str_contains($field, 'heading'), $field === 'title' => 180,
                default => 6000,
            };

            return [$path => [$publishing ? 'required' : 'nullable', 'string', 'max:'.$limit]];
        }

        $keys = implode(',', array_keys($default));
        $rules = [$path => array_is_list($default)
            ? ['required', 'list', 'size:'.count($default)]
            : ['required', 'array:'.$keys, 'required_array_keys:'.$keys]];

        foreach ($default as $key => $value) {
            $rules += $this->rules($path.'.'.$key, $value, $publishing);
        }

        return $rules;
    }

    private function verifyLocationRequirement(array $content, array $defaults): void
    {
        if ($this->page->slug() === 'telepsychiatry' && ! str_contains($content['hero']['text'], 'physically located in Alabama')) {
            throw ValidationException::withMessages(['content.hero.text' => 'Retain the requirement that patients must be physically located in Alabama.']);
        }

        if (isset($content['policies'])) {
            $telehealth = $content['policies']['entries']['telehealth'];
            $location = $defaults['policies']['entries']['telehealth']['sections'][0]['paragraphs'][2];
            if (! $telehealth['visible'] || ! in_array($location, $telehealth['sections'][0]['paragraphs'], true)) {
                throw ValidationException::withMessages(['content.policies.entries.telehealth.sections.0.paragraphs.2' => 'Keep the telehealth policy visible and retain the approved Alabama location requirement.']);
            }
        }
    }
}
