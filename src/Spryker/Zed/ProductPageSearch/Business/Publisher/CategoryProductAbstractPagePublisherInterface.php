<?php

/**
 * Copyright © 2016-present Spryker Systems GmbH. All rights reserved.
 * Use of this software requires acceptance of the Evaluation License Agreement. See LICENSE file.
 */

namespace Spryker\Zed\ProductPageSearch\Business\Publisher;

interface CategoryProductAbstractPagePublisherInterface
{
    /**
     * @param array<int, int|null> $productAbstractIdTimestampMap
     */
    public function publishWithTimestamps(array $productAbstractIdTimestampMap): void;

    /**
     * @param array<int> $productAbstractIds
     */
    public function publish(array $productAbstractIds): void;
}
