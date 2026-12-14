<?php

namespace Klevu\Content\Setup\Patch\Data;

use Klevu\Content\Helper\Data as ContentHelper;
use Klevu\Content\Model\Config\ExcludedCmsPagesDecoder;
use Magento\Framework\Setup\ModuleDataSetupInterface;
use Magento\Framework\Setup\Patch\DataPatchInterface;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Rewrites "Exclude CMS Pages from Search" values saved with PHP serialize() as JSON, in every scope.
 * Values that are already JSON, empty, unreadable or contain an object are left as they are.
 */
class ConvertExcludedCmsPagesToJson implements DataPatchInterface
{
    /**
     * @var ModuleDataSetupInterface
     */
    private $moduleDataSetup;
    /**
     * @var Json
     */
    private $json;
    /**
     * @var ExcludedCmsPagesDecoder
     */
    private $decoder;

    /**
     * @param ModuleDataSetupInterface $moduleDataSetup
     * @param Json $json
     * @param ExcludedCmsPagesDecoder $decoder
     */
    public function __construct(
        ModuleDataSetupInterface $moduleDataSetup,
        Json $json,
        ExcludedCmsPagesDecoder $decoder
    ) {
        $this->moduleDataSetup = $moduleDataSetup;
        $this->json = $json;
        $this->decoder = $decoder;
    }

    /**
     * @return $this
     */
    public function apply()
    {
        $connection = $this->moduleDataSetup->getConnection();
        $table = $this->moduleDataSetup->getTable('core_config_data');
        $rows = $connection->fetchPairs(
            $connection->select()
                ->from($table, ['config_id', 'value'])
                ->where('path = ?', ContentHelper::XML_PATH_EXCLUDEDCMS_PAGES)
        );
        foreach ($rows as $configId => $value) {
            $converted = $this->convert($value);
            if (null !== $converted) {
                $connection->update($table, ['value' => $converted], ['config_id = ?' => (int)$configId]);
            }
        }

        return $this;
    }

    /**
     * @param mixed $value
     *
     * @return string|null JSON to store, or null to leave the value unchanged
     */
    private function convert($value)
    {
        $decoded = $this->decoder->decodeLegacy($value);

        return (null === $decoded) ? null : $this->json->serialize($decoded);
    }

    /**
     * @return string[]
     */
    public static function getDependencies()
    {
        return [];
    }

    /**
     * @return string[]
     */
    public function getAliases()
    {
        return [];
    }
}
