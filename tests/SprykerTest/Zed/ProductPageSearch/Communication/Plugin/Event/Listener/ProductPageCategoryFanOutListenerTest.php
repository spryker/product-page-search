<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\ProductPageSearch\Communication\Plugin\Event\Listener;

use Codeception\Stub;
use Codeception\Test\Unit;
use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\EventEntityTransfer;
use Generated\Shared\Transfer\StoreRelationTransfer;
use Orm\Zed\Category\Persistence\Map\SpyCategoryNodeTableMap;
use Orm\Zed\Category\Persistence\Map\SpyCategoryTableMap;
use Orm\Zed\ProductPageSearch\Persistence\Map\SpyProductAbstractPageSearchTableMap;
use Orm\Zed\ProductPageSearch\Persistence\SpyProductAbstractPageSearchQuery;
use Propel\Runtime\ActiveQuery\Criteria;
use ReflectionClass;
use Spryker\Shared\ProductPageSearch\ProductPageSearchConfig;
use Spryker\Zed\Category\Dependency\CategoryEvents;
use Spryker\Zed\Event\Business\EventFacadeInterface;
use Spryker\Zed\Product\Dependency\ProductEvents;
use Spryker\Zed\ProductPageSearch\Business\ProductPageSearchBusinessFactory;
use Spryker\Zed\ProductPageSearch\Business\ProductPageSearchFacade;
use Spryker\Zed\ProductPageSearch\Communication\Plugin\Event\Listener\ProductPageCategoryNodeSearchListener;
use Spryker\Zed\ProductPageSearch\Communication\Plugin\Event\Listener\ProductPageCategorySearchListener;
use Spryker\Zed\ProductPageSearch\Communication\Plugin\Event\Listener\ProductPageProductAbstractPublishListener;
use Spryker\Zed\ProductPageSearch\Communication\Plugin\PageDataExpander\ProductCategoryPageDataExpanderPlugin;
use Spryker\Zed\ProductPageSearch\Communication\Plugin\Publisher\CategoryStore\CategoryStoreProductAbstractPageSearchWritePublisherPlugin;
use Spryker\Zed\ProductPageSearch\Dependency\Facade\ProductPageSearchToSearchBridge;
use Spryker\Zed\ProductPageSearch\ProductPageSearchConfig as ProductPageSearchModuleConfig;
use Spryker\Zed\ProductPageSearch\ProductPageSearchDependencyProvider;
use SprykerTest\Zed\ProductPageSearch\ProductPageSearchCommunicationTester;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group ProductPageSearch
 * @group Communication
 * @group Plugin
 * @group Event
 * @group Listener
 * @group ProductPageCategoryFanOutListenerTest
 * Add your own group annotations below this line
 */
class ProductPageCategoryFanOutListenerTest extends Unit
{
    /**
     * @uses \Orm\Zed\Category\Persistence\Map\SpyCategoryStoreTableMap::COL_FK_CATEGORY
     */
    protected const string COL_CATEGORY_STORE_FK_CATEGORY = 'spy_category_store.fk_category';

    protected const int NUMBER_OF_PRODUCT_ABSTRACTS = 3;

    protected const int TIMESTAMP = 1700000000;

    protected const string UPDATED_AT_BEFORE_TIMESTAMP = '2020-01-01 00:00:00';

    protected const string UPDATED_AT_AFTER_TIMESTAMP = '2025-01-01 00:00:00';

    protected const string STRUCTURED_DATA_MARKER = '{"marker":"not-republished"}';

    protected ProductPageSearchCommunicationTester $tester;

    protected CategoryTransfer $categoryTransfer;

    /**
     * @var list<int>
     */
    protected array $productAbstractIds = [];

    /**
     * @var list<array{string, array<\Generated\Shared\Transfer\EventEntityTransfer>}>
     */
    protected array $triggeredEvents = [];

    protected int $threshold = 0;

    protected int $eventChunkSize = 0;

    protected function setUp(): void
    {
        parent::setUp();

        // An earlier test in the same process can leave a category tree cached without the category created below.
        $this->resetCategoryTreeCache();

        $localeTransfer = $this->tester->getLocator()->locale()->facade()->getCurrentLocale();
        $this->categoryTransfer = $this->tester->haveLocalizedCategory(['locale' => $localeTransfer]);

        for ($index = 0; $index < static::NUMBER_OF_PRODUCT_ABSTRACTS; $index++) {
            $this->productAbstractIds[] = $this->haveSearchableProductAbstract([$localeTransfer]);
        }

        $this->tester->getLocator()->productCategory()->facade()->createProductCategoryMappings(
            $this->categoryTransfer->getIdCategoryOrFail(),
            $this->productAbstractIds,
        );

        $this->tester->setDependency(ProductPageSearchDependencyProvider::FACADE_SEARCH, Stub::make(
            ProductPageSearchToSearchBridge::class,
            [
                'transformPageMapToDocumentByMapperName' => function () {
                    return [];
                },
            ],
        ));
        $this->tester->cleanUpProcessedAbstractProductIds();

        SpyProductAbstractPageSearchQuery::create()->filterByFkProductAbstract_In($this->productAbstractIds)->delete();
    }

    protected function _after(): void
    {
        parent::_after();

        $this->resetCategoryTreeCache();
    }

    protected function resetCategoryTreeCache(): void
    {
        $reflectionClass = new ReflectionClass(ProductCategoryPageDataExpanderPlugin::class);
        $reflectionClass->getProperty('categoryTree')->setValue(null);
    }

    public function testCategorySearchListenerPublishesInPlaceWhenProductAbstractCountIsWithinThreshold(): void
    {
        // Arrange
        $this->mockFanOutConfig(static::NUMBER_OF_PRODUCT_ABSTRACTS, 1);
        $productPageCategorySearchListener = new ProductPageCategorySearchListener();
        $productPageCategorySearchListener->setBusinessFactory($this->createBusinessFactory());

        // Act
        $productPageCategorySearchListener->handleBulk([$this->createCategoryEventEntityTransfer()], CategoryEvents::ENTITY_SPY_CATEGORY_UPDATE);

        // Assert
        $this->assertSame([], $this->triggeredEvents);
        $this->assertSame($this->productAbstractIds, $this->getPublishedProductAbstractIds());
    }

    public function testCategorySearchListenerTriggersChunkedPublishEventsWhenProductAbstractCountExceedsThreshold(): void
    {
        // Arrange
        $this->mockFanOutConfig(static::NUMBER_OF_PRODUCT_ABSTRACTS - 1, 2);
        $productPageCategorySearchListener = new ProductPageCategorySearchListener();
        $productPageCategorySearchListener->setBusinessFactory($this->createBusinessFactory());

        // Act
        $productPageCategorySearchListener->handleBulk([$this->createCategoryEventEntityTransfer()], CategoryEvents::ENTITY_SPY_CATEGORY_UPDATE);

        // Assert
        $this->assertSame([], $this->getPublishedProductAbstractIds());
        $this->assertTriggeredPublishEvents([2, 1], static::TIMESTAMP);
    }

    public function testCategoryNodeSearchListenerPublishesInPlaceWhenProductAbstractCountIsWithinThreshold(): void
    {
        // Arrange
        $this->mockFanOutConfig(static::NUMBER_OF_PRODUCT_ABSTRACTS, 1);
        $productPageCategoryNodeSearchListener = new ProductPageCategoryNodeSearchListener();
        $productPageCategoryNodeSearchListener->setBusinessFactory($this->createBusinessFactory());

        // Act
        $productPageCategoryNodeSearchListener->handleBulk([$this->createCategoryNodeEventEntityTransfer()], CategoryEvents::ENTITY_SPY_CATEGORY_NODE_UPDATE);

        // Assert
        $this->assertSame([], $this->triggeredEvents);
        $this->assertSame($this->productAbstractIds, $this->getPublishedProductAbstractIds());
    }

    public function testCategoryNodeSearchListenerTriggersChunkedPublishEventsWhenProductAbstractCountExceedsThreshold(): void
    {
        // Arrange
        $this->mockFanOutConfig(1, 1);
        $productPageCategoryNodeSearchListener = new ProductPageCategoryNodeSearchListener();
        $productPageCategoryNodeSearchListener->setBusinessFactory($this->createBusinessFactory());

        // Act
        $productPageCategoryNodeSearchListener->handleBulk([$this->createCategoryNodeEventEntityTransfer()], CategoryEvents::ENTITY_SPY_CATEGORY_NODE_UPDATE);

        // Assert
        $this->assertSame([], $this->getPublishedProductAbstractIds());
        $this->assertTriggeredPublishEvents([1, 1, 1], static::TIMESTAMP);
    }

    public function testCategoryStorePublisherPluginPublishesInPlaceWhenProductAbstractCountIsWithinThreshold(): void
    {
        // Arrange
        $this->mockFanOutConfig(static::NUMBER_OF_PRODUCT_ABSTRACTS, 1);
        $categoryStorePublisherPlugin = new CategoryStoreProductAbstractPageSearchWritePublisherPlugin();
        $categoryStorePublisherPlugin->setFacade($this->createFacade());

        // Act
        $categoryStorePublisherPlugin->handleBulk([$this->createCategoryStoreEventEntityTransfer()], ProductPageSearchConfig::ENTITY_SPY_CATEGORY_STORE_UPDATE);

        // Assert
        $this->assertSame([], $this->triggeredEvents);
        $this->assertSame($this->productAbstractIds, $this->getPublishedProductAbstractIds());
    }

    public function testCategoryStorePublisherPluginTriggersChunkedPublishEventsWhenProductAbstractCountExceedsThreshold(): void
    {
        // Arrange
        $this->mockFanOutConfig(static::NUMBER_OF_PRODUCT_ABSTRACTS - 1, 2);
        $categoryStorePublisherPlugin = new CategoryStoreProductAbstractPageSearchWritePublisherPlugin();
        $categoryStorePublisherPlugin->setFacade($this->createFacade());

        // Act
        $categoryStorePublisherPlugin->handleBulk([$this->createCategoryStoreEventEntityTransfer()], ProductPageSearchConfig::ENTITY_SPY_CATEGORY_STORE_UPDATE);

        // Assert
        $this->assertSame([], $this->getPublishedProductAbstractIds());
        $this->assertTriggeredPublishEvents([2, 1], null);
    }

    public function testProductAbstractPublishListenerRepublishesOnlyPagesOlderThanCategoryEventTimestampWhenFannedOut(): void
    {
        // Arrange
        $this->havePublishedPagesWithMarker([$this->productAbstractIds[0]], static::UPDATED_AT_BEFORE_TIMESTAMP);
        $this->havePublishedPagesWithMarker(array_slice($this->productAbstractIds, 1), static::UPDATED_AT_AFTER_TIMESTAMP);
        $this->fanOutCategoryEvent();

        // Act
        $this->handleTriggeredEventsWithProductAbstractPublishListener();

        // Assert
        $this->assertSame([$this->productAbstractIds[0]], $this->getProductAbstractIdsWithoutMarker());
    }

    public function testProductAbstractPublishListenerRepublishesAllPagesWhenFannedOutEventsCarryNoTimestamp(): void
    {
        // Arrange
        $this->havePublishedPagesWithMarker($this->productAbstractIds, static::UPDATED_AT_AFTER_TIMESTAMP);
        $this->fanOutCategoryStoreEvent();

        // Act
        $this->handleTriggeredEventsWithProductAbstractPublishListener();

        // Assert
        $this->assertSame($this->productAbstractIds, $this->getProductAbstractIdsWithoutMarker());
    }

    /**
     * @param list<\Generated\Shared\Transfer\LocaleTransfer> $localeTransfers
     */
    protected function haveSearchableProductAbstract(array $localeTransfers): int
    {
        $productConcreteTransfer = $this->tester->haveFullProduct();
        $productAbstractTransfer = $this->tester->getProductFacade()->findProductAbstractById($productConcreteTransfer->getFkProductAbstractOrFail());

        if ($productAbstractTransfer === null) {
            $this->fail('The product abstract of the generated product is not found.');
        }

        $localizedAttributes = $this->tester->generateLocalizedAttributes();

        $this->tester->addLocalizedAttributesToProductAbstract($productAbstractTransfer, $localizedAttributes);
        $this->tester->addLocalizedAttributesToProductConcrete($productConcreteTransfer, $localizedAttributes);
        $productAbstractTransfer->setStoreRelation((new StoreRelationTransfer())->setIdStores($this->getStoreIdsWithCurrency()));
        $this->tester->getProductFacade()->saveProductAbstract($productAbstractTransfer);
        $this->tester->getLocator()->productSearch()->facade()->activateProductSearch($productConcreteTransfer->getIdProductConcreteOrFail(), $localeTransfers);

        return $productAbstractTransfer->getIdProductAbstractOrFail();
    }

    /**
     * @return list<int>
     */
    protected function getStoreIdsWithCurrency(): array
    {
        $storeIds = [];

        foreach ($this->tester->getLocator()->store()->facade()->getAllStores() as $storeTransfer) {
            if ($storeTransfer->getDefaultCurrencyIsoCode() === null) {
                continue;
            }

            $storeIds[] = $storeTransfer->getIdStoreOrFail();
        }

        return $storeIds;
    }

    protected function mockFanOutConfig(int $threshold, int $eventChunkSize): void
    {
        $this->threshold = $threshold;
        $this->eventChunkSize = $eventChunkSize;
    }

    protected function createConfigMock(): ProductPageSearchModuleConfig
    {
        $productPageSearchConfigMock = $this->getMockBuilder(ProductPageSearchModuleConfig::class)
            ->onlyMethods(['isSendingToQueue', 'getCategoryProductAbstractPublishThreshold', 'getCategoryProductAbstractPublishEventChunkSize'])
            ->getMock();
        $productPageSearchConfigMock->method('isSendingToQueue')->willReturn(false);
        $productPageSearchConfigMock->method('getCategoryProductAbstractPublishThreshold')->willReturn($this->threshold);
        $productPageSearchConfigMock->method('getCategoryProductAbstractPublishEventChunkSize')->willReturn($this->eventChunkSize);

        return $productPageSearchConfigMock;
    }

    protected function createBusinessFactory(): ProductPageSearchBusinessFactory
    {
        $productPageSearchBusinessFactory = new class ($this->createEventFacadeMock()) extends ProductPageSearchBusinessFactory {
            public function __construct(protected EventFacadeInterface $eventFacadeMock)
            {
            }

            public function getEventFacade(): EventFacadeInterface
            {
                return $this->eventFacadeMock;
            }
        };
        $productPageSearchBusinessFactory->setConfig($this->createConfigMock());

        return $productPageSearchBusinessFactory;
    }

    protected function createFacade(): ProductPageSearchFacade
    {
        $productPageSearchFacade = new ProductPageSearchFacade();
        $productPageSearchFacade->setFactory($this->createBusinessFactory());

        return $productPageSearchFacade;
    }

    protected function createEventFacadeMock(): EventFacadeInterface
    {
        $eventFacadeMock = $this->createMock(EventFacadeInterface::class);
        $eventFacadeMock->method('triggerBulk')->willReturnCallback(function (string $eventName, array $eventEntityTransfers): void {
            $this->triggeredEvents[] = [$eventName, $eventEntityTransfers];
        });

        return $eventFacadeMock;
    }

    protected function createCategoryEventEntityTransfer(): EventEntityTransfer
    {
        return (new EventEntityTransfer())
            ->setId($this->categoryTransfer->getIdCategoryOrFail())
            ->setTimestamp(static::TIMESTAMP)
            ->setModifiedColumns([SpyCategoryTableMap::COL_IS_ACTIVE]);
    }

    protected function createCategoryNodeEventEntityTransfer(): EventEntityTransfer
    {
        return (new EventEntityTransfer())
            ->setTimestamp(static::TIMESTAMP)
            ->setForeignKeys([SpyCategoryNodeTableMap::COL_FK_CATEGORY => $this->categoryTransfer->getIdCategoryOrFail()]);
    }

    protected function createCategoryStoreEventEntityTransfer(): EventEntityTransfer
    {
        return (new EventEntityTransfer())
            ->setForeignKeys([static::COL_CATEGORY_STORE_FK_CATEGORY => $this->categoryTransfer->getIdCategoryOrFail()]);
    }

    /**
     * @return list<int>
     */
    protected function getPublishedProductAbstractIds(): array
    {
        $productAbstractIds = SpyProductAbstractPageSearchQuery::create()
            ->filterByFkProductAbstract_In($this->productAbstractIds)
            ->select([SpyProductAbstractPageSearchTableMap::COL_FK_PRODUCT_ABSTRACT])
            ->distinct()
            ->find()
            ->getData();

        $productAbstractIds = array_map('intval', $productAbstractIds);
        sort($productAbstractIds);

        return $productAbstractIds;
    }

    /**
     * @param list<int> $expectedChunkSizes
     */
    protected function assertTriggeredPublishEvents(array $expectedChunkSizes, ?int $expectedTimestamp): void
    {
        $chunkSizes = [];
        $productAbstractIds = [];

        foreach ($this->triggeredEvents as [$eventName, $eventEntityTransfers]) {
            $this->assertSame(ProductEvents::PRODUCT_ABSTRACT_SEARCH_PUBLISH, $eventName);
            $chunkSizes[] = count($eventEntityTransfers);

            foreach ($eventEntityTransfers as $eventEntityTransfer) {
                $productAbstractIds[] = $eventEntityTransfer->getIdOrFail();
                $this->assertSame($expectedTimestamp, $eventEntityTransfer->getTimestamp());
            }
        }

        sort($productAbstractIds);

        $this->assertSame($expectedChunkSizes, $chunkSizes);
        $this->assertSame($this->productAbstractIds, $productAbstractIds);
    }

    /**
     * Publishes the pages, then overwrites `structured_data` with a marker and sets `updated_at`.
     * A page that is published again loses the marker, a page that is skipped keeps it.
     *
     * @param list<int> $productAbstractIds
     */
    protected function havePublishedPagesWithMarker(array $productAbstractIds, string $updatedAt): void
    {
        $this->createBusinessFactory()->createProductAbstractPagePublisher()->publish($productAbstractIds);
        $this->tester->cleanUpProcessedAbstractProductIds();

        SpyProductAbstractPageSearchQuery::create()
            ->filterByFkProductAbstract_In($productAbstractIds)
            ->update(['StructuredData' => static::STRUCTURED_DATA_MARKER, 'UpdatedAt' => $updatedAt]);
    }

    protected function fanOutCategoryEvent(): void
    {
        $this->mockFanOutConfig(1, 2);
        $productPageCategorySearchListener = new ProductPageCategorySearchListener();
        $productPageCategorySearchListener->setBusinessFactory($this->createBusinessFactory());
        $productPageCategorySearchListener->handleBulk([$this->createCategoryEventEntityTransfer()], CategoryEvents::ENTITY_SPY_CATEGORY_UPDATE);
    }

    protected function fanOutCategoryStoreEvent(): void
    {
        $this->mockFanOutConfig(1, 2);
        $categoryStorePublisherPlugin = new CategoryStoreProductAbstractPageSearchWritePublisherPlugin();
        $categoryStorePublisherPlugin->setFacade($this->createFacade());
        $categoryStorePublisherPlugin->handleBulk([$this->createCategoryStoreEventEntityTransfer()], ProductPageSearchConfig::ENTITY_SPY_CATEGORY_STORE_UPDATE);
    }

    protected function handleTriggeredEventsWithProductAbstractPublishListener(): void
    {
        $this->assertNotSame([], $this->triggeredEvents, 'The category event was not fanned out.');

        $productPageProductAbstractPublishListener = new ProductPageProductAbstractPublishListener();
        $productPageProductAbstractPublishListener->setBusinessFactory($this->createBusinessFactory());

        foreach ($this->triggeredEvents as [$eventName, $eventEntityTransfers]) {
            $productPageProductAbstractPublishListener->handleBulk($eventEntityTransfers, $eventName);
        }
    }

    /**
     * @return list<int>
     */
    protected function getProductAbstractIdsWithoutMarker(): array
    {
        $productAbstractIds = SpyProductAbstractPageSearchQuery::create()
            ->filterByFkProductAbstract_In($this->productAbstractIds)
            ->filterByStructuredData(static::STRUCTURED_DATA_MARKER, Criteria::NOT_EQUAL)
            ->select([SpyProductAbstractPageSearchTableMap::COL_FK_PRODUCT_ABSTRACT])
            ->distinct()
            ->find()
            ->getData();

        $productAbstractIds = array_map('intval', $productAbstractIds);
        sort($productAbstractIds);

        return $productAbstractIds;
    }
}
