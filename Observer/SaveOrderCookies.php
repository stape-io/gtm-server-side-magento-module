<?php

namespace Stape\Gtm\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Model\Order;
use Psr\Log\LoggerInterface;
use Stape\Gtm\Model\Webhook\Adapter;
use Stape\Gtm\Model\Webhook\OrderCookies;

class SaveOrderCookies implements ObserverInterface
{
    private $cookies;
    private $adapter;
    private $logger;

    public function __construct(OrderCookies $cookies, Adapter $adapter, LoggerInterface $logger)
    {
        $this->cookies = $cookies;
        $this->adapter = $adapter;
        $this->logger = $logger;
    }

    public function execute(Observer $observer)
    {
        try {
            $order = $observer->getOrder();
            if (!$this->cookies->hasCheckout($order)
                || $order->getState() === Order::STATE_CANCELED
                || $this->adapter->isPurchaseDue($order)
            ) {
                return;
            }

            // The ID exists now. Commit the snapshot with the order so a fast callback can read it.
            $this->cookies->save((int) $order->getEntityId(), $this->cookies->take($order));
        } catch (\Throwable $e) {
            $this->logger->error('[STAPE WEBHOOK] Could not store checkout cookies.');
        }
    }
}
