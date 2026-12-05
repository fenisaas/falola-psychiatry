<?php

namespace App\Support;

use App\Models\CmsMedia;
use Closure;
use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use League\Flysystem\FilesystemException;

final class WebsiteSettingsConfiguration implements CmsPageConfiguration
{
    public function validate(mixed $content, bool $publishing = false): array
    {
        $sections = implode(',', array_keys(WebsiteSettingsContent::SECTIONS));
        $rules = [
            'content' => ['required', 'array:'.$sections, 'required_array_keys:'.$sections],
            'content.general' => ['required', 'array:name'],
            'content.general.name' => ['required', 'string', 'max:90'],
            'content.branding' => ['required', 'array:header_logo,footer_logo,favicon'],
            'content.branding.header_logo' => ['required', 'array:media_id,alt', 'required_array_keys:media_id,alt'],
            'content.branding.footer_logo' => ['required', 'array:media_id,alt', 'required_array_keys:media_id,alt'],
            'content.branding.favicon' => ['required', 'array:media_id', 'required_array_keys:media_id'],
            'content.branding.*.media_id' => ['nullable', 'integer', 'min:1'],
            'content.branding.header_logo.alt' => ['nullable', 'string', 'max:160'],
            'content.branding.footer_logo.alt' => ['nullable', 'string', 'max:160'],
            'content.header' => ['required', 'array:order,links,appointment_label,portal_label'],
            'content.header.appointment_label' => ['required', 'string', 'max:35'],
            'content.header.portal_label' => ['required', 'string', 'max:35'],
            'content.footer' => ['required', 'array:order,links,heading,description,rights'],
            'content.footer.heading' => ['required', 'string', 'max:40'],
            'content.footer.description' => ['required', 'string', 'max:350'],
            'content.footer.rights' => ['required', 'string', 'max:90'],
            'content.social' => ['required', 'array:profiles'],
            'content.social.profiles' => ['present', 'list', 'max:8'],
            'content.social.profiles.*' => ['required', 'array:platform,url,label,visible'],
            'content.social.profiles.*.platform' => ['required', Rule::in(array_keys(WebsiteSettingsContent::PLATFORMS))],
            'content.social.profiles.*.url' => ['required', 'string', 'max:350'],
            'content.social.profiles.*.label' => ['required', 'string', 'max:80'],
            'content.social.profiles.*.visible' => ['required', 'boolean:strict'],
            'content.preferences' => ['required', 'array:sticky_header'],
            'content.preferences.sticky_header' => ['required', 'boolean:strict'],
        ];

        $defaults = app(WebsiteSettingsContent::class)->approved();
        foreach (['header', 'footer'] as $group) {
            $keys = array_keys($defaults[$group]['links']);
            $rules['content.'.$group.'.order'] = ['required', 'list', 'size:'.count($keys)];
            $rules['content.'.$group.'.order.*'] = ['required', Rule::in($keys), 'distinct:strict'];
            $rules['content.'.$group.'.links'] = [
                'required', function (string $attribute, mixed $value, Closure $fail) use ($keys, $group): void {
                    if (! is_array($value) || array_diff($keys, array_keys($value)) !== [] || array_diff(array_keys($value), $keys) !== []) {
                        $fail('Keep the approved destinations in the '.$group.' configuration.');
                    }
                },
            ];
            $rules['content.'.$group.'.links.*'] = ['required', $group === 'header' ? 'array:label,visible' : 'array:label'];
            $rules['content.'.$group.'.links.*.label'] = ['required', 'string', 'max:40'];
        }
        $rules['content.header.links.*.visible'] = ['required', 'boolean:strict'];

        $settings = Validator::validate(['content' => $content], $rules)['content'];
        $errors = [];
        $media = CmsMedia::query()->findMany(array_filter(array_column($settings['branding'], 'media_id')));
        foreach ($settings['branding'] as $placement => &$image) {
            if ($image['media_id'] === null) {
                continue;
            }
            $image['media_id'] = (int) $image['media_id'];
            $asset = $media->find($image['media_id']);
            try {
                $available = $asset?->hasStoredFile() ?? false;
            } catch (FilesystemException) {
                $available = false;
            }

            if (! $available) {
                $errors['content.branding.'.$placement.'.media_id'] = 'Choose an available image from the Media Library.';
            } elseif ($placement === 'favicon' && ($asset->mime_type !== 'image/png' || ! $asset->width || $asset->width !== $asset->height)) {
                $errors['content.branding.favicon.media_id'] = 'Choose a square PNG image for the favicon.';
            }
        }
        unset($image);

        foreach ($settings['social']['profiles'] as $index => $profile) {
            if (! self::allowsProfile($profile['platform'], $profile['url'])) {
                $errors['content.social.profiles.'.$index.'.url'] = 'Enter a public HTTPS profile URL on the selected platform.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return $settings;
    }

    public static function allowsProfile(string $platform, string $url): bool
    {
        $parts = parse_url($url);

        return $parts !== false && filter_var($url, FILTER_VALIDATE_URL) !== false
            && ($parts['scheme'] ?? null) === 'https'
            && in_array(strtolower($parts['host'] ?? ''), WebsiteSettingsContent::PLATFORMS[$platform][1] ?? [], true)
            && ($parts['port'] ?? 443) === 443
            && ! isset($parts['user']) && ! isset($parts['pass'])
            && trim($parts['path'] ?? '', '/') !== '';
    }
}
