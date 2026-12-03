<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\ProductPageSearch\Business\Publisher;

use Generated\Shared\Transfer\EventEntityTransfer;
use Spryker\Zed\Event\Business\EventFacadeInterface;
use Spryker\Zed\Product\Dependency\ProductEvents;
use Spryker\Zed\ProductPageSearch\ProductPageSearchConfig;

/**
 * A category event affects every product abstract of the category and of its descendant categories.
 * For a top-level category that can be the whole catalog. Rendering all those pages in one queue task
 * makes memory grow with the catalog until the worker dies and the batch is redelivered forever.
 * Above the configured threshold the product abstracts are re-enqueued as product-level publish events
 * in chunks, so each chunk is rendered in a queue task of its own. The event keeps the timestamp of the
 * category event, so the product page freshness check still applies.
 */
class CategoryProductAbstractPagePublisher implements CategoryProductAbstractPagePublisherInterface
{
    public function __construct(
        protected ProductAbstractPagePublisherInterface $productAbstractPagePublisher,
        protected EventFacadeInterface $eventFacade,
        protected ProductPageSearchConfig $productPageSearchConfig
    ) {
    }

    /**
     * @param array<int, int|null> $productAbstractIdTimestampMap
     */
    public function publishWithTimestamps(array $productAbstractIdTimestampMap): void
    {
        if (!$this->isAboveThreshold(count($productAbstractIdTimestampMap))) {
            $this->productAbstractPagePublisher->publishWithTimestamps(
                $this->replaceMissingTimestampsWithAlwaysPublish($productAbstractIdTimestampMap),
            );

            return;
        }

        $this->triggerProductAbstractPublishEvents($productAbstractIdTimestampMap);
    }

    /**
     * @param array<int> $productAbstractIds
     */
    public function publish(array $productAbstractIds): void
    {
        $productAbstractIdTimestampMap = array_fill_keys($productAbstractIds, null);

        if (!$this->isAboveThreshold(count($productAbstractIdTimestampMap))) {
            $this->productAbstractPagePublisher->publish(array_keys($productAbstractIdTimestampMap));

            return;
        }

        $this->triggerProductAbstractPublishEvents($productAbstractIdTimestampMap);
    }

    protected function isAboveThreshold(int $productAbstractCount): bool
    {
        return $productAbstractCount > $this->productPageSearchConfig->getCategoryProductAbstractPublishThreshold();
    }

    /**
     * The freshness check of {@link \Spryker\Zed\ProductPageSearch\Persistence\ProductPageSearchRepository::getRelevantProductAbstractIdsToUpdate()}
     * skips a product abstract only for a non-empty timestamp. A missing timestamp becomes `0`,
     * which means "no freshness information, always publish". It is not a timestamp from 1970.
     *
     * @param array<int, int|null> $productAbstractIdTimestampMap
     *
     * @return array<int, int>
     */
    protected function replaceMissingTimestampsWithAlwaysPublish(array $productAbstractIdTimestampMap): array
    {
        return array_map(static fn (?int $timestamp): int => $timestamp ?? 0, $productAbstractIdTimestampMap);
    }

    /**
     * Builds one chunk at a time, so only the chunk about to be sent is held in memory.
     *
     * @param array<int, int|null> $productAbstractIdTimestampMap
     */
    protected function triggerProductAbstractPublishEvents(array $productAbstractIdTimestampMap): void
    {
        $chunkSize = max(1, $this->productPageSearchConfig->getCategoryProductAbstractPublishEventChunkSize());
        $eventEntityTransfers = [];

        foreach ($productAbstractIdTimestampMap as $idProductAbstract => $timestamp) {
            $eventEntityTransfers[] = (new EventEntityTransfer())
                ->setId($idProductAbstract)
                ->setTimestamp($timestamp);

            if (count($eventEntityTransfers) < $chunkSize) {
                continue;
            }

            $this->eventFacade->triggerBulk(ProductEvents::PRODUCT_ABSTRACT_SEARCH_PUBLISH, $eventEntityTransfers);
            $eventEntityTransfers = [];
        }

        if ($eventEntityTransfers !== []) {
            $this->eventFacade->triggerBulk(ProductEvents::PRODUCT_ABSTRACT_SEARCH_PUBLISH, $eventEntityTransfers);
        }
    }
}
