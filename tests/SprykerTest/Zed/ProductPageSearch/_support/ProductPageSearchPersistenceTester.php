<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace SprykerTest\Zed\ProductPageSearch;

use Codeception\Actor;
use Generated\Shared\DataBuilder\NodeBuilder;
use Generated\Shared\Transfer\CategoryTransfer;
use Generated\Shared\Transfer\NodeTransfer;

/**
 * Inherited Methods
 *
 * @method void wantToTest($text)
 * @method void wantTo($text)
 * @method void execute($callable)
 * @method void expectTo($prediction)
 * @method void expect($prediction)
 * @method void amGoingTo($argumentation)
 * @method void am($role)
 * @method void lookForwardTo($achieveValue)
 * @method void comment($description)
 * @method void pause()
 *
 * @SuppressWarnings(\SprykerTest\Zed\ProductPageSearch\PHPMD)
 */
class ProductPageSearchPersistenceTester extends Actor
{
    use _generated\ProductPageSearchPersistenceTesterActions;

    public function haveChildCategory(CategoryTransfer $parentCategoryTransfer): CategoryTransfer
    {
        $parentNodeTransfer = $parentCategoryTransfer->getCategoryNodeOrFail();

        return $this->haveLocalizedCategory([
            CategoryTransfer::CATEGORY_NODE => (new NodeBuilder([
                NodeTransfer::FK_PARENT_CATEGORY_NODE => $parentNodeTransfer->getIdCategoryNodeOrFail(),
            ]))->build()->toArray(),
            CategoryTransfer::PARENT_CATEGORY_NODE => $parentNodeTransfer->toArray(),
        ]);
    }
}
