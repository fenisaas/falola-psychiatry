<?php

namespace App\Support;

use Illuminate\Support\Facades\Validator;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;

final class ContactInformationConfiguration implements CmsPageConfiguration
{
    private const PHONE = '/\A\+[1-9][0-9]{6,14}\z/';

    private const PHONE_LABEL = '/\A\+?[0-9][0-9 .()-]*[0-9)]\z|\A\([0-9]+\)[0-9 .()-]*[0-9)]\z/';

    public static function validPhone(mixed $number, mixed $label): bool
    {
        if (! is_string($number) || preg_match(self::PHONE, $number) !== 1
            || ! is_string($label) || strlen($label) > 32 || preg_match(self::PHONE_LABEL, $label) !== 1) {
            return false;
        }

        $digits = preg_replace('/\D/', '', $label);

        return '+'.$digits === $number
            || (preg_match('/\A\+1[0-9]{10}\z/', $number) === 1 && '+1'.$digits === $number && ! str_starts_with($label, '+'));
    }

    public function validate(mixed $content, bool $publishing = false): array
    {
        $requiredText = ['required', 'string', 'max:120', 'not_regex:/[\x00-\x1F\x7F]/u'];
        $optionalText = ['present', 'nullable', 'string', 'max:120', 'not_regex:/[\x00-\x1F\x7F]/u'];
        $validated = Validator::validate(['content' => $content], [
            'content' => ['required', 'array:contact,location,hours,map,display'],
            'content.contact' => ['required', 'array:phone,phone_label,email,fax'],
            'content.contact.phone' => ['required', 'string', 'regex:'.self::PHONE],
            'content.contact.phone_label' => ['required', 'string', 'max:32', 'regex:'.self::PHONE_LABEL],
            'content.contact.email' => ['present', 'nullable', 'string', 'max:254', 'email:rfc', 'regex:/\A[a-zA-Z0-9._+-]+@[a-zA-Z0-9.-]+\z/'],
            'content.contact.fax' => ['present', 'nullable', 'string', 'max:32', 'regex:'.self::PHONE_LABEL],
            'content.location' => ['required', 'array:label,street,suite,city,region,postal_code,country,guidance'],
            'content.location.label' => $requiredText,
            'content.location.street' => $requiredText,
            'content.location.suite' => $optionalText,
            'content.location.city' => $requiredText,
            'content.location.region' => $requiredText,
            'content.location.postal_code' => $requiredText,
            'content.location.country' => $optionalText,
            'content.location.guidance' => ['present', 'nullable', 'string', 'max:500'],
            'content.hours' => ['required', 'array:guidance,timezone,days'],
            'content.hours.guidance' => ['present', 'nullable', 'string', 'max:500'],
            'content.hours.timezone' => ['present', 'nullable', 'timezone'],
            'content.hours.days' => ['required', 'array', 'list', 'size:7'],
            'content.hours.days.*' => ['required', 'array:status,opens,closes'],
            'content.hours.days.*.status' => ['required', Rule::in(['unconfigured', 'open', 'closed'])],
            'content.hours.days.*.opens' => ['present', 'nullable', 'date_format:H:i'],
            'content.hours.days.*.closes' => ['present', 'nullable', 'date_format:H:i'],
            'content.map' => ['required', 'array:show_map,show_directions,confirmed_address'],
            'content.map.show_map' => ['required', 'boolean'],
            'content.map.show_directions' => ['required', 'boolean'],
            'content.map.confirmed_address' => ['present', 'nullable', 'string', 'max:700'],
            'content.display' => ['required', 'array:show_email,show_fax,phone_heading,email_heading,visit_heading,directions_label'],
            'content.display.show_email' => ['required', 'boolean'],
            'content.display.show_fax' => ['required', 'boolean'],
            'content.display.phone_heading' => $requiredText,
            'content.display.email_heading' => $requiredText,
            'content.display.visit_heading' => $requiredText,
            'content.display.directions_label' => $requiredText,
        ])['content'];

        $contact = $validated['contact'];
        $errors = self::validPhone($contact['phone'], $contact['phone_label']) ? [] : ['content.contact.phone_label' => 'The displayed number must match the number used for calls.'];
        if ($contact['fax'] !== null && preg_match('/\A[0-9]{7,15}\z/', preg_replace('/\D/', '', $contact['fax'])) !== 1) {
            $errors['content.contact.fax'] = 'Enter a complete fax number.';
        }
        foreach ($validated['hours']['days'] as $index => &$day) {
            if ($day['status'] !== 'open') {
                $day['opens'] = $day['closes'] = null;
            } elseif ($day['opens'] === null || $day['closes'] === null || $day['opens'] >= $day['closes']) {
                $errors['content.hours.days.'.$index.'.closes'] = 'Enter an opening time and a later closing time on the same day.';
            }
            if ($day['status'] !== 'unconfigured' && $validated['hours']['timezone'] === null) {
                $errors['content.hours.timezone'] = 'Confirm the practice timezone before entering office hours.';
            }
        }
        unset($day);

        $address = ContactInformationContent::address($validated['location'])['full'];
        if ($validated['map']['confirmed_address'] !== $address) {
            $validated['map']['confirmed_address'] = null;
            if ($publishing) {
                $errors['content.map.confirmed_address'] = 'Confirm the map and directions match the office address.';
            }
        }

        if ($errors !== []) {
            throw ValidationException::withMessages($errors);
        }

        foreach (['map' => ['show_map', 'show_directions'], 'display' => ['show_email', 'show_fax']] as $section => $fields) {
            foreach ($fields as $field) {
                $validated[$section][$field] = (bool) $validated[$section][$field];
            }
        }

        return $validated;
    }
}
