<?php

namespace Stape\Gtm\Observer;

use Magento\Authorization\Model\UserContextInterface;
use Magento\Framework\App\Area;
use Magento\Framework\App\State;
use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Psr\Log\LoggerInterface;
use Stape\Gtm\Model\ConfigProvider;
use Stape\Gtm\Model\CookieReader;
use Stape\Gtm\Model\Webhook\OrderCookies;

class CaptureOrderCookies implements ObserverInterface
{
    private $state;
    private $userContext;
    private $config;
    private $reader;
    private $cookies;
    private $logger;

    public function __construct(
        State $state,
        UserContextInterface $userContext,
        ConfigProvider $config,
        CookieReader $reader,
        OrderCookies $cookies,
        LoggerInterface $logger
    ) {
        $this->state = $state;
        $this->userContext = $userContext;
        $this->config = $config;
        $this->reader = $reader;
        $this->cookies = $cookies;
        $this->logger = $logger;
    }

    public function execute(Observer $observer)
    {
        try {
            $order = $observer->getOrder();
            $storeId = $order->getStoreId();
            if ($this->config->webhooksEnabled($storeId)
                && $this->config->isPurchaseWebhookEnabled($storeId)
                && $this->isShopperCheckout()
            ) {
                $this->cookies->capture($order, $this->reader->getAllCookies());
            }
        } catch (\Throwable $e) {
            $this->logger->error('[STAPE WEBHOOK] Could not collect checkout cookies.');
        }
    }

    private function isShopperCheckout(): bool
    {
        $area = $this->state->getAreaCode();
        if ($area === Area::AREA_FRONTEND) {
            return true;
        }

        return in_array($area, [Area::AREA_WEBAPI_REST, Area::AREA_GRAPHQL], true)
            && in_array($this->userContext->getUserType(), [
                UserContextInterface::USER_TYPE_CUSTOMER,
                UserContextInterface::USER_TYPE_GUEST
            ], true);
    }
}
