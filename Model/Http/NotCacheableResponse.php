<?php

namespace Stape\Gtm\Model\Http;

use Magento\Framework\App\PageCache\NotCacheableInterface;
use Magento\Framework\App\Response\Http;

/**
 * Response that leaves X-Magento-Vary alone, for a request that does not open the session the value comes from
 */
class NotCacheableResponse extends Http implements NotCacheableInterface
{
}
