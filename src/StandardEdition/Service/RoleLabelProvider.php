<?php

namespace Syntaxys\Dyddit\StandardEdition\Service;

use Symfony\Component\HttpFoundation\RequestStack;
use Symfony\Contracts\Translation\TranslatorInterface;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Repository\SystemSettingRepository;

class RoleLabelProvider
{
    public const DEFAULT_LABELS = [
        User::ROLE_ID_SUPER_ADMIN => 'Super-Admin',
        User::ROLE_ID_ADMIN => 'Admin',
        User::ROLE_ID_MEMBER => 'Member',
    ];

    public const DEFAULT_HIERARCHY_LABELS = [
        'level1_singular' => 'Customer',
        'level1_plural' => 'Customers',
        'level2_singular' => 'Project',
        'level2_plural' => 'Projects',
        'level3_singular' => 'Task',
        'level3_plural' => 'Tasks',
    ];

    public function __construct(
        private readonly SystemSettingRepository $settingRepository,
        private readonly TranslatorInterface $translator,
        private readonly RequestStack $requestStack,
    ) {
    }

    public function getLabel(int $roleId, ?string $locale = null): string
    {
        $loc = $this->resolveLocale($locale);
        $stored = $this->settingRepository->get($this->settingKey($roleId, $loc));
        if ($stored !== null && trim($stored) !== '') {
            return trim($stored);
        }

        if ($loc === 'de') {
            $legacy = $this->settingRepository->get($this->settingKey($roleId, null));
            if ($legacy !== null && trim($legacy) !== '') {
                return trim($legacy);
            }
        }

        $transKey = 'labels.role.' . $roleId;
        $translated = $this->translator->trans($transKey, array(), null, $loc);
        if ($translated !== $transKey && trim($translated) !== '') {
            return $translated;
        }

        return self::DEFAULT_LABELS[$roleId] ?? 'Member';
    }

    /**
     * @return array<int, string>
     */
    public function getAllLabels(?string $locale = null): array
    {
        return [
            User::ROLE_ID_SUPER_ADMIN => $this->getLabel(User::ROLE_ID_SUPER_ADMIN, $locale),
            User::ROLE_ID_ADMIN => $this->getLabel(User::ROLE_ID_ADMIN, $locale),
            User::ROLE_ID_MEMBER => $this->getLabel(User::ROLE_ID_MEMBER, $locale),
        ];
    }

    public function saveLabels(string $superAdminLabel, string $adminLabel, string $memberLabel, ?string $locale = null): void
    {
        $loc = $this->resolveLocale($locale);
        $values = [
            User::ROLE_ID_SUPER_ADMIN => mb_substr(trim($superAdminLabel), 0, 60),
            User::ROLE_ID_ADMIN => mb_substr(trim($adminLabel), 0, 60),
            User::ROLE_ID_MEMBER => mb_substr(trim($memberLabel), 0, 60),
        ];

        foreach ($values as $roleId => $label) {
            $fallback = $this->translator->trans('labels.role.' . $roleId, array(), null, $loc);
            $final = $label !== '' ? $label : $fallback;
            $this->settingRepository->set($this->settingKey($roleId, $loc), $final);
        }
    }

    public function getHierarchyLabel(string $key, ?string $locale = null): string
    {
        $loc = $this->resolveLocale($locale);
        $stored = $this->settingRepository->get($this->hierarchySettingKey($key, $loc));
        if ($stored !== null && trim($stored) !== '') {
            return trim($stored);
        }

        if ($loc === 'de') {
            $legacy = $this->settingRepository->get($this->hierarchySettingKey($key, null));
            if ($legacy !== null && trim($legacy) !== '') {
                return trim($legacy);
            }
        }

        $transKey = 'labels.hierarchy.' . $key;
        $translated = $this->translator->trans($transKey, array(), null, $loc);
        if ($translated !== $transKey && trim($translated) !== '') {
            return $translated;
        }

        return self::DEFAULT_HIERARCHY_LABELS[$key] ?? '';
    }

    /**
     * @return array<string, string>
     */
    public function getAllHierarchyLabels(?string $locale = null): array
    {
        $result = [];
        foreach (array_keys(self::DEFAULT_HIERARCHY_LABELS) as $key) {
            $result[$key] = $this->getHierarchyLabel($key, $locale);
        }

        return $result;
    }

    /**
     * @param array<string, string> $values
     */
    public function saveHierarchyLabels(array $values, ?string $locale = null): void
    {
        $loc = $this->resolveLocale($locale);
        foreach (array_keys(self::DEFAULT_HIERARCHY_LABELS) as $key) {
            $raw = isset($values[$key]) ? mb_substr(trim((string) $values[$key]), 0, 60) : '';
            $fallback = $this->translator->trans('labels.hierarchy.' . $key, array(), null, $loc);
            $this->settingRepository->set($this->hierarchySettingKey($key, $loc), $raw !== '' ? $raw : $fallback);
        }
    }

    private function resolveLocale(?string $locale): string
    {
        if ($locale !== null && $locale !== '') {
            return $locale;
        }

        $request = $this->requestStack->getCurrentRequest();
        return $request !== null ? $request->getLocale() : 'de';
    }

    private function settingKey(int $roleId, ?string $locale): string
    {
        return $locale !== null
            ? sprintf('role.%d.label.%s', $roleId, $locale)
            : sprintf('role.%d.label', $roleId);
    }

    private function hierarchySettingKey(string $key, ?string $locale): string
    {
        return $locale !== null
            ? sprintf('hierarchy.%s.%s', $key, $locale)
            : sprintf('hierarchy.%s', $key);
    }
}
