<?php

namespace Stape\Gtm\Test\Unit\Fake;

use Magento\Framework\Stdlib\Cookie\CookieMetadata;
use Magento\Framework\Stdlib\Cookie\PublicCookieMetadata;
use Magento\Framework\Stdlib\Cookie\SensitiveCookieMetadata;
use Magento\Framework\Stdlib\CookieManagerInterface;

class CookieManager implements CookieManagerInterface
{
    /**
     * @var array $received
     */
    private $received;

    /**
     * @var array $sent
     */
    public $sent = [];

    public function __construct(array $received)
    {
        $this->received = $received;
    }

    public function getCookie($name, $default = null)
    {
        return $this->received[$name] ?? $default;
    }

    public function setPublicCookie($name, $value, ?PublicCookieMetadata $metadata = null)
    {
        $this->sent[] = [$name => $value] + $metadata->__toArray();
    }

    public function setSensitiveCookie($name, $value, ?SensitiveCookieMetadata $metadata = null)
    {
        throw new \LogicException('The module sets public cookies only');
    }

    public function deleteCookie($name, ?CookieMetadata $metadata = null)
    {
        $this->sent[] = [$name => 'deleted'] + $metadata->__toArray();
    }
}
