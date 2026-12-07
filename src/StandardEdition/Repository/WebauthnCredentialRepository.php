<?php

namespace Syntaxys\Dyddit\StandardEdition\Repository;

use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;
use Symfony\Bundle\SecurityBundle\Security;
use Syntaxys\Dyddit\StandardEdition\Entity\User;
use Syntaxys\Dyddit\StandardEdition\Entity\WebauthnCredential;
use Webauthn\Bundle\Repository\CanSaveCredentialRecord;
use Webauthn\Bundle\Repository\CredentialRecordRepositoryInterface;
use Webauthn\CredentialRecord;
use Webauthn\PublicKeyCredentialUserEntity;

/**
 * @extends ServiceEntityRepository<WebauthnCredential>
 */
class WebauthnCredentialRepository extends ServiceEntityRepository implements CredentialRecordRepositoryInterface, CanSaveCredentialRecord
{
    public function __construct(
        ManagerRegistry $registry,
        private readonly ?Security $security = null,
        private readonly ?\Symfony\Component\HttpFoundation\RequestStack $requestStack = null,
    ) {
        parent::__construct($registry, WebauthnCredential::class);
    }

    public function findOneByCredentialId(string $publicKeyCredentialId): ?CredentialRecord
    {
        $entity = $this->createQueryBuilder('c')
            ->where('c.publicKeyCredentialId = :id')
            ->setParameter('id', base64_encode($publicKeyCredentialId))
            ->getQuery()
            ->getOneOrNullResult();

        return $entity?->toCredentialRecord();
    }

    /**
     * @return CredentialRecord[]
     */
    public function findAllForUserEntity(PublicKeyCredentialUserEntity $publicKeyCredentialUserEntity): array
    {
        $entities = $this->createQueryBuilder('c')
            ->where('c.userHandle = :userHandle')
            ->setParameter('userHandle', $publicKeyCredentialUserEntity->id)
            ->getQuery()
            ->getResult();

        return array_map(
            static fn (WebauthnCredential $entity): CredentialRecord => $entity->toCredentialRecord(),
            $entities
        );
    }

    public function saveCredentialRecord(CredentialRecord $credentialRecord): void
    {
        $encodedId = base64_encode($credentialRecord->publicKeyCredentialId);
        $entity = $this->findOneBy(['publicKeyCredentialId' => $encodedId]);

        if ($entity instanceof WebauthnCredential) {
            $entity->updateFromCredentialRecord($credentialRecord);
            $entity->setLastUsedAt(new \DateTimeImmutable());
        } else {
            $entity = WebauthnCredential::fromCredentialRecord($credentialRecord);
            $currentUser = $this->security?->getUser();
            if ($currentUser instanceof User) {
                $entity->setUserHandle($currentUser->getUuid());
            }
        }

        $this->getEntityManager()->persist($entity);
        $this->getEntityManager()->flush();

        $session = $this->requestStack?->getSession();
        if ($session !== null) {
            $session->set('dyddit.current_passkey_id', $entity->getId());
        }
    }
}
