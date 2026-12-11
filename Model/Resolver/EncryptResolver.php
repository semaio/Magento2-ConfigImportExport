<?php
/**
 * Copyright © semaio GmbH. All rights reserved.
 * See LICENSE.md bundled with this module for license details.
 */

namespace Semaio\ConfigImportExport\Model\Resolver;

use Magento\Framework\Encryption\EncryptorInterface;
use Semaio\ConfigImportExport\Exception\UnresolveableValueException;

class EncryptResolver extends AbstractResolver
{
    /**
     * @var EncryptorInterface
     */
    private $encryptor;

    public function __construct(EncryptorInterface $encryptor)
    {
        $this->encryptor = $encryptor;
    }

    /**
     * Resolve the config value if wrapped with '%encrypt(value)%', this method encrypts the value.
     *
     * @param string|null $value
     * @param string|null $configPath
     *
     * @return string|null
     *
     * @throws UnresolveableValueException
     */
    public function resolve($value, $configPath = null)
    {
        if ($value === null) {
            return null;
        }

        $value = (string)$value;
        if ($value === '%encrypt()%') {
            throw new UnresolveableValueException('Please specify a valid value to encrypt.');
        }

        // The "s" modifier lets the value span several lines, e.g. a certificate or a private key.
        $valueToEncrypt = preg_replace_callback(
            '/\%encrypt\((.+)\)\%/s',
            function ($matches) {
                return $matches[1];
            },
            $value,
            -1,
            $replacements
        );

        // A placeholder that is opened but never closed would be encrypted together with the value.
        if ($replacements === 0 && $this->supports($value)) {
            throw new UnresolveableValueException('Please specify a valid value to encrypt.');
        }

        return $this->encryptor->encrypt($valueToEncrypt);
    }

    /**
     * @inheritDoc
     */
    public function supports($value, $configPath = null): bool
    {
        return str_starts_with((string) $value, '%encrypt(');
    }
}
