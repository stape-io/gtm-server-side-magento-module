<?php

namespace Stape\Gtm\ViewModel;

use Magento\Catalog\Model\Layer;
use Magento\Catalog\Model\Layer\Resolver;
use Magento\Framework\Event\ManagerInterface;
use Magento\Framework\Pricing\PriceCurrencyInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Framework\View\Element\Block\ArgumentInterface;
use Magento\Framework\View\Layout;
use Magento\Store\Model\StoreManagerInterface;
use Stape\Gtm\Model\ConfigProvider;
use Stape\Gtm\Model\Datalayer\Formatter\Event as EventFormatter;
use Stape\Gtm\Model\Price\CatalogPrice;
use Stape\Gtm\Model\Price\CurrencyResolver;
use Stape\Gtm\Model\Datalayer\Modifier\PoolInterface;

class Category extends DatalayerAbstract implements ArgumentInterface
{
    /**
     * @var Layer $layer
     */
    private $layer;

    /** @var Layout $layout */
    private $layout;

    /**
     * @var ConfigProvider $configProvider
     */
    private $configProvider;

    /**
     * @var ManagerInterface $eventManager
     */
    private $eventManager;

    /**
     * @var CatalogPrice $catalogPrice
     */
    private $catalogPrice;

    /**
     * Define class dependencies
     *
     * @param Json $json
     * @param StoreManagerInterface $storeManager
     * @param Resolver $layerResolver
     * @param PriceCurrencyInterface $priceCurrency
     * @param Layout $layout
     * @param ConfigProvider $configProvider
     * @param ManagerInterface $eventManager
     * @param EventFormatter $eventFormatter
     * @param CurrencyResolver $currencyResolver
     * @param CatalogPrice $catalogPrice
     */
    public function __construct(
        Json $json,
        StoreManagerInterface $storeManager,
        Resolver $layerResolver,
        PriceCurrencyInterface $priceCurrency,
        Layout $layout,
        ConfigProvider $configProvider,
        ManagerInterface $eventManager,
        EventFormatter $eventFormatter,
        CurrencyResolver $currencyResolver,
        CatalogPrice $catalogPrice
    ) {
        parent::__construct($json, $eventFormatter, $storeManager, $priceCurrency, $currencyResolver);
        $this->layer = $layerResolver->get();
        $this->layout = $layout;
        $this->configProvider = $configProvider;
        $this->eventManager = $eventManager;
        $this->catalogPrice = $catalogPrice;
    }

    /**
     * Retrieve collection
     *
     * @return \Magento\Catalog\Model\ResourceModel\Product\Collection
     */
    private function prepareCollection()
    {
        /** @var \Magento\Catalog\Block\Product\ListProduct $productList */
        $productList = $this->layout->createBlock(\Magento\Catalog\Block\Product\ListProduct::class);
        $productCollection = $this->layer->getProductCollection();

        // if collection is loaded there is some third-party/custom code loading it and conflicting the Stape module
        if ($productCollection->isLoaded()) {
            return $productCollection;
        }

        // cloning to avoid interfering with original product listing
        $collection = clone $productCollection;

        $toolbar = $productList->getToolbarBlock();
        $toolbar->setCollection($collection);
        try {
            $this->eventManager->dispatch(
                'catalog_block_product_list_collection',
                ['collection' => $collection]
            );
            // phpcs:disable
        } catch (\Throwable $e) {
            // phpcs:enable
        }

        $this->applyCollectionSizeLimit($collection);

        return $collection;
    }

    /**
     * Keep only the first products of the listed page, up to the configured collection size
     *
     * @param \Magento\Catalog\Model\ResourceModel\Product\Collection $collection
     * @return void
     */
    private function applyCollectionSizeLimit($collection)
    {
        $limit = $this->configProvider->getCollectionSize();
        if ($limit <= 0) {
            return;
        }

        foreach (array_slice($collection->getItems(), $limit, null, true) as $id => $product) {
            $collection->removeItemByKey($id);
        }
    }

    /**
     * Retrieve product collection
     *
     * @return \Magento\Catalog\Model\ResourceModel\Product\Collection
     */
    public function getProductCollection()
    {
        return $this->prepareCollection();
    }

    /**
     * Retrieve category name
     *
     * @return string
     */
    public function getCategoryName()
    {
        if ($currentCategory = $this->layer->getCurrentCategory()) {
            return $currentCategory->getName();
        }

        return '';
    }

    /**
     * Preparing items
     *
     * @return array
     */
    public function prepareItems()
    {
        $collection = $this->getProductCollection();
        $items = [];
        $index = 0;
        /** @var \Magento\Catalog\Model\Product $product */
        foreach ($collection as $product) {
            $items[] = [
                'item_name' => $product->getName(),
                'item_id' => $product->getId(),
                'item_sku' => $product->getSku(),
                'item_price' => $this->formatPrice($this->catalogPrice->forProduct($product)),
                'index' => $index++
            ];
        }
        return $items;
    }

    /**
     * Retrieve event data
     */
    public function getEventData()
    {
        return [
            'event' => $this->eventFormatter->formatName('view_collection'),
            'ecomm_pagetype' => 'category',
            'ecommerce' => [
                'currency' => $this->currencyResolver->codeForStore(),
                'item_list_name' => $this->getCategoryName(),
                'items' => $this->prepareItems()
            ],
        ];
    }
}
