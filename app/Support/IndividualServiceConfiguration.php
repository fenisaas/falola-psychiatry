<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;

final class IndividualServiceConfiguration implements CmsPageConfiguration
{
    public function __construct(private readonly IndividualServiceContent $page) {}

    public function validate(mixed $content, bool $publishing = false): array
    {
        $defaults = $this->page->approved();
        $sections = implode(',', array_keys($defaults));
        $rules = ['content' => ['required', 'array:'.$sections]];
        $limits = [
            'name' => 100, 'summary' => 1600, 'heading' => 180, 'body' => 5000, 'note' => 1600,
            'primary_label' => 80, 'secondary_label' => 80, 'title' => 120, 'description' => 320,
        ];

        foreach ($defaults as $section => $fields) {
            $root = 'content.'.$section;
            $keys = implode(',', array_keys($fields));
            $rules[$root] = ['required', 'array:'.$keys, 'required_array_keys:'.$keys];

            foreach (array_intersect_key($fields, $limits) as $field => $value) {
                $rules[$root.'.'.$field] = [$publishing ? 'required' : 'nullable', 'string', 'max:'.$limits[$field]];
            }
        }

        $rules += [
            'content.hero.position_x' => ['required', 'integer', 'between:0,100'],
            'content.hero.position_y' => ['required', 'integer', 'between:0,100'],
            'content.concerns.items' => [$publishing ? 'required' : 'present', 'list', 'max:16'],
            'content.concerns.items.*' => [$publishing ? 'required' : 'nullable', 'string', 'max:300'],
            'content.education.sources' => [$publishing ? 'required' : 'present', 'list', 'max:5'],
            'content.education.sources.*' => ['required', 'array:label,url', 'required_array_keys:label,url'],
            'content.education.sources.*.label' => [$publishing ? 'required' : 'nullable', 'string', 'max:200'],
            'content.education.sources.*.url' => ['required', 'string', Rule::in(array_column($defaults['education']['sources'], 'url'))],
        ];

        foreach (['hero', 'listing'] as $section) {
            $root = 'content.'.$section.'.image';
            $rules[$root] = [$section === 'hero' ? 'required' : 'nullable', 'array:media_id,alt', 'required_array_keys:media_id,alt'];
            $rules[$root.'.media_id'] = ['required_with:'.$root, 'integer', 'min:1'];
            $rules[$root.'.alt'] = [$publishing ? 'required_with:'.$root : 'nullable', 'string', 'max:250'];
        }

        $validated = Validator::validate(['content' => $content], $rules)['content'];
        $this->page->validateMediaReferences($validated);

        return $validated;
    }
}
