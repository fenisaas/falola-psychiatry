<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class AppointmentIntegrationConfiguration implements CmsPageConfiguration
{
    public const SCHEDULER_HOST = 'd2oe0ra32qx05a.cloudfront.net';

    public const PORTAL_HOST = 'portal.kareo.com';

    public function validate(mixed $content, bool $publishing = false): array
    {
        $validated = Validator::validate(['content' => $content], [
            'content' => ['required', 'array:scheduling,portal,embed,fallback'],
            'content.scheduling' => ['required', 'array:url'],
            'content.scheduling.url' => ['required', 'string', 'max:500'],
            'content.portal' => ['required', 'array:url'],
            'content.portal.url' => ['required', 'string', 'max:500'],
            'content.embed' => ['required', 'array:mode,timeout_ms'],
            'content.embed.mode' => ['required', Rule::in(['iframe', 'external'])],
            'content.embed.timeout_ms' => ['required', 'integer', 'between:3000,30000'],
            'content.fallback' => ['required', 'array:url'],
            'content.fallback.url' => ['present', 'nullable', 'string', 'max:500'],
        ])['content'];

        $errors = [];
        foreach (['scheduling', 'portal', 'fallback'] as $section) {
            $url = $validated[$section]['url'];
            if ($url === null && $section === 'fallback') {
                continue;
            }
            if ($this->destination($url, portal: $section === 'portal') === null) {
                $errors['content.'.$section.'.url'] = $section === 'portal'
                    ? 'Use the approved HTTPS Tebra patient portal login page.'
                    : 'Use the approved HTTPS Tebra scheduler with its practice key.';
            }
        }
        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        return [
            'scheduling' => ['url' => $validated['scheduling']['url']],
            'portal' => ['url' => $validated['portal']['url']],
            'embed' => ['mode' => $validated['embed']['mode'], 'timeout_ms' => (int) $validated['embed']['timeout_ms']],
            'fallback' => ['url' => $validated['fallback']['url']],
        ];
    }

    public function destination(mixed $url, bool $portal): ?string
    {
        if (! is_string($url) || strlen($url) > 500 || filter_var($url, FILTER_VALIDATE_URL) === false || str_contains($url, '\\')) {
            return null;
        }

        $parts = parse_url($url);
        if ($parts === false || ($parts['scheme'] ?? null) !== 'https'
            || strtolower($parts['host'] ?? '') !== ($portal ? self::PORTAL_HOST : self::SCHEDULER_HOST)
            || ($parts['port'] ?? 443) !== 443
            || isset($parts['user']) || isset($parts['pass']) || isset($parts['fragment'])) {
            return null;
        }

        $path = $parts['path'] ?? '';
        $safe = $portal
            ? in_array($path, ['/pp-webapp/app/new/login', '/pp-webapp/app/new/login/'], true) && ! isset($parts['query'])
            : in_array($path, ['', '/'], true) && preg_match('/\ApracticeKey=[A-Za-z0-9_-]{1,100}\z/', $parts['query'] ?? '') === 1;

        return $safe ? $url : null;
    }
}
