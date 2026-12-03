<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\ProductPageSearch\Persistence;

use Codeception\Test\Unit;
use Orm\Zed\ProductCategory\Persistence\SpyProductCategoryQuery;
use Orm\Zed\ProductPageSearch\Persistence\SpyProductConcretePageSearch;
use Spryker\Zed\ProductPageSearch\Persistence\ProductPageSearchPersistenceFactory;
use Spryker\Zed\ProductPageSearch\Persistence\ProductPageSearchRepository;
use Spryker\Zed\PropelOrm\Business\Model\Formatter\OptimizedSimpleArrayFormatter;

/**
 * Auto-generated group annotations
 *
 * @group SprykerTest
 * @group Zed
 * @group ProductPageSearch
 * @group Persistence
 * @group ProductPageSearchRepositoryTest
 * Add your own group annotations below this line
 */
class ProductPageSearchRepositoryTest extends Unit
{
    /**
     * @var int
     */
    protected const ID_CATEGORY_NODE_UNKNOWN = -1;

    /**
     * @var \SprykerTest\Zed\ProductPageSearch\ProductPageSearchPersistenceTester
     */
    protected $tester;

    public function testGetEligibleForAddToCartProductAbstractsIdsReturnsCorrectProductAbstractIds(): void
    {
        // Arrange
        $productConcreteTransfer1 = $this->tester->haveProduct();
        $productConcreteTransfer2 = $this->tester->haveProduct();
        $productAbstractIds = [
            $productConcreteTransfer1->getFkProductAbstract(),
            $productConcreteTransfer2->getFkProductAbstract(),
        ];

        // Act
        $result = array_map(
            'intval',
            (new ProductPageSearchRepository())->getEligibleForAddToCartProductAbstractsIds($productAbstractIds),
        );

        // Assert
        $this->assertCount(2, $result);
        $this->assertContains($productAbstractIds[0], $result);
        $this->assertContains($productAbstractIds[1], $result);
    }

    public function testGetCategoryIdsByCategoryNodeIdsReturnsFlatListOfCategoryIdsOfTheNodeSubtree(): void
    {
        // Arrange
        $parentCategoryTransfer = $this->tester->haveLocalizedCategory();
        $categoryTransfer = $this->tester->haveChildCategory($parentCategoryTransfer);
        $childCategoryTransfer = $this->tester->haveChildCategory($categoryTransfer);
        $siblingCategoryTransfer = $this->tester->haveChildCategory($parentCategoryTransfer);

        // Act
        $categoryIds = (new ProductPageSearchRepository())->getCategoryIdsByCategoryNodeIds([
            $categoryTransfer->getCategoryNodeOrFail()->getIdCategoryNodeOrFail(),
        ]);

        // Assert
        $this->assertTrue(array_is_list($categoryIds));
        $this->assertContainsOnly('scalar', $categoryIds);
        $categoryIds = array_map('intval', $categoryIds);
        $this->assertContains($categoryTransfer->getIdCategoryOrFail(), $categoryIds);
        $this->assertContains($childCategoryTransfer->getIdCategoryOrFail(), $categoryIds);
        $this->assertNotContains($parentCategoryTransfer->getIdCategoryOrFail(), $categoryIds);
        $this->assertNotContains($siblingCategoryTransfer->getIdCategoryOrFail(), $categoryIds);
    }

    public function testGetCategoryIdsByCategoryNodeIdsReturnsEmptyArrayForUnknownCategoryNode(): void
    {
        // Act
        $categoryIds = (new ProductPageSearchRepository())->getCategoryIdsByCategoryNodeIds([static::ID_CATEGORY_NODE_UNKNOWN]);

        // Assert
        $this->assertSame([], $categoryIds);
    }

    public function testGetProductAbstractIdsByCategoryIdsReturnsFlatListOfAssignedProductAbstractIds(): void
    {
        // Arrange
        $categoryTransfer = $this->tester->haveLocalizedCategory();
        $childCategoryTransfer = $this->tester->haveChildCategory($categoryTransfer);
        $otherCategoryTransfer = $this->tester->haveLocalizedCategory();

        $expectedProductAbstractIds = [
            $this->haveProductAbstractInCategory($categoryTransfer->getIdCategoryOrFail()),
            $this->haveProductAbstractInCategory($categoryTransfer->getIdCategoryOrFail()),
            $this->haveProductAbstractInCategory($childCategoryTransfer->getIdCategoryOrFail()),
        ];
        $otherProductAbstractId = $this->haveProductAbstractInCategory($otherCategoryTransfer->getIdCategoryOrFail());

        // Act
        $productAbstractIds = (new ProductPageSearchRepository())->getProductAbstractIdsByCategoryIds([
            $categoryTransfer->getIdCategoryOrFail(),
            $childCategoryTransfer->getIdCategoryOrFail(),
        ]);

        // Assert
        $this->assertTrue(array_is_list($productAbstractIds));
        $this->assertContainsOnly('scalar', $productAbstractIds);
        $productAbstractIds = array_map('intval', $productAbstractIds);
        $this->assertEqualsCanonicalizing($expectedProductAbstractIds, $productAbstractIds);
        $this->assertNotContains($otherProductAbstractId, $productAbstractIds);
    }

    public function testGetProductAbstractIdsByCategoryIdsReturnsEmptyArrayForCategoryWithoutProducts(): void
    {
        // Arrange
        $categoryTransfer = $this->tester->haveLocalizedCategory();

        // Act
        $productAbstractIds = (new ProductPageSearchRepository())->getProductAbstractIdsByCategoryIds([
            $categoryTransfer->getIdCategoryOrFail(),
        ]);

        // Assert
        $this->assertSame([], $productAbstractIds);
    }

    public function testGetProductAbstractIdsByCategoryIdsReturnsProductAbstractAssignedToSeveralCategoriesOnce(): void
    {
        // Arrange
        $categoryTransfer = $this->tester->haveLocalizedCategory();
        $childCategoryTransfer = $this->tester->haveChildCategory($categoryTransfer);
        $idProductAbstract = $this->haveProductAbstractInCategory($categoryTransfer->getIdCategoryOrFail());
        $this->tester->assignProductToCategory($childCategoryTransfer->getIdCategoryOrFail(), $idProductAbstract);

        // Act
        $productAbstractIds = (new ProductPageSearchRepository())->getProductAbstractIdsByCategoryIds([
            $categoryTransfer->getIdCategoryOrFail(),
            $childCategoryTransfer->getIdCategoryOrFail(),
        ]);

        // Assert
        $this->assertSame([$idProductAbstract], array_map('intval', $productAbstractIds));
    }

    public function testGetProductAbstractIdsByCategoryIdsUsesOptimizedSimpleArrayFormatter(): void
    {
        // Arrange
        $productCategoryQuery = SpyProductCategoryQuery::create();
        $productPageSearchPersistenceFactoryMock = $this->getMockBuilder(ProductPageSearchPersistenceFactory::class)
            ->onlyMethods(['getProductCategoryQuery'])
            ->getMock();
        $productPageSearchPersistenceFactoryMock->method('getProductCategoryQuery')->willReturn($productCategoryQuery);
        $productPageSearchRepository = new ProductPageSearchRepository();
        $productPageSearchRepository->setFactory($productPageSearchPersistenceFactoryMock);

        // Act
        $productPageSearchRepository->getProductAbstractIdsByCategoryIds([$this->tester->haveLocalizedCategory()->getIdCategoryOrFail()]);

        // Assert
        $this->assertInstanceOf(OptimizedSimpleArrayFormatter::class, $productCategoryQuery->getFormatter());
    }

    /**
     * @dataProvider provideTimestampComparisonCases
     */
    public function testGetRelevantProductConcreteIdsToUpdate(int $timestamp, string $storedUpdatedAt, bool $expectedKept): void
    {
        // Arrange
        $productConcreteTransfer = $this->tester->haveProduct();
        $idProduct = $productConcreteTransfer->getIdProductConcrete();
        $this->haveProductConcretePageSearch($idProduct, $storedUpdatedAt);

        // Act
        $result = (new ProductPageSearchRepository())->getRelevantProductConcreteIdsToUpdate([$idProduct => $timestamp]);

        // Assert
        if ($expectedKept) {
            $this->assertArrayHasKey($idProduct, $result);

            return;
        }

        $this->assertArrayNotHasKey($idProduct, $result);
    }

    /**
     * @return iterable<string, array{int, string, bool}>
     */
    public function provideTimestampComparisonCases(): iterable
    {
        yield 'zero timestamp is kept despite an existing page-search entry' => [0, '2024-01-01 00:00:00', true];
        yield 'timestamp older than last update is removed' => [strtotime('2024-01-01 00:00:00'), '2025-01-01 00:00:00', false];
        yield 'timestamp newer than last update is kept' => [strtotime('2025-01-01 00:00:00'), '2024-01-01 00:00:00', true];
    }

    protected function haveProductAbstractInCategory(int $idCategory): int
    {
        $idProductAbstract = $this->tester->haveProduct()->getFkProductAbstractOrFail();
        $this->tester->assignProductToCategory($idCategory, $idProductAbstract);

        return $idProductAbstract;
    }

    protected function haveProductConcretePageSearch(int $idProduct, string $updatedAt): SpyProductConcretePageSearch
    {
        $productConcretePageSearchEntity = new SpyProductConcretePageSearch();
        $productConcretePageSearchEntity->setFkProduct($idProduct)
            ->setStructuredData('{}')
            ->setStore('DE')
            ->setLocale('de_DE')
            ->setUpdatedAt($updatedAt)
            ->save();

        return $productConcretePageSearchEntity;
    }
}
