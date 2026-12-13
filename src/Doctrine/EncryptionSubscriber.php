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

#[AsDoctrineListener(Events::postLoad)]
#[AsDoctrineListener(Events::prePersist)]
#[AsDoctrineListener(Events::postPersist)]
#[AsDoctrineListener(Events::preUpdate)]
#[AsDoctrineListener(Events::postUpdate)]
final class EncryptionSubscriber
{
    private string $key;

    // Reflection accessor for UoW private $originalEntityData
    private static ?\ReflectionProperty $originalDataRef = null;

    public function __construct(string $appSecret)
    {
        $this->key = substr(hash('sha256', $appSecret, true), 0, 32);
    }

    public function postLoad(PostLoadEventArgs $args): void
    {
        $entity = $args->getObject();
        $props  = $this->getEncryptedProperties($entity);
        if (!$props) {
            return;
        }

        $uow = $args->getObjectManager()->getUnitOfWork();
        $oid = spl_object_id($entity);
        $ref = $this->originalDataRef($uow);
        $originalData = $ref->getValue($uow);

        foreach ($props as $prop) {
            $value = $prop->getValue($entity);
            if ($value === null) {
                continue;
            }
            $decrypted = $this->decrypt($value);
            $prop->setValue($entity, $decrypted);
            // Sync UoW snapshot so Doctrine doesn't treat decryption as a pending change
            if (isset($originalData[$oid][$prop->getName()])) {
                $originalData[$oid][$prop->getName()] = $decrypted;
            }
        }

        $ref->setValue($uow, $originalData);
    }

    public function prePersist(PrePersistEventArgs $args): void
    {
        foreach ($this->getEncryptedProperties($args->getObject()) as $prop) {
            $value = $prop->getValue($args->getObject());
            if ($value !== null) {
                $prop->setValue($args->getObject(), $this->encrypt($value));
            }
        }
    }

    public function postPersist(PostPersistEventArgs $args): void
    {
        foreach ($this->getEncryptedProperties($args->getObject()) as $prop) {
            $value = $prop->getValue($args->getObject());
            if ($value !== null) {
                $prop->setValue($args->getObject(), $this->decrypt($value));
            }
        }
    }

    public function preUpdate(PreUpdateEventArgs $args): void
    {
        $entity = $args->getObject();
        foreach ($this->getEncryptedProperties($entity) as $prop) {
            $fieldName = $prop->getName();
            if (!$args->hasChangedField($fieldName)) {
                continue;
            }
            $newValue = $args->getNewValue($fieldName);
            if ($newValue === null) {
                continue;
            }
            $encrypted = $this->encrypt($newValue);
            $prop->setValue($entity, $encrypted);
            $args->setNewValue($fieldName, $encrypted);
        }
    }

    public function postUpdate(PostUpdateEventArgs $args): void
    {
        foreach ($this->getEncryptedProperties($args->getObject()) as $prop) {
            $value = $prop->getValue($args->getObject());
            if ($value !== null) {
                $prop->setValue($args->getObject(), $this->decrypt($value));
            }
        }
    }

    /** @return \ReflectionProperty[] */
    private function getEncryptedProperties(object $entity): array
    {
        $props = [];
        foreach ((new \ReflectionClass($entity))->getProperties() as $prop) {
            if ($prop->getAttributes(Encrypted::class)) {
                $prop->setAccessible(true);
                $props[] = $prop;
            }
        }
        return $props;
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
            return $value; // Legacy plaintext — returned as-is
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
