<?php

namespace App\Support;

final class PracticePageContent extends CmsPageContent
{
    public const POLICY_KEYS = ['check-in', 'cancellations', 'telehealth', 'medication', 'laboratory', 'communications', 'records', 'dismissal', 'privacy'];

    private readonly array $definition;

    public function __construct(private readonly string $page)
    {
        $this->definition = config('practice-pages')[$page] ?? abort(404);
    }

    /** @return list<string> */
    public static function slugs(): array
    {
        return ['telepsychiatry', 'patient-information', 'office-fees-policies'];
    }

    public function slug(): string
    {
        return $this->page;
    }

    public function title(): string
    {
        return $this->definition['title'];
    }

    public function sections(): array
    {
        return $this->definition['sections'];
    }

    public function approved(): array
    {
        $content = $this->definition['content'];

        if ($this->page === 'office-fees-policies') {
            $content['fees']['paragraphs'] = PracticePolicyCatalog::officeFees();
            $content['policies']['order'] = self::POLICY_KEYS;
            $content['policies']['entries'] = array_map(
                fn (array $policy): array => [
                    'title' => $policy['title'],
                    'summary' => $policy['summary'],
                    'visible' => true,
                    'sections' => $policy['sections'],
                ],
                self::policyCatalog(),
            );
        }

        return $content;
    }

    /** @return array<string, array<string, mixed>> */
    public static function policyCatalog(): array
    {
        return array_combine(self::POLICY_KEYS, PracticePolicyCatalog::all());
    }

    protected function publicViewData(array $content, bool $preview): array
    {
        if ($this->page === 'patient-information') {
            return ['patientPortalUrl' => app(TebraIntegration::class)->portalUrl(), 'interactivePreview' => $preview];
        }

        if ($this->page !== 'office-fees-policies') {
            return [];
        }

        $listing = $content['policies'];
        $catalog = self::policyCatalog();
        $policies = [];

        foreach ($listing['order'] as $key) {
            $policy = $listing['entries'][$key];
            if ($policy['visible']) {
                $policies[] = $policy + ['icon' => $catalog[$key]['icon']];
            }
        }

        return [
            'officeFees' => $content['fees']['paragraphs'],
            'policies' => $policies,
            'interactivePreview' => $preview,
        ];
    }
}
