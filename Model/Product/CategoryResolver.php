<?php

namespace Stape\Gtm\Model\Product;

use Magento\Catalog\Model\ResourceModel\Category\CollectionFactory;
use Magento\Framework\App\ResourceConnection;
use Magento\Store\Model\StoreManagerInterface;

class CategoryResolver
{
    /**
     * @var CollectionFactory $categoryCollectionFactory
     */
    private $categoryCollectionFactory;

    /**
     * @var ResourceConnection $resourceConnection
     */
    private $resourceConnection;

    /**
     * @var StoreManagerInterface $storeManager
     */
    private $storeManager;

    /**
     * @var array $resolved Resolved category, or false when none, keyed by product ID
     */
    private $resolved = [];

    /**
     * Define class dependencies
     *
     * @param CollectionFactory $categoryCollectionFactory
     * @param ResourceConnection $resourceConnection
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        CollectionFactory $categoryCollectionFactory,
        ResourceConnection $resourceConnection,
        StoreManagerInterface $storeManager
    ) {
        $this->categoryCollectionFactory = $categoryCollectionFactory;
        $this->resourceConnection = $resourceConnection;
        $this->storeManager = $storeManager;
    }

    /**
     * Resolve category
     *
     * @param \Magento\Catalog\Model\Product $product
     * @return false|mixed
     */
    public function resolve($product)
    {
        if (array_key_exists((int) $product->getId(), $this->resolved)) {
            return $this->resolved[(int) $product->getId()];
        }

        $categoryCollection = clone $product->getCategoryCollection();
        $categoryCollection->clear();
        $categoryCollection->addAttributeToSort('level', $categoryCollection::SORT_ORDER_DESC)
            ->addAttributeToFilter('path', ['like' => "1/" . $product->getStore()->getRootCategoryId() . "/%"]);
        $categories = $categoryCollection->setPageSize(1)->getFirstItem()->getParentCategories();
        return end($categories);
    }

    /**
     * Resolve the categories of several products with a fixed number of queries
     *
     * Gives the same result as resolve() for each product, which then returns it without querying.
     *
     * @param iterable $products
     * @return void
     */
    public function preload($products)
    {
        $productIdsByRoot = [];
        /** @var \Magento\Catalog\Model\Product $product */
        foreach ($products as $product) {
            $productId = (int) $product->getId();
            if ($productId && !array_key_exists($productId, $this->resolved)) {
                $productIdsByRoot[(int) $product->getStore()->getRootCategoryId()][$productId] = $productId;
            }
        }

        foreach ($productIdsByRoot as $rootId => $productIds) {
            $this->resolved = $this->resolveForRoot(array_values($productIds), $rootId) + $this->resolved;
        }
    }

    /**
     * Resolve the categories of products in one store root
     *
     * @param int[] $productIds
     * @param int $rootId
     * @return array Resolved category, or false when none, keyed by product ID
     */
    private function resolveForRoot(array $productIds, $rootId)
    {
        $resolved = array_fill_keys($productIds, false);

        $connection = $this->resourceConnection->getConnection();
        $links = $connection->fetchAll(
            $connection->select()
                ->from($this->resourceConnection->getTableName('catalog_category_product'), ['product_id', 'category_id'])
                ->where('product_id IN (?)', $productIds)
        );
        if (!$links) {
            return $resolved;
        }

        $assigned = $this->categoryCollectionFactory->create()
            ->addIdFilter(array_unique(array_column($links, 'category_id')))
            ->addAttributeToFilter('path', ['like' => '1/' . $rootId . '/%'])
            ->setOrder('entity_id', 'ASC');

        $deepest = [];
        foreach ($links as $link) {
            $category = $assigned->getItemById($link['category_id']);
            $productId = (int) $link['product_id'];
            if ($category && (!isset($deepest[$productId])
                || $category->getLevel() > $deepest[$productId]->getLevel()
                || ($category->getLevel() == $deepest[$productId]->getLevel()
                    && $category->getId() < $deepest[$productId]->getId()))
            ) {
                $deepest[$productId] = $category;
            }
        }
        if (!$deepest) {
            return $resolved;
        }

        $pathIds = [];
        foreach ($deepest as $productId => $category) {
            $pathIds[$productId] = $this->getPathInStoreIds($category->getPath());
        }

        $active = $this->categoryCollectionFactory->create()
            ->setStore($this->storeManager->getStore())
            ->addAttributeToSelect('name')
            ->addAttributeToSelect('url_key')
            ->addFieldToFilter('entity_id', ['in' => array_unique(array_merge(...array_values($pathIds)))])
            ->addFieldToFilter('is_active', 1)
            ->setOrder('entity_id', 'ASC');

        foreach ($pathIds as $productId => $ids) {
            foreach ($active as $category) {
                if (in_array((int) $category->getId(), $ids, true)) {
                    $resolved[$productId] = $category;
                }
            }
        }

        return $resolved;
    }

    /**
     * Category IDs of a path below the current store root, as Category::getPathInStore() returns them
     *
     * @param string $path
     * @return int[]
     */
    private function getPathInStoreIds($path)
    {
        $storeRootId = (int) $this->storeManager->getStore()->getRootCategoryId();
        $ids = [];
        foreach (array_reverse(explode('/', (string) $path)) as $id) {
            if ((int) $id === $storeRootId) {
                break;
            }
            $ids[] = (int) $id;
        }

        return $ids;
    }
}
