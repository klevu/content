<?php

namespace Klevu\Content\Model\Config\Backend;

use Klevu\Content\Model\Config\ExcludedCmsPagesDecoder;
use Magento\Framework\App\Cache\TypeListInterface;
use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\App\Config\Value as ConfigValue;
use Magento\Framework\Data\Collection\AbstractDb;
use Magento\Framework\Model\Context;
use Magento\Framework\Model\ResourceModel\AbstractResource;
use Magento\Framework\Registry;
use Magento\Framework\Serialize\Serializer\Json;

/**
 * Saves "Exclude CMS Pages from Search" as JSON and still reads values saved with PHP serialize()
 */
class ExcludedCmsPages extends ConfigValue
{
    /**
     * @var Json
     */
    private $json;
    /**
     * @var ExcludedCmsPagesDecoder
     */
    private $decoder;

    /**
     * @param Context $context
     * @param Registry $registry
     * @param ScopeConfigInterface $config
     * @param TypeListInterface $cacheTypeList
     * @param Json $json
     * @param ExcludedCmsPagesDecoder $decoder
     * @param AbstractResource|null $resource
     * @param AbstractDb|null $resourceCollection
     * @param array $data
     */
    public function __construct(
        Context $context,
        Registry $registry,
        ScopeConfigInterface $config,
        TypeListInterface $cacheTypeList,
        Json $json,
        ExcludedCmsPagesDecoder $decoder,
        ?AbstractResource $resource = null,
        ?AbstractDb $resourceCollection = null,
        array $data = []
    ) {
        $this->json = $json;
        $this->decoder = $decoder;
        parent::__construct($context, $registry, $config, $cacheTypeList, $resource, $resourceCollection, $data);
    }

    /**
     * @return void
     */
    protected function _afterLoad()
    {
        $value = $this->getValue();
        if (is_array($value)) {
            return;
        }
        $this->setValue($this->decoder->decode($value) ?: false);
    }

    /**
     * @return $this
     */
    public function beforeSave()
    {
        $value = $this->getValue();
        if (is_array($value)) {
            unset($value['__empty']);
            $this->setValue($this->json->serialize($value));
        }

        return parent::beforeSave();
    }
}
