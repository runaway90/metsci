<?php

namespace App\Doctrine;

use App\Attribute\Encrypted;
use Doctrine\Bundle\DoctrineBundle\Attribute\AsDoctrineListener;
use Doctrine\ORM\Event\PostLoadEventArgs;
use Doctrine\ORM\Event\PostPersistEventArgs;
use Doctrine\ORM\Event\PostUpdateEventArgs;
use Doctrine\ORM\Event\PrePersistEventArgs;
use Doctrine\ORM\Event\PreUpdateEventArgs;
use Doctrine\ORM\Events;
use Doctrine\ORM\Mapping as ORM;

#[AsDoctrineListener(Events::postLoad)]
#[AsDoctrineListener(Events::prePersist)]
#[AsDoctrineListener(Events::postPersist)]
#[AsDoctrineListener(Events::preUpdate)]
#[AsDoctrineListener(Events::postUpdate)]
final class EncryptionSubscriber
{
    private string $key;
    private static ?\ReflectionProperty $originalDataRef = null;

    public function __construct(string $appSecret)
    {
        $this->key = substr(hash('sha256', $appSecret, true), 0, 32);
    }

    public function postLoad(PostLoadEventArgs $args): void
    {
        $entity = $args->getObject();
        $fields = $this->findEncryptedFields($entity);
        if (!$fields) {
            return;
        }

        $uow          = $args->getObjectManager()->getUnitOfWork();
        $oid          = spl_object_id($entity);
        $ref          = $this->originalDataRef($uow);
        $originalData = $ref->getValue($uow);

        foreach ($fields as [$target, $prop, $uowKey]) {
            $value = $prop->getValue($target);
            if ($value === null) {
                continue;
            }
            $decrypted = $this->decrypt($value);
            $prop->setValue($target, $decrypted);
            // Sync UoW snapshot to avoid phantom updates
            if (isset($originalData[$oid][$uowKey])) {
                $originalData[$oid][$uowKey] = $decrypted;
            }
        }

        $ref->setValue($uow, $originalData);
    }

    public function prePersist(PrePersistEventArgs $args): void
    {
        foreach ($this->findEncryptedFields($args->getObject()) as [$target, $prop]) {
            $value = $prop->getValue($target);
            if ($value !== null) {
                $prop->setValue($target, $this->encrypt($value));
            }
        }
    }

    public function postPersist(PostPersistEventArgs $args): void
    {
        foreach ($this->findEncryptedFields($args->getObject()) as [$target, $prop]) {
            $value = $prop->getValue($target);
            if ($value !== null) {
                $prop->setValue($target, $this->decrypt($value));
            }
        }
    }

    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        foreach ($this->findEncryptedFields($entity) as [$target, $prop, $uowKey]) {
            $isDirect = $target === $entity;

            if ($isDirect) {
                if (!$args->hasChangedField($prop->getName())) {
                    continue;
                }
                $value = $args->getNewValue($prop->getName());
            } else {
                // Embeddable field: Doctrine tracks changes via the embeddable object path
                $value = $prop->getValue($target);
                // Skip if already encrypted (no actual change)
                if ($value !== null && str_starts_with($value, 'enc:')) {
                    continue;
                }
            }

            if ($value === null) {
                continue;
            }

            $encrypted = $this->encrypt($value);
            $prop->setValue($target, $encrypted);

            if ($isDirect) {
                $args->setNewValue($prop->getName(), $encrypted);
            }
        }
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        foreach ($this->findEncryptedFields($args->getObject()) as [$target, $prop]) {
            $value = $prop->getValue($target);
            if ($value !== null) {
                $prop->setValue($target, $this->decrypt($value));
            }
        }
    }

    /**
     * Returns tuples of [target object, ReflectionProperty, UoW key].
     * Scans the entity and all its #[ORM\Embedded] sub-objects.
     *
     * @return array<array{0: object, 1: \ReflectionProperty, 2: string}>
     */
    private function findEncryptedFields(object $entity): array
    {
        $results = [];

        foreach ((new \ReflectionClass($entity))->getProperties() as $prop) {
            $prop->setAccessible(true);

            if ($prop->getAttributes(Encrypted::class)) {
                $results[] = [$entity, $prop, $prop->getName()];
                continue;
            }

            if ($prop->getAttributes(ORM\Embedded::class)) {
                $embeddable = $prop->getValue($entity);
                if ($embeddable === null) {
                    continue;
                }
                foreach ((new \ReflectionClass($embeddable))->getProperties() as $embProp) {
                    $embProp->setAccessible(true);
                    if ($embProp->getAttributes(Encrypted::class)) {
                        // UoW key for embeddable fields uses dot notation: "jira.apiToken"
                        $results[] = [$embeddable, $embProp, $prop->getName() . '.' . $embProp->getName()];
                    }
                }
            }
        }

        return $results;
    }

    private function originalDataRef(object $uow): \ReflectionProperty
    {
        if (self::$originalDataRef === null) {
            $ref = new \ReflectionClass($uow);
            self::$originalDataRef = $ref->getProperty('originalEntityData');
            self::$originalDataRef->setAccessible(true);
        }
        return self::$originalDataRef;
    }

    private function encrypt(string $value): string
    {
        if (str_starts_with($value, 'enc:')) {
            return $value;
        }
        $iv        = random_bytes(16);
        $encrypted = openssl_encrypt($value, 'AES-256-CBC', $this->key, OPENSSL_RAW_DATA, $iv);
        return 'enc:' . base64_encode($iv . $encrypted);
    }

    private function decrypt(string $value): string
    {
        if (!str_starts_with($value, 'enc:')) {
            return $value;
        }
        $data = base64_decode(substr($value, 4));
        if (strlen($data) < 17) {
            return $value;
        }
        $decrypted = openssl_decrypt(
            substr($data, 16),
            'AES-256-CBC',
            $this->key,
            OPENSSL_RAW_DATA,
            substr($data, 0, 16)
        );
        return $decrypted !== false ? $decrypted : $value;
    }
}
