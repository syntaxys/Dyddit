<?php

namespace Syntaxys\Dyddit\StandardEdition\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Syntaxys\Dyddit\StandardEdition\Entity\SystemSetting;

/**
 * @extends ServiceEntityRepository<SystemSetting>
 */
class SystemSettingRepository extends ServiceEntityRepository
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, SystemSetting::class);
    }

    public function get(string $key, ?string $default = null): ?string
    {
        $setting = $this->find($key);

        return $setting ? ($setting->getValue() ?? $default) : $default;
    }

    public function set(string $key, ?string $value): void
    {
        $em = $this->getEntityManager();
        $setting = $this->find($key);

        if (!$setting) {
            $setting = new SystemSetting($key, $value);
            $em->persist($setting);
        } else {
            $setting->setValue($value);
        }

        $em->flush();
    }

    /**
     * @param string[] $keys
     * @return array<string, string>
     */
    public function getMany(array $keys): array
    {
        $result = [];
        foreach ($keys as $key) {
            $result[$key] = $this->get($key, '') ?? '';
        }

        return $result;
    }
}
