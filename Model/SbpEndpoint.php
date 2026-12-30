<?php

namespace Stape\Gtm\Model;

use Magento\Framework\App\RequestInterface;

class SbpEndpoint
{
    public const PATH = 'stape_keeper/id/create';

    /**
     * Check for a POST to the endpoint path
     *
     * @param RequestInterface $request
     * @return bool
     */
    public function isRequested(RequestInterface $request)
    {
        return $request->isPost() && trim((string) $request->getPathInfo(), '/') === self::PATH;
    }
}
