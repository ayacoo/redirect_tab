<?php

declare(strict_types=1);

namespace Ayacoo\RedirectTab\Tests\Functional\Form\Element;

use PHPUnit\Framework\Attributes\Test;
use TYPO3\CMS\Backend\Form\NodeFactory;
use TYPO3\CMS\Backend\Routing\Route;
use TYPO3\CMS\Core\Core\SystemEnvironmentBuilder;
use TYPO3\CMS\Core\Http\NormalizedParams;
use TYPO3\CMS\Core\Http\ServerRequest;
use TYPO3\CMS\Core\Localization\LanguageServiceFactory;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\TestingFramework\Core\Functional\FunctionalTestCase;

final class RedirectElementTest extends FunctionalTestCase
{
    protected array $coreExtensionsToLoad = ['redirects'];

    protected array $testExtensionsToLoad = ['redirect_tab'];

    protected function setUp(): void
    {
        parent::setUp();
        $this->importCSVDataSet(__DIR__ . '/Fixtures/be_users.csv');
        $this->importCSVDataSet(__DIR__ . '/Fixtures/sys_redirect.csv');

        $backendUser = $this->setUpBackendUser(1);
        $GLOBALS['LANG'] = $this->get(LanguageServiceFactory::class)->createFromUserPreferences($backendUser);
    }

    #[Test]
    public function renderDoesNotLinkSourcePathOfRedirectWithoutSourceHost(): void
    {
        $html = $this->renderElement('/');

        self::assertStringContainsString('data-uid="1"', $html);
        self::assertStringNotContainsString('href="javascript:', $html);
    }

    #[Test]
    public function renderLinksRedirectWithSourceHost(): void
    {
        $html = $this->renderElement('https://example.com/');

        self::assertStringContainsString('href="https://example.com/test"', $html);
    }

    #[Test]
    public function renderAcceptsPageParameterBeyondTheLastPage(): void
    {
        $html = $this->renderElement('https://example.com/', ['page' => (string)PHP_INT_MAX]);

        self::assertStringNotContainsString('data-uid=', $html);
    }

    private function renderElement(string $siteBase, array $queryParams = []): string
    {
        $request = (new ServerRequest('https://example.com/typo3/record/edit'))
            ->withQueryParams($queryParams)
            ->withAttribute('applicationType', SystemEnvironmentBuilder::REQUESTTYPE_BE)
            ->withAttribute('route', new Route('/record/edit', ['packageName' => 'typo3/cms-backend']));
        $request = $request->withAttribute('normalizedParams', NormalizedParams::createFromRequest($request));
        $GLOBALS['TYPO3_REQUEST'] = $request;

        $site = new Site('1-main', 1, [
            'base' => $siteBase,
            'languages' => [
                [
                    'languageId' => 0,
                    'base' => '/',
                    'locale' => 'en-US',
                ],
            ],
        ]);

        return $this->get(NodeFactory::class)->create([
            'renderType' => 'listRedirects',
            'site' => $site,
            'databaseRow' => ['sys_language_uid' => 0],
            'effectivePid' => 1,
        ])->render()['html'];
    }
}
