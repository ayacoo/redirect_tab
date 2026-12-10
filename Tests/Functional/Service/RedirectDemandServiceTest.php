<?php

declare(strict_types=1);

namespace Ayacoo\RedirectTab\Tests\Functional\Service;

use Ayacoo\RedirectTab\Service\RedirectDemandService;
use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Core\Authentication\BackendUserAuthentication;
use TYPO3\CMS\Core\Cache\Frontend\FrontendInterface;
use TYPO3\CMS\Core\Configuration\SiteConfiguration;
use TYPO3\CMS\Core\Site\Entity\NullSite;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Core\Site\SiteFinder;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class RedirectDemandServiceTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['redirects'];

    protected array $testExtensionsToLoad = ['redirect_tab'];

    private RedirectDemandService $subject;

    protected function setUp(): void
    {
        parent::setUp();
        $backendUserAuthentication = $this->createMock(BackendUserAuthentication::class);
        $backendUserAuthentication->method('isAdmin')->withAnyParameters()->willReturn(true);
        $GLOBALS['BE_USER'] = $backendUserAuthentication;

        $this->subject = $this->get(RedirectDemandService::class);
    }

    #[Test]
    public function getRedirectsReturnsPerDefaultAnEmptyArray(): void
    {
        $result = $this->subject->getRedirects();

        self::assertCount(0, $result);
    }

    #[Test]
    public function getPageTargetReturnsLinkToEffectivePid(): void
    {
        $this->subject->setData(['effectivePid' => 42]);

        self::assertSame('t3://page?uid=42', $this->subject->getPageTarget());
    }

    #[Test]
    public function getRedirectsWithNullSiteReturnsEmptyArray(): void
    {
        $site = new NullSite();
        $data = [];
        $data['site'] = $site;
        $this->subject->setData($data);
        $result = $this->subject->getRedirects();

        self::assertCount(0, $result);
    }

    #[Test]
    public function getRedirectsReturnsArray(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/pages.csv');
        $this->importCSVDataSet(__DIR__ . '/Fixtures/sys_redirect.csv');

        $mainSite = new Site('1-main', 1, [
            'base' => 'https://example.com/',
            'languages' => [
                [
                    'languageId' => 0,
                    'base' => 'https://example.com/',
                    'locale' => 'en-US',
                ],
                [
                    'languageId' => 2,
                    'base' => 'https://example.com/de/',
                    'locale' => 'de-DE',
                ],
            ],
        ]);
        $siteFinder = $this->createSiteFinder($mainSite);
        $site = $siteFinder->getSiteByPageId(1);

        $data = [];
        $data['site'] = $site;
        $data['databaseRow']['sys_language_uid'] = 0;
        $data['effectivePid'] = 1;

        $this->subject->setData($data);
        $result = $this->subject->getRedirects(1);

        self::assertCount(1, $result);
    }

    #[Test]
    public function getRedirectsWithMultiDomainsReturnsArray(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/pages.csv');
        $this->importCSVDataSet(__DIR__ . '/Fixtures/sys_redirect_with_multi_domains.csv');

        $mainSite = new Site('1-main', 1, [
            'base' => 'https://example.org/',
            'languages' => [
                [
                    'languageId' => 0,
                    'base' => 'https://example.com/',
                    'locale' => 'en-US',
                ],
                [
                    'languageId' => 2,
                    'base' => 'https://example.com/de/',
                    'locale' => 'de-DE',
                ],
            ],
        ]);
        $siteFinder = $this->createSiteFinder($mainSite);
        $site = $siteFinder->getSiteByPageId(1);

        $data = [];
        $data['site'] = $site;
        $data['databaseRow']['sys_language_uid'] = 0;
        $data['effectivePid'] = 1;

        $this->subject->setData($data);
        $result = $this->subject->getRedirects(1);

        self::assertCount(2, $result);
    }

    #[Test]
    public function getRedirectsOnlyReturnsRedirectsWithExactPageTarget(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/pages.csv');
        $this->importCSVDataSet(__DIR__ . '/Fixtures/sys_redirect_with_similar_targets.csv');

        $this->subject->setData($this->createDataForPageOne());
        $result = $this->subject->getRedirects(1);

        self::assertCount(3, $result);
        self::assertEqualsCanonicalizing(
            ['t3://page?uid=1', 't3://page?uid=1&L=1', 't3://page?uid=1#c5'],
            array_column($result, 'target')
        );
    }

    #[Test]
    public function preparePaginationOnlyCountsRedirectsWithExactPageTarget(): void
    {
        $this->importCSVDataSet(__DIR__ . '/Fixtures/pages.csv');
        $this->importCSVDataSet(__DIR__ . '/Fixtures/sys_redirect_with_similar_targets.csv');

        $this->subject->setData($this->createDataForPageOne());
        $this->subject->getRedirects(1);
        $pagination = $this->subject->preparePagination($this->subject->getDemand());

        self::assertSame(1, $pagination['startRecord']);
        self::assertSame(3, $pagination['endRecord']);
        self::assertEquals(1, $pagination['numberOfPages']);
    }

    private function createDataForPageOne(): array
    {
        $mainSite = new Site('1-main', 1, [
            'base' => 'https://example.com/',
            'languages' => [
                [
                    'languageId' => 0,
                    'base' => 'https://example.com/',
                    'locale' => 'en-US',
                ],
            ],
        ]);
        $siteFinder = $this->createSiteFinder($mainSite);

        $data = [];
        $data['site'] = $siteFinder->getSiteByPageId(1);
        $data['databaseRow']['sys_language_uid'] = 0;
        $data['effectivePid'] = 1;

        return $data;
    }

    private function createSiteFinder(Site ...$sites): SiteFinder
    {
        $siteConfigurationMock = $this->createMock(SiteConfiguration::class);
        $sitesArray = array_combine(
            array_map(static function (Site $site) {
                return $site->getIdentifier();
            }, $sites),
            $sites
        );
        $siteConfigurationMock->method('getAllExistingSites')->willReturn($sitesArray);
        return new SiteFinder($siteConfigurationMock, $this->createMock(FrontendInterface::class));
    }
}
