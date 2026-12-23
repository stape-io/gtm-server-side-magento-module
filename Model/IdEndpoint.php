<?php

namespace Stape\Gtm\Model;

use Magento\Framework\App\RequestInterface;

/**
 * The storefront address that sets the _sbp cookie
 */
class IdEndpoint
{
    /*
     * Path relative to the store's base URL
     */
    public const PATH = 'stape_keeper/id/create';

    /**
     * Check for a POST to the endpoint path, with or without a trailing slash
     *
     * Only POST counts: Magento checks the HTTP method once per request, so after a refused GET it
     * would ask the routers again and run the action.
     *
     * @param RequestInterface $request
     * @return bool
     */
    public function isRequested(RequestInterface $request)
    {
        return $request->isPost() && trim((string) $request->getPathInfo(), '/') === self::PATH;
    }
}
