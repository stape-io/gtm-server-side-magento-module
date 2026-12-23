<?php

namespace Stape\Gtm\Model\SameOrigin;

use Magento\Framework\App\Request\Http as HttpRequest;

/**
 * Marks a request as served by the same-origin proxy.
 *
 * The mark is request metadata, not a parameter, because a visitor could send a parameter
 * and so remove the store's CSP header. Magento clears the metadata when a long-lived
 * process reuses the request object.
 */
class ProxyContext
{
    /*
     * Request metadata key
     */
    private const METADATA_KEY = 'stape_gtm_same_origin_proxy';

    /**
     * Mark the request as served by the same-origin proxy
     *
     * @param HttpRequest $request
     * @return void
     */
    public function markActive(HttpRequest $request)
    {
        $request->setMetadata(self::METADATA_KEY, true);
    }

    /**
     * Check whether the request is served by the same-origin proxy
     *
     * @param HttpRequest $request
     * @return bool
     */
    public function isActive(HttpRequest $request)
    {
        return $request->getMetadata(self::METADATA_KEY, false);
    }
}
