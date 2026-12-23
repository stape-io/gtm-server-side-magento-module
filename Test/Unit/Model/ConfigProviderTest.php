<?php

namespace Stape\Gtm\Test\Unit\Model;

use Magento\Framework\App\Config\ScopeConfigInterface;
use Magento\Framework\Serialize\Serializer\Json;
use Magento\Store\Model\ScopeInterface;
use PHPUnit\Framework\TestCase;
use Stape\Gtm\Model\ConfigProvider;
use Stape\Gtm\Model\SameOrigin\ApiKey;

class ConfigProviderTest extends TestCase
{
    private const STORE_CODE = 'second_store';

    private const WAITING_STORE = [
        ConfigProvider::XPATH_GTM_ACTIVE => '1',
        ConfigProvider::XPATH_GTM_LOADER => 'abcdefgh',
        ConfigProvider::XPATH_GTM_KEEP_COOKIE => '1',
        ConfigProvider::XPATH_WAIT_FOR_MARKETING_CONSENT => '1',
        ConfigProvider::XPATH_SAME_ORIGIN_ACTIVE => '0',
        ConfigProvider::XPATH_SAME_ORIGIN_PATH => '/metrics',
        ConfigProvider::XPATH_SAME_ORIGIN_API_KEY => 'euk:abcdefgh:secret',
    ];

    public function testWaitsWhenCookieKeeperIsInUseAndSettingIsOn(): void
    {
        $this->assertTrue($this->createConfigProvider([])->waitsForMarketingConsent(self::STORE_CODE));
    }

    /**
     * @dataProvider notWaitingProvider
     *
     * @param array $changedSettings
     */
    public function testDoesNotWait(array $changedSettings): void
    {
        $this->assertFalse(
            $this->createConfigProvider($changedSettings)->waitsForMarketingConsent(self::STORE_CODE)
        );
    }

    public static function notWaitingProvider(): array
    {
        return [
            'setting is off' => [[ConfigProvider::XPATH_WAIT_FOR_MARKETING_CONSENT => '0']],
            'module is off' => [[ConfigProvider::XPATH_GTM_ACTIVE => '0']],
            'cookie keeper is off' => [[ConfigProvider::XPATH_GTM_KEEP_COOKIE => '0']],
            'custom loader is empty' => [[ConfigProvider::XPATH_GTM_LOADER => null]],
            'same-origin proxy is in use' => [[ConfigProvider::XPATH_SAME_ORIGIN_ACTIVE => '1']],
        ];
    }

    private function createConfigProvider(array $changedSettings): ConfigProvider
    {
        $settings = array_merge(self::WAITING_STORE, $changedSettings);
        $readSetting = function ($path, $scopeType, $scopeCode) use ($settings) {
            $this->assertSame([ScopeInterface::SCOPE_STORE, self::STORE_CODE], [$scopeType, $scopeCode]);
            return $settings[$path];
        };

        $scopeConfig = $this->createMock(ScopeConfigInterface::class);
        $scopeConfig->method('getValue')->willReturnCallback($readSetting);
        $scopeConfig->method('isSetFlag')->willReturnCallback(
            function ($path, $scopeType, $scopeCode) use ($readSetting) {
                return (bool) $readSetting($path, $scopeType, $scopeCode);
            }
        );

        return new ConfigProvider($scopeConfig, new Json(), new ApiKey());
    }
}
