<?php

namespace Stape\Gtm\Model;

use Magento\Framework\App\RequestInterface as HttpRequest;
use Magento\Framework\Filesystem\Driver\File;
use Magento\Framework\Module\Dir;
use Magento\Framework\Module\Dir\Reader as ModuleDirReader;
use Magento\Framework\UrlInterface;
use Psr\Http\Message\UriFactoryInterface;

/**
 * The inline script that sets and deletes the _sbp cookie with the visitor's marketing consent
 */
class ConsentReader
{
    /*
     * Script shared by the Stape plugins, relative to the module's view directory
     */
    private const FILE = 'base/templates/html/gtm/consent-reader.js';

    /**
     * @var ConfigProvider $configProvider
     */
    private $configProvider;

    /**
     * @var ModuleDirReader $moduleDirReader
     */
    private $moduleDirReader;

    /**
     * @var File $file
     */
    private $file;

    /**
     * @var UrlInterface $urlBuilder
     */
    private $urlBuilder;

    /**
     * @var UriFactoryInterface $uriFactory
     */
    private $uriFactory;

    /**
     * @var HttpRequest $request
     */
    private $request;

    /**
     * Script text, built once per request
     *
     * @var string|null $script
     */
    private $script;

    /**
     * Define class dependencies
     *
     * @param ConfigProvider $configProvider
     * @param ModuleDirReader $moduleDirReader
     * @param File $file
     * @param UrlInterface $urlBuilder
     * @param UriFactoryInterface $uriFactory
     * @param HttpRequest $request
     */
    public function __construct(
        ConfigProvider $configProvider,
        ModuleDirReader $moduleDirReader,
        File $file,
        UrlInterface $urlBuilder,
        UriFactoryInterface $uriFactory,
        HttpRequest $request
    ) {
        $this->configProvider = $configProvider;
        $this->moduleDirReader = $moduleDirReader;
        $this->file = $file;
        $this->urlBuilder = $urlBuilder;
        $this->uriFactory = $uriFactory;
        $this->request = $request;
    }

    /**
     * Retrieve the script text, empty while the store does not wait for marketing consent
     *
     * The page can come from a cache, so the text holds nothing about the visitor.
     *
     * @return string
     * @throws \Magento\Framework\Exception\FileSystemException
     */
    public function getScript()
    {
        if (!$this->configProvider->waitsForMarketingConsent()) {
            return '';
        }

        if ($this->script === null) {
            $this->script = $this->buildScript();
        }

        return $this->script;
    }

    /**
     * Build the script text
     *
     * @return string
     * @throws \Magento\Framework\Exception\FileSystemException
     */
    private function buildScript()
    {
        $reader = $this->file->fileGetContents(
            $this->moduleDirReader->getModuleDir(Dir::MODULE_VIEW_DIR, 'Stape_Gtm') . '/' . self::FILE
        );
        $config = json_encode([
            'endpoint' => $this->getEndpointPath(),
            'cookieDomains' => $this->getCookieDomains(),
        ], JSON_HEX_TAG);

        return "(function () {\n" . $reader . "\nstapeConsentReader(" . $config . ");\n})();";
    }

    /**
     * Retrieve the endpoint's path on the host of the page, store code and subfolder included
     *
     * @return string
     */
    private function getEndpointPath()
    {
        return $this->uriFactory->createUri($this->urlBuilder->getDirectUrl(IdEndpoint::PATH))->getPath();
    }

    /**
     * Retrieve the domains _sbp can have been set on: the host of the page and its parents
     *
     * @return string[]
     */
    private function getCookieDomains()
    {
        $host = (string) $this->request->getHttpHost();
        if (filter_var($host, FILTER_VALIDATE_IP)) {
            return [];
        }

        $labels = explode('.', $host);
        $domains = [];
        while (count($labels) > 1) {
            $domains[] = '.' . implode('.', $labels);
            array_shift($labels);
        }

        return $domains;
    }
}
