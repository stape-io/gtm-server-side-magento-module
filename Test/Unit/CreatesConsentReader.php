<?php

namespace Stape\Gtm\Test\Unit;

use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Module\Dir\Reader as ModuleDirReader;
use Magento\Framework\UrlInterface;
use Stape\Gtm\Model\ConfigProvider;
use Stape\Gtm\Model\ConsentReader;
use Stape\Gtm\Model\Http\UriFactory;
use Stape\Gtm\Model\SbpEndpoint;

trait CreatesConsentReader
{
    private function createConsentReader(
        bool $waits,
        string $storeUrl = 'https://shop.example.com/'
    ): ConsentReader {
        $configProvider = $this->createMock(ConfigProvider::class);
        $configProvider->method('waitsForMarketingConsent')->willReturn($waits);

        $moduleDirReader = $this->createMock(ModuleDirReader::class);
        $moduleDirReader->method('getModuleDir')->with('view', 'Stape_Gtm')->willReturn(dirname(__DIR__, 2) . '/view');

        $urlBuilder = $this->createMock(UrlInterface::class);
        $urlBuilder->method('getDirectUrl')->with(SbpEndpoint::PATH)->willReturn($storeUrl . SbpEndpoint::PATH);

        return new ConsentReader(
            $configProvider,
            $moduleDirReader,
            new File(),
            $urlBuilder,
            new UriFactory()
        );
    }
}
