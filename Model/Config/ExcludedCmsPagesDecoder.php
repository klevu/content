<?php

namespace Klevu\Content\Model\Config;

use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\Serialize\Serializer\Serialize as LegacySerializer;

/**
 * Reads the "Exclude CMS Pages from Search" config value. It is stored as JSON; values saved by earlier
 * versions with PHP serialize() are still read until the ConvertExcludedCmsPagesToJson patch rewrites them.
 * Legacy values are unserialized without classes and refused if they contain any object.
 */
class ExcludedCmsPagesDecoder
{
    /**
     * @var Json
     */
    private $json;
    /**
     * @var LegacySerializer
     */
    private $legacySerializer;

    /**
     * @param Json $json
     * @param LegacySerializer $legacySerializer
     */
    public function __construct(Json $json, LegacySerializer $legacySerializer)
    {
        $this->json = $json;
        $this->legacySerializer = $legacySerializer;
    }

    /**
     * @param mixed $value JSON or legacy serialized string
     *
     * @return array empty when the value is empty or unreadable
     */
    public function decode($value)
    {
        if (!is_string($value) || '' === $value) {
            return [];
        }
        if ($this->isJson($value)) {
            $decoded = $this->json->unserialize($value);

            return is_array($decoded) ? $decoded : [];
        }

        return $this->decodeLegacy($value) ?: [];
    }

    /**
     * @param mixed $value
     *
     * @return array|null the array from a legacy PHP serialized string, or null when the value is not one
     *                    (already JSON, empty, corrupt, not an array, or containing an object)
     */
    public function decodeLegacy($value)
    {
        if (!is_string($value) || '' === $value || $this->isJson($value)) {
            return null;
        }
        try {
            // Magento's Serialize passes allowed_classes => false, so no object of a real class is created
            $decoded = $this->legacySerializer->unserialize($value);
        } catch (\InvalidArgumentException $exception) {
            return null;
        }

        return (is_array($decoded) && !$this->containsObject($decoded)) ? $decoded : null;
    }

    /**
     * @param string $value
     *
     * @return bool
     */
    private function isJson($value)
    {
        try {
            $this->json->unserialize($value);

            return true;
        } catch (\InvalidArgumentException $exception) {
            return false;
        }
    }

    /**
     * @param array $data
     *
     * @return bool
     */
    private function containsObject(array $data)
    {
        foreach ($data as $item) {
            if (is_object($item) || (is_array($item) && $this->containsObject($item))) {
                return true;
            }
        }

        return false;
    }
}
