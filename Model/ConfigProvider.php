<?php

namespace Stape\Gtm\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\ScopeInterface;
use Stape\Gtm\Model\SameOrigin\ApiKey;

class ConfigProvider
{
    /*
     * XPATH for module enabled
     */
    public const XPATH_GTM_ACTIVE = 'stape_gtm/general/active';

    /*
     * XPATH for GTM container id config value
     */
    public const XPATH_GTM_CONTAINER_ID = 'stape_gtm/general/container_id';

    /*
     * XPATH for GTM container id params config value
     */
    public const XPATH_GTM_CONTAINER_ID_PARAMS = 'stape_gtm/general/container_id_params';

    /*
     * XPATH for GTM domain config value
     */
    public const XPATH_GTM_DOMAIN = 'stape_gtm/general/custom_domain';

    /*
     * XPATH for GTM Loader config value
     */
    public const XPATH_GTM_LOADER = 'stape_gtm/general/custom_loader';

    /*
     * XPATH for GTM Custom Loader prefix config value
     */
    public const XPATH_GTM_LOADER_PREFIX = 'stape_gtm/general/custom_loader_prefix';

    /*
     * XPATH for GTM Cookie Keeper config value
     */
    public const XPATH_GTM_KEEP_COOKIE = 'stape_gtm/general/cookie_keeper';

    /*
     * XPATH for Cookie Keeper waiting for marketing consent
     */
    public const XPATH_WAIT_FOR_MARKETING_CONSENT = 'stape_gtm/general/wait_for_marketing_consent';

    /*
     * XPATH for same-origin proxy toggle
     */
    public const XPATH_SAME_ORIGIN_ACTIVE = 'stape_gtm/general/same_origin_active';

    /*
     * XPATH for same-origin proxy path
     */
    public const XPATH_SAME_ORIGIN_PATH = 'stape_gtm/general/same_origin_path';

    /*
     * XPATH for same-origin container API key
     */
    public const XPATH_SAME_ORIGIN_API_KEY = 'stape_gtm/general/same_origin_api_key';

    /*
     * XPATH for data layer e-commerce events
     */
    public const XPATH_ECOM_EVENTS_ENABLED = 'stape_gtm/datalayer/ecom';

    /*
     * XPATH for adding user data to e-com events
     */
    public const XPATH_USER_DATA_ENABLED = 'stape_gtm/datalayer/userdata';

    /*
     * XPATH for flag to check if '_stape' suffix has to be added to event names
     */
    public const XPATH_DATALAYER_STAPE_SUFFIX_ACTIVE = 'stape_gtm/datalayer/stape_suffix_active';

    /*
     * XPATH for flag to check if tax has to be excluded from item prices
     */
    public const XPATH_DATALAYER_EXCLUDE_ITEM_PRICE_TAX = 'stape_gtm/datalayer/exclude_item_price_tax';

    /*
     * XPATH for flag to check if display currency has to be used for amounts
     */
    public const XPATH_DATALAYER_USE_DISPLAY_CURRENCY = 'stape_gtm/datalayer/use_display_currency';

    /*
     * XPATH for collection size on category page to be pushed to datalayer
     */
    public const XPATH_COLLECTION_SIZE = 'stape_gtm/datalayer/collection_size';

    /*
     * XPATH to check if webhooks are enabled
     */
    public const XPATH_WEBHOOK_ACTIVE = 'stape_gtm/webhooks/active';

    /*
     * XPATH purchase webhook active or not
     */
    public const XPATH_WEBHOOK_PURCHASE_ACTIVE = 'stape_gtm/webhooks/purchase';

    /*
     * XPATH purchase webhook active or not
     */
    public const XPATH_WEBHOOK_PURCHASE_ORDER_STATE = 'stape_gtm/webhooks/purchase_order_state';

    /*
     * XPATH refund webhook active or not
     */
    public const XPATH_WEBHOOK_REFUND_ACTIVE = 'stape_gtm/webhooks/refund';

    /*
     * XPATH for GMT container URL
     */
    public const XPATH_WEBHOOK_GTM_CONTAINER_URL = 'stape_gtm/webhooks/gtm_container_url';

    /*
     * XPATH for domain list URL
     */
    public const XPATH_DOMAIN_LIST_URL = 'stape_gtm/domain_list/url';

    /*
     * Config path for GTM snippet
     */
    public const XPATH_GTM_SNIPPET = 'stape_gtm/general/gtm_snippet';

    /**
     * @var ScopeConfigInterface $scopeConfig
     */
    private $scopeConfig;

    /**
     * @var Json $jsonSerializer
     */
    private $jsonSerializer;

    /**
     * @var ApiKey $apiKey
     */
    private $apiKey;

    /**
     * Define class dependencies
     *
     * @param ScopeConfigInterface $scopeConfig
     * @param Json $jsonSerializer
     * @param ApiKey $apiKey
     */
    public function __construct(
        ScopeConfigInterface $scopeConfig,
        Json $jsonSerializer,
        ApiKey $apiKey
    ) {
        $this->scopeConfig = $scopeConfig;
        $this->jsonSerializer = $jsonSerializer;
        $this->apiKey = $apiKey;
    }

    /**
     * Check if module is active
     *
     * @param string $scopeCode
     * @return bool
     */
    public function isActive($scopeCode = null)
    {
        return $this->scopeConfig->isSetFlag(self::XPATH_GTM_ACTIVE, ScopeInterface::SCOPE_STORE, $scopeCode);
    }

    /**
     * Retrieve GTM container id
     *
     * @param string $scopeCode
     * @return string
     */
    public function getContainerId($scopeCode = null)
    {
        return $this->scopeConfig->getValue(self::XPATH_GTM_CONTAINER_ID, ScopeInterface::SCOPE_STORE, $scopeCode);
    }

    /**
     * Retrieve custom domain
     *
     * @param string $scopeCode
     * @return string|null
     */
    public function getCustomDomain($scopeCode = null)
    {
        return $this->scopeConfig->getValue(self::XPATH_GTM_DOMAIN, ScopeInterface::SCOPE_STORE, $scopeCode);
    }

    /**
     * Retrieve custom loader
     *
     * @param string $scopeCode
     * @return string|null
     */
    public function getCustomLoader($scopeCode = null)
    {
        return $this->scopeConfig->getValue(self::XPATH_GTM_LOADER, ScopeInterface::SCOPE_STORE, $scopeCode);
    }

    /**
     * Retrieve encoded customer loader
     *
     * @param string|int $scopeCode
     * @return string
     */
    public function getCustomLoaderPrefix($scopeCode = null)
    {
        return $this->scopeConfig->getValue(self::XPATH_GTM_LOADER_PREFIX, ScopeInterface::SCOPE_STORE, $scopeCode);
    }

    /**
     * Retrieve container id params
     *
     * @param string|int $scopeCode
     * @return array
     */
    public function getContainerIdParams($scopeCode = null)
    {
        $value = $this->scopeConfig->getValue(
            self::XPATH_GTM_CONTAINER_ID_PARAMS,
            ScopeInterface::SCOPE_STORE,
            $scopeCode
        );
        return $this->jsonSerializer->unserialize($value ?? '');
    }

    /**
     * Check if same-origin proxy is enabled
     *
     * @param string|null $scopeCode
     * @return bool
     */
    public function isSameOriginActive($scopeCode = null)
    {
        return $this->scopeConfig->isSetFlag(self::XPATH_SAME_ORIGIN_ACTIVE, ScopeInterface::SCOPE_STORE, $scopeCode);
    }

    /**
     * Retrieve same-origin proxy path
     *
     * @param string|null $scopeCode
     * @return string|null
     */
    public function getSameOriginPath($scopeCode = null)
    {
        return $this->scopeConfig->getValue(self::XPATH_SAME_ORIGIN_PATH, ScopeInterface::SCOPE_STORE, $scopeCode);
    }

    /**
     * Retrieve same-origin container API key
     *
     * @param string|null $scopeCode
     * @return string|null
     */
    public function getSameOriginApiKey($scopeCode = null)
    {
        return $this->scopeConfig->getValue(
            self::XPATH_SAME_ORIGIN_API_KEY,
            ScopeInterface::SCOPE_STORE,
            $scopeCode
        ) ?: null;
    }

    /**
     * Check if same-origin proxy is fully configured (toggle + path + API key)
     *
     * @param string|null $scopeCode
     * @return bool
     */
    public function isSameOriginConfigured($scopeCode = null)
    {
        return $this->isSameOriginActive($scopeCode)
            && strlen($this->getSameOriginPath($scopeCode) ?? '') > 0
            && strlen($this->getSameOriginApiKey($scopeCode) ?? '') > 0;
    }

    /**
     * Retrieve container identifier parsed from the same-origin API key
     *
     * @param string|null $scopeCode
     * @return string|null
     */
    public function getSameOriginIdentifier($scopeCode = null)
    {
        return $this->apiKey->getIdentifier($this->getSameOriginApiKey($scopeCode));
    }

    /**
     * Retrieve upstream sGTM endpoint parsed from the same-origin API key
     *
     * @param string|null $scopeCode
     * @return string|null
     */
    public function getSameOriginEndpoint($scopeCode = null)
    {
        return $this->apiKey->getEndpoint($this->getSameOriginApiKey($scopeCode));
    }

    /**
     * Check if cookie keeper should be used
     *
     * @param string|null $scopeCode
     * @return bool
     */
    public function useCookieKeeper($scopeCode = null)
    {
        if ($this->isSameOriginConfigured($scopeCode)) {
            return false;
        }

        if (strlen($this->getCustomLoader($scopeCode) ?? '') < 1) {
            return false;
        }
        return $this->scopeConfig->isSetFlag(self::XPATH_GTM_KEEP_COOKIE, ScopeInterface::SCOPE_STORE, $scopeCode);
    }

    /**
     * Check if cookie keeper should wait for marketing consent
     *
     * @param string|null $scopeCode
     * @return bool
     */
    public function waitsForMarketingConsent($scopeCode = null)
    {
        return $this->isActive($scopeCode)
            && $this->useCookieKeeper($scopeCode)
            && $this->scopeConfig->isSetFlag(
                self::XPATH_WAIT_FOR_MARKETING_CONSENT,
                ScopeInterface::SCOPE_STORE,
                $scopeCode
            );
    }

    /**
     * Check if datalayer e-commerce events tracking is enabled
     *
     * @param string|null $scopeCode
     * @return bool
     */
    public function ecommerceEventsEnabled($scopeCode = null)
    {
        return $this->scopeConfig->isSetFlag(self::XPATH_ECOM_EVENTS_ENABLED, ScopeInterface::SCOPE_STORE, $scopeCode);
    }

    /**
     * Check if user data should be added to datalayer e-commerce events
     *
     * @param string|null $scopeCode
     * @return bool
     */
    public function canAddUserData($scopeCode = null)
    {
        return $this->scopeConfig->isSetFlag(self::XPATH_USER_DATA_ENABLED, ScopeInterface::SCOPE_STORE, $scopeCode);
    }

    /**
     * Check if webhooks functionality is enabled
     *
     * @param string|null $scopeCode
     * @return bool
     */
    public function webhooksEnabled($scopeCode = null)
    {
        return $this->scopeConfig->isSetFlag(self::XPATH_WEBHOOK_ACTIVE, ScopeInterface::SCOPE_STORE, $scopeCode);
    }

    /**
     * Check if purchase webhook is enabled
     *
     * @param string|null $scopeCode
     * @return bool
     */
    public function isPurchaseWebhookEnabled($scopeCode = null)
    {
        return $this->scopeConfig->isSetFlag(
            self::XPATH_WEBHOOK_PURCHASE_ACTIVE,
            ScopeInterface::SCOPE_STORE,
            $scopeCode
        );
    }

    /**
     * Retrieve webhook order state trigerring purchase webhook
     *
     * @param string|null $scopeCode
     * @return string|null
     */
    public function getPurchaseWebhookOrderState($scopeCode = null)
    {
        return $this->scopeConfig->getValue(
            self::XPATH_WEBHOOK_PURCHASE_ORDER_STATE,
            ScopeInterface::SCOPE_STORE,
            $scopeCode
        );
    }

    /**
     * Check if refund webhook is enabled
     *
     * @param string|null $scopeCode
     * @return bool
     */
    public function isRefundWebhookEnabled($scopeCode = null)
    {
        return $this->scopeConfig->isSetFlag(
            self::XPATH_WEBHOOK_REFUND_ACTIVE,
            ScopeInterface::SCOPE_STORE,
            $scopeCode
        );
    }

    /**
     * Retrieve webhooks url
     *
     * @param string|null $scopeCode
     * @return string
     */
    public function getWebhooksUrl($scopeCode = null)
    {
        return $this->scopeConfig->getValue(
            self::XPATH_WEBHOOK_GTM_CONTAINER_URL,
            ScopeInterface::SCOPE_STORE,
            $scopeCode
        );
    }

    /**
     * Retrieve list of domains URL
     *
     * @return string
     */
    public function getDomainListUrl()
    {
        return $this->scopeConfig->getValue(self::XPATH_DOMAIN_LIST_URL);
    }

    /**
     * Retrieve allowed collection size
     *
     * @param string|null $scopeCode
     * @return int
     */
    public function getCollectionSize($scopeCode = null): int
    {
        return (int) $this->scopeConfig->getValue(self::XPATH_COLLECTION_SIZE, ScopeInterface::SCOPE_STORE, $scopeCode);
    }

    /**
     * Check if '_stape' suffix has to be added to event names in datalayer
     *
     * @param string|int $scopeCode
     * @return bool
     */
    public function isStapeEventSuffixActive($scopeCode = null)
    {
        return $this->scopeConfig->isSetFlag(
            self::XPATH_DATALAYER_STAPE_SUFFIX_ACTIVE,
            ScopeInterface::SCOPE_STORE,
            $scopeCode
        );
    }

    /**
     * Check if tax has to be excluded from item prices pushed to datalayer
     *
     * @param string|int|null $scopeCode
     * @return bool
     */
    public function isItemPriceTaxExcluded($scopeCode = null)
    {
        return $this->scopeConfig->isSetFlag(
            self::XPATH_DATALAYER_EXCLUDE_ITEM_PRICE_TAX,
            ScopeInterface::SCOPE_STORE,
            $scopeCode
        );
    }

    /**
     * Check if display currency has to be used for amounts pushed to datalayer
     *
     * @param string|int|null $scopeCode
     * @return bool
     */
    public function isDisplayCurrencyUsed($scopeCode = null)
    {
        return $this->scopeConfig->isSetFlag(
            self::XPATH_DATALAYER_USE_DISPLAY_CURRENCY,
            ScopeInterface::SCOPE_STORE,
            $scopeCode
        );
    }

    /**
     * Retrieve GTM snippet
     *
     * @param stirng|int $scopeCode
     * @return string|null
     */
    public function getGtmSnippet($scopeCode = null)
    {
        return $this->scopeConfig->getValue(self::XPATH_GTM_SNIPPET, ScopeInterface::SCOPE_STORE, $scopeCode);
    }
}
