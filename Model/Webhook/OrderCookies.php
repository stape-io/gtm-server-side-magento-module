<?php

namespace Stape\Gtm\Model\Webhook;

use Magento\Framework\App\ResourceConnection;
use Magento\Framework\Encryption\EncryptorInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Sales\Model\Order;
use Psr\Log\LoggerInterface;
use Stape\Gtm\Model\Data\Webhook\CookieList;

class OrderCookies
{
    private const TABLE = 'stape_gtm_order_cookies';
    private const LIFETIME = 30 * 86400;

    private $resource;
    private $encryptor;
    private $json;
    private $cookieList;
    private $logger;
    /** @var \SplObjectStorage<Order, array> */
    private $pending;

    public function __construct(
        ResourceConnection $resource,
        EncryptorInterface $encryptor,
        Json $json,
        CookieList $cookieList,
        LoggerInterface $logger
    ) {
        $this->resource = $resource;
        $this->encryptor = $encryptor;
        $this->json = $json;
        $this->cookieList = $cookieList;
        $this->logger = $logger;
        $this->pending = new \SplObjectStorage();
    }

    // The order has no ID yet. Keep the snapshot off the order and payment data.
    public function capture(Order $order, array $cookies): void
    {
        $this->pending[$order] = $this->allowed($cookies);
    }

    public function hasCheckout(Order $order): bool
    {
        return isset($this->pending[$order]);
    }

    /** Null denotes a later request. An empty array denotes checkout without allowed cookies. */
    public function take(Order $order): ?array
    {
        if (!$this->hasCheckout($order)) {
            return null;
        }
        $cookies = $this->pending[$order];
        unset($this->pending[$order]);
        return $cookies;
    }

    private function allowed(array $cookies): array
    {
        $allowed = [];
        foreach ($cookies as $name => $value) {
            if (is_string($name) && is_string($value) && $this->cookieList->isAllowedCookie($name)
                && preg_match('//u', $name) && preg_match('//u', $value)
            ) {
                $allowed[$name] = $value;
            }
        }
        return $allowed;
    }

    private function table(): string
    {
        return $this->resource->getTableName(self::TABLE, 'sales');
    }

    public function save(int $orderId, array $cookies): void
    {
        $cookies = $this->allowed($cookies);
        if (!$cookies) {
            return;
        }

        $this->resource->getConnection('sales')->insert($this->table(), [
            'order_id' => $orderId,
            'cookies' => $this->encryptor->encrypt($this->json->serialize($cookies)),
            'expires_at' => gmdate('Y-m-d H:i:s', time() + self::LIFETIME)
        ]);
    }

    public function load(int $orderId): array
    {
        try {
            $connection = $this->resource->getConnection('sales');
            $select = $connection->select()->from($this->table(), ['cookies'])
                ->where('order_id = ?', $orderId)
                ->where('expires_at > ?', gmdate('Y-m-d H:i:s'));
            $encrypted = $connection->fetchOne($select);
            if ($encrypted !== false) {
                return $this->allowed($this->json->unserialize($this->encryptor->decrypt($encrypted)));
            }
        } catch (\Throwable $e) {
            $this->logger->error('[STAPE WEBHOOK] Could not read order cookies.', ['order_id' => $orderId]);
        }
        return [];
    }

    public function remove(int $orderId): void
    {
        $this->resource->getConnection('sales')->delete($this->table(), ['order_id = ?' => $orderId]);
    }

    public function purgeExpired(): void
    {
        try {
            $this->resource->getConnection('sales')->delete($this->table(), [
                'expires_at <= ?' => gmdate('Y-m-d H:i:s')
            ]);
        } catch (\Throwable $e) {
            $this->logger->error('[STAPE WEBHOOK] Could not purge expired order cookies.');
        }
    }
}
