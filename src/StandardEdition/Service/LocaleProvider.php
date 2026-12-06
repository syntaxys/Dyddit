<?php

namespace Syntaxys\Dyddit\StandardEdition\Service;

use Symfony\Component\DependencyInjection\Attribute\Autowire;

class LocaleProvider
{
    public function __construct(
        #[Autowire('%kernel.project_dir%/translations')]
        private readonly string $translationsDir,
    ) {
    }

    /**
     * Scans translations/messages.*.yaml and returns an associative array
     * [localeCode => nativeDisplayName], e.g. ['de' => 'Deutsch', 'en' => 'English'].
     *
     * @return array<string, string>
     */
    public function getAvailableLocales(): array
    {
        $locales = [];
        $files = glob($this->translationsDir . '/messages.*.yaml') ?: [];

        foreach ($files as $file) {
            if (preg_match('/messages\.([a-zA-Z0-9_-]+)\.yaml$/', basename($file), $matches)) {
                $code = $matches[1];
                $label = \Locale::getDisplayName($code, $code) ?: strtoupper($code);
                $locales[$code] = mb_convert_case($label, MB_CASE_TITLE, 'UTF-8');
            }
        }

        if (empty($locales)) {
            $locales['de'] = 'Deutsch';
        }

        ksort($locales);

        return $locales;
    }

    /**
     * @return list<string>
     */
    public function getAvailableLocaleCodes(): array
    {
        return array_keys($this->getAvailableLocales());
    }
}
