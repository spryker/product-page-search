<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\ProductPageSearch\Communication\Plugin\Event\Listener;

use ArrayObject;
use Generated\Shared\Transfer\HydrateEventsRequestTransfer;
use Orm\Zed\Category\Persistence\Map\SpyCategoryNodeTableMap;
use Spryker\Zed\Event\Dependency\Plugin\EventBulkHandlerInterface;

/**
 * @method \Spryker\Zed\ProductPageSearch\Persistence\ProductPageSearchQueryContainerInterface getQueryContainer()
 * @method \Spryker\Zed\ProductPageSearch\Persistence\ProductPageSearchRepositoryInterface getRepository()
 * @method \Spryker\Zed\ProductPageSearch\Communication\ProductPageSearchCommunicationFactory getFactory()
 * @method \Spryker\Zed\ProductPageSearch\ProductPageSearchConfig getConfig()
 * @method \Spryker\Zed\ProductPageSearch\Business\ProductPageSearchFacadeInterface getFacade()
 * @method \Spryker\Zed\ProductPageSearch\Business\ProductPageSearchBusinessFactory getBusinessFactory()
 */
class ProductPageCategoryNodeSearchListener extends AbstractProductPageSearchListener implements EventBulkHandlerInterface
{
    /**
     * Specification:
     * - Publishes the product abstract pages of the category node categories and of all their descendant categories.
     * - Above {@link \Spryker\Zed\ProductPageSearch\ProductPageSearchConfig::getCategoryProductAbstractPublishThreshold()} distinct product abstracts,
     *   publishes nothing in this call. Triggers a `Product.product_abstract_search.publish` event for each product abstract instead,
     *   with the timestamp of the category node event, so the pages are published in later queue tasks.
     *
     * @api
     *
     * @param array<\Generated\Shared\Transfer\EventEntityTransfer> $eventEntityTransfers
     * @param string $eventName
     *
     * @return void
     */
    public function handleBulk(array $eventEntityTransfers, $eventName)
    {
        $categoryIdTimestampMap = $this->hydrateEventDataTransfer(
            (new HydrateEventsRequestTransfer())
                ->setEventEntities(new ArrayObject($eventEntityTransfers))
                ->setForeignKeyName(SpyCategoryNodeTableMap::COL_FK_CATEGORY),
        )->getForeignKeyTimestampMap();

        if (!$categoryIdTimestampMap) {
            return;
        }

        $relatedCategoryIds = $this->getRelatedCategoryIds(array_keys($categoryIdTimestampMap));
        $productAbstractIds = $this->getRepository()->getProductAbstractIdsByCategoryIds($relatedCategoryIds);
        if (!$productAbstractIds) {
            return;
        }

        $this->publish(array_fill_keys($productAbstractIds, min($categoryIdTimestampMap)));
    }

    /**
     * @see \Spryker\Zed\ProductPageSearch\Business\Publisher\CategoryProductAbstractPagePublisher
     *
     * @param array<int, int|null> $productAbstractIdTimestampMap
     *
     * @return void
     */
    protected function publish(array $productAbstractIdTimestampMap)
    {
        $this->getBusinessFactory()
            ->createCategoryProductAbstractPagePublisher()
            ->publishWithTimestamps($productAbstractIdTimestampMap);
    }
}
