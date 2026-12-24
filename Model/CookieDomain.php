<?php

namespace Stape\Gtm\Model;

use Magento\Framework\App\CacheInterface;
use Magento\Framework\App\Request\Http as HttpRequest;
use Magento\Store\Model\StoreManagerInterface;
use Pdp\Domain;
use Pdp\Rules;

class CookieDomain
{
    private const DOMAIN_CACHE_KEY_PREFIX = 'STAPE_COOKIE_DOMAIN';

    /**
     * @var ConfigProvider $configProvider
     */
    private $configProvider;

    /**
     * @var HttpRequest $request
     */
    private $request;

    /**
     * @var CacheInterface $cache
     */
    private $cache;

    /**
     * @var StoreManagerInterface $storeManager
     */
    private $storeManager;

    /**
     * Define class dependencies
     *
     * @param ConfigProvider $configProvider
     * @param HttpRequest $request
     * @param CacheInterface $cache
     * @param StoreManagerInterface $storeManager
     */
    public function __construct(
        ConfigProvider $configProvider,
        HttpRequest $request,
        CacheInterface $cache,
        StoreManagerInterface $storeManager
    ) {
        $this->configProvider = $configProvider;
        $this->request = $request;
        $this->cache = $cache;
        $this->storeManager = $storeManager;
    }

    /**
     * Retrieve cookie domain
     *
     * @return string
     */
    public function getDomain()
    {
        try {
            if ($cacheValue = $this->cache->load($this->getDomainCacheKey())) {
                return $cacheValue;
            }

            $domainListUrl = (string) $this->configProvider->getDomainListUrl();
            if ($domainListUrl === '') {
                return $this->request->getHttpHost();
            }

            $publicSuffixList = Rules::fromPath($domainListUrl);
            $domain = Domain::fromIDNA2008($this->request->getHttpHost());
            $result = $publicSuffixList->resolve($domain);
            $cacheValue = $result->registrableDomain()->toString();
            $this->cache->save($cacheValue, $this->getDomainCacheKey());
            return $cacheValue;
        } catch (\Throwable $e) {
            return $this->request->getHttpHost();
        }
    }

    /**
     * Retrieve cache key
     *
     * @return string
     * @throws \Magento\Framework\Exception\NoSuchEntityException
     */
    private function getDomainCacheKey()
    {
        return implode('_', [self::DOMAIN_CACHE_KEY_PREFIX, '_STORE_', $this->storeManager->getStore()->getId()]);
    }
}
