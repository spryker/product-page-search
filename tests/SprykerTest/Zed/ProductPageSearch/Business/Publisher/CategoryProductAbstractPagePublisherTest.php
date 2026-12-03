<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\ProductPageSearch\Business\Publisher;

use Codeception\Test\Unit;
use Spryker\Zed\Event\Business\EventFacadeInterface;
use Spryker\Zed\Product\Dependency\ProductEvents;
use Spryker\Zed\ProductPageSearch\Business\Publisher\CategoryProductAbstractPagePublisher;
use Spryker\Zed\ProductPageSearch\Business\Publisher\ProductAbstractPagePublisherInterface;
use Spryker\Zed\ProductPageSearch\ProductPageSearchConfig;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group ProductPageSearch
 * @group Business
 * @group Publisher
 * @group CategoryProductAbstractPagePublisherTest
 * Add your own group annotations below this line
 */
class CategoryProductAbstractPagePublisherTest extends Unit
{
    protected const int TIMESTAMP = 1700000000;

    /**
     * @var array<array{string, array<\Generated\Shared\Transfer\EventEntityTransfer>}>
     */
    protected array $triggeredEvents = [];

    public function testPublishWithTimestampsPublishesInPlaceWhenProductAbstractCountEqualsThreshold(): void
    {
        // Arrange
        $productAbstractIdTimestampMap = [11 => static::TIMESTAMP, 12 => static::TIMESTAMP, 13 => static::TIMESTAMP];
        $productAbstractPagePublisherMock = $this->createMock(ProductAbstractPagePublisherInterface::class);
        $productAbstractPagePublisherMock->expects($this->once())
            ->method('publishWithTimestamps')
            ->with($productAbstractIdTimestampMap);
        $categoryProductAbstractPagePublisher = $this->createCategoryProductAbstractPagePublisher($productAbstractPagePublisherMock, 3, 2);

        // Act
        $categoryProductAbstractPagePublisher->publishWithTimestamps($productAbstractIdTimestampMap);

        // Assert
        $this->assertSame([], $this->triggeredEvents);
    }

    public function testPublishWithTimestampsTriggersChunkedPublishEventsWhenProductAbstractCountExceedsThreshold(): void
    {
        // Arrange
        $productAbstractIdTimestampMap = [11 => static::TIMESTAMP, 12 => static::TIMESTAMP, 13 => static::TIMESTAMP, 14 => static::TIMESTAMP, 15 => static::TIMESTAMP];
        $productAbstractPagePublisherMock = $this->createMock(ProductAbstractPagePublisherInterface::class);
        $productAbstractPagePublisherMock->expects($this->never())->method('publishWithTimestamps');
        $productAbstractPagePublisherMock->expects($this->never())->method('publish');
        $categoryProductAbstractPagePublisher = $this->createCategoryProductAbstractPagePublisher($productAbstractPagePublisherMock, 4, 2);

        // Act
        $categoryProductAbstractPagePublisher->publishWithTimestamps($productAbstractIdTimestampMap);

        // Assert
        $this->assertSame(
            [
                [ProductEvents::PRODUCT_ABSTRACT_SEARCH_PUBLISH, [11 => static::TIMESTAMP, 12 => static::TIMESTAMP]],
                [ProductEvents::PRODUCT_ABSTRACT_SEARCH_PUBLISH, [13 => static::TIMESTAMP, 14 => static::TIMESTAMP]],
                [ProductEvents::PRODUCT_ABSTRACT_SEARCH_PUBLISH, [15 => static::TIMESTAMP]],
            ],
            $this->getTriggeredIdTimestampMaps(),
        );
    }

    public function testPublishPublishesInPlaceWhenProductAbstractCountEqualsThreshold(): void
    {
        // Arrange
        $productAbstractPagePublisherMock = $this->createMock(ProductAbstractPagePublisherInterface::class);
        $productAbstractPagePublisherMock->expects($this->once())
            ->method('publish')
            ->with([11, 12]);
        $categoryProductAbstractPagePublisher = $this->createCategoryProductAbstractPagePublisher($productAbstractPagePublisherMock, 2, 1);

        // Act
        $categoryProductAbstractPagePublisher->publish([11, 12]);

        // Assert
        $this->assertSame([], $this->triggeredEvents);
    }

    public function testPublishTriggersChunkedPublishEventsWithoutTimestampWhenProductAbstractCountExceedsThreshold(): void
    {
        // Arrange
        $productAbstractPagePublisherMock = $this->createMock(ProductAbstractPagePublisherInterface::class);
        $productAbstractPagePublisherMock->expects($this->never())->method('publish');
        $categoryProductAbstractPagePublisher = $this->createCategoryProductAbstractPagePublisher($productAbstractPagePublisherMock, 2, 2);

        // Act
        $categoryProductAbstractPagePublisher->publish([11, 12, 13]);

        // Assert
        $this->assertSame(
            [
                [ProductEvents::PRODUCT_ABSTRACT_SEARCH_PUBLISH, [11 => null, 12 => null]],
                [ProductEvents::PRODUCT_ABSTRACT_SEARCH_PUBLISH, [13 => null]],
            ],
            $this->getTriggeredIdTimestampMaps(),
        );
    }

    public function testPublishUsesChunkSizeOfOneWhenConfiguredChunkSizeIsNotPositive(): void
    {
        // Arrange
        $productAbstractPagePublisherMock = $this->createMock(ProductAbstractPagePublisherInterface::class);
        $categoryProductAbstractPagePublisher = $this->createCategoryProductAbstractPagePublisher($productAbstractPagePublisherMock, 1, 0);

        // Act
        $categoryProductAbstractPagePublisher->publish([11, 12]);

        // Assert
        $this->assertSame(
            [
                [ProductEvents::PRODUCT_ABSTRACT_SEARCH_PUBLISH, [11 => null]],
                [ProductEvents::PRODUCT_ABSTRACT_SEARCH_PUBLISH, [12 => null]],
            ],
            $this->getTriggeredIdTimestampMaps(),
        );
    }

    public function testPublishWithTimestampsPublishesMissingTimestampAsAlwaysPublishWhenProductAbstractCountEqualsThreshold(): void
    {
        // Arrange
        $productAbstractPagePublisherMock = $this->createMock(ProductAbstractPagePublisherInterface::class);
        $productAbstractPagePublisherMock->expects($this->once())
            ->method('publishWithTimestamps')
            ->with([11 => 0, 12 => static::TIMESTAMP]);
        $categoryProductAbstractPagePublisher = $this->createCategoryProductAbstractPagePublisher($productAbstractPagePublisherMock, 2, 1);

        // Act
        $categoryProductAbstractPagePublisher->publishWithTimestamps([11 => null, 12 => static::TIMESTAMP]);

        // Assert
        $this->assertSame([], $this->triggeredEvents);
    }

    public function testPublishCountsDistinctProductAbstractsWhenIdsRepeatForSeveralCategories(): void
    {
        // Arrange
        $productAbstractPagePublisherMock = $this->createMock(ProductAbstractPagePublisherInterface::class);
        $productAbstractPagePublisherMock->expects($this->once())
            ->method('publish')
            ->with([11, 12]);
        $categoryProductAbstractPagePublisher = $this->createCategoryProductAbstractPagePublisher($productAbstractPagePublisherMock, 2, 1);

        // Act
        $categoryProductAbstractPagePublisher->publish([11, 12, 11, 12, 11]);

        // Assert
        $this->assertSame([], $this->triggeredEvents);
    }

    public function testPublishTriggersOneEventPerDistinctProductAbstractWhenIdsRepeatAboveThreshold(): void
    {
        // Arrange
        $productAbstractPagePublisherMock = $this->createMock(ProductAbstractPagePublisherInterface::class);
        $productAbstractPagePublisherMock->expects($this->never())->method('publish');
        $categoryProductAbstractPagePublisher = $this->createCategoryProductAbstractPagePublisher($productAbstractPagePublisherMock, 1, 10);

        // Act
        $categoryProductAbstractPagePublisher->publish([11, 12, 11, 12]);

        // Assert
        $this->assertSame(
            [[ProductEvents::PRODUCT_ABSTRACT_SEARCH_PUBLISH, [11 => null, 12 => null]]],
            $this->getTriggeredIdTimestampMaps(),
        );
    }

    public function testPublishUsesChunkSizeOfOneWhenConfiguredChunkSizeIsNegative(): void
    {
        // Arrange
        $productAbstractPagePublisherMock = $this->createMock(ProductAbstractPagePublisherInterface::class);
        $categoryProductAbstractPagePublisher = $this->createCategoryProductAbstractPagePublisher($productAbstractPagePublisherMock, 1, -5);

        // Act
        $categoryProductAbstractPagePublisher->publish([11, 12]);

        // Assert
        $this->assertSame(
            [
                [ProductEvents::PRODUCT_ABSTRACT_SEARCH_PUBLISH, [11 => null]],
                [ProductEvents::PRODUCT_ABSTRACT_SEARCH_PUBLISH, [12 => null]],
            ],
            $this->getTriggeredIdTimestampMaps(),
        );
    }

    public function testPublishWithTimestampsAlwaysTriggersPublishEventsWhenThresholdIsZero(): void
    {
        // Arrange
        $productAbstractPagePublisherMock = $this->createMock(ProductAbstractPagePublisherInterface::class);
        $productAbstractPagePublisherMock->expects($this->never())->method('publishWithTimestamps');
        $categoryProductAbstractPagePublisher = $this->createCategoryProductAbstractPagePublisher($productAbstractPagePublisherMock, 0, 10);

        // Act
        $categoryProductAbstractPagePublisher->publishWithTimestamps([11 => static::TIMESTAMP]);

        // Assert
        $this->assertSame(
            [[ProductEvents::PRODUCT_ABSTRACT_SEARCH_PUBLISH, [11 => static::TIMESTAMP]]],
            $this->getTriggeredIdTimestampMaps(),
        );
    }

    protected function createCategoryProductAbstractPagePublisher(
        ProductAbstractPagePublisherInterface $productAbstractPagePublisher,
        int $threshold,
        int $eventChunkSize
    ): CategoryProductAbstractPagePublisher {
        $productPageSearchConfigMock = $this->createMock(ProductPageSearchConfig::class);
        $productPageSearchConfigMock->method('getCategoryProductAbstractPublishThreshold')->willReturn($threshold);
        $productPageSearchConfigMock->method('getCategoryProductAbstractPublishEventChunkSize')->willReturn($eventChunkSize);

        $eventFacadeMock = $this->createMock(EventFacadeInterface::class);
        $eventFacadeMock->method('triggerBulk')->willReturnCallback(function (string $eventName, array $eventEntityTransfers): void {
            $this->triggeredEvents[] = [$eventName, $eventEntityTransfers];
        });

        return new CategoryProductAbstractPagePublisher($productAbstractPagePublisher, $eventFacadeMock, $productPageSearchConfigMock);
    }

    /**
     * @return list<array{string, array<int, int|null>}>
     */
    protected function getTriggeredIdTimestampMaps(): array
    {
        $triggeredIdTimestampMaps = [];

        foreach ($this->triggeredEvents as [$eventName, $eventEntityTransfers]) {
            $idTimestampMap = [];

            foreach ($eventEntityTransfers as $eventEntityTransfer) {
                $idTimestampMap[$eventEntityTransfer->getIdOrFail()] = $eventEntityTransfer->getTimestamp();
            }

            $triggeredIdTimestampMaps[] = [$eventName, $idTimestampMap];
        }

        return $triggeredIdTimestampMaps;
    }
}
