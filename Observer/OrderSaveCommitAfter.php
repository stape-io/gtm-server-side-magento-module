<?php

namespace Stape\Gtm\Observer;

use Magento\Framework\Event\Observer;
use Magento\Framework\Event\ObserverInterface;
use Magento\Sales\Api\OrderPaymentRepositoryInterface;
use Magento\Sales\Model\Order;
use Psr\Log\LoggerInterface;
use Stape\Gtm\Model\ConfigProvider;
use Stape\Gtm\Model\Webhook\Adapter;
use Stape\Gtm\Model\Webhook\OrderCookies;

class OrderSaveCommitAfter implements ObserverInterface
{
    private $configProvider;
    private $adapter;
    private $orderPaymentRepository;
    private $cookies;
    private $logger;

    public function __construct(
        ConfigProvider $configProvider,
        Adapter $adapter,
        OrderPaymentRepositoryInterface $orderPaymentRepository,
        OrderCookies $cookies,
        LoggerInterface $logger
    ) {
        $this->configProvider = $configProvider;
        $this->adapter = $adapter;
        $this->orderPaymentRepository = $orderPaymentRepository;
        $this->cookies = $cookies;
        $this->logger = $logger;
    }

    /**
     * Send webhook for purchase event
     *
     * @param Observer $observer
     * @return void
     */
    public function execute(Observer $observer)
    {
        try {
            $this->process($observer->getOrder());
        } catch (\Throwable $e) {
            $this->logger->error('[STAPE WEBHOOK] Could not process purchase webhook.');
        }
    }

    private function process(Order $order): void
    {
        $checkout = $this->cookies->take($order);
        $orderId = (int) $order->getEntityId();
        if ($order->getState() === Order::STATE_CANCELED) {
            $this->cookies->remove($orderId);
            return;
        }

        if (!$this->adapter->isPurchaseDue($order)) {
            return;
        }

        $enabled = $this->configProvider->webhooksEnabled($order->getStoreId());
        $hookEnabled = $this->configProvider->isPurchaseWebhookEnabled($order->getStoreId());
        if (!$enabled && !$hookEnabled) {
            return;
        }

        $payment = $order->getPayment();
        if ($payment->getAdditionalInformation('stape_purchase_webhook_processed')) {
            return;
        }

        // Preserve the existing send condition, but never access cookies unless both switches are on.
        // Later requests (including admin invoices) may only use the original snapshot.
        $cookies = $enabled && $hookEnabled ? ($checkout ?? $this->cookies->load($orderId)) : [];
        if (!$this->adapter->purchase($order, $cookies ? ['cookies' => $cookies] : [])) {
            if ($checkout !== null && $cookies) {
                $this->cookies->save($orderId, $cookies);
            }
            return;
        }

        try {
            $payment->setAdditionalInformation('stape_purchase_webhook_processed', true);
            $this->orderPaymentRepository->save($payment);
        } finally {
            if ($checkout === null) {
                $this->cookies->remove($orderId);
            }
        }
    }
}
