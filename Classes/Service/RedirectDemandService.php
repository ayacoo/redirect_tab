<?php

declare(strict_types=1);

namespace Ayacoo\RedirectTab\Service;

use Ayacoo\RedirectTab\Event\ModifyRedirectsEvent;
use Ayacoo\RedirectTab\Repository\PageRedirectRepository;
use Psr\EventDispatcher\EventDispatcherInterface;
use TYPO3\CMS\Core\Site\Entity\NullSite;
use TYPO3\CMS\Core\Site\Entity\Site;
use TYPO3\CMS\Redirects\Repository\Demand;

class RedirectDemandService
{
    protected array $data = [];

    protected ?Demand $demand = null;

    public function __construct(
        private readonly PageRedirectRepository $redirectRepository,
        private readonly EventDispatcherInterface $eventDispatcher
    ) {
    }

    public function getData(): array
    {
        return $this->data;
    }

    public function setData(array $data): void
    {
        $this->data = $data;
    }

    public function getDemand(): ?Demand
    {
        return $this->demand;
    }

    public function setDemand(?Demand $demand): void
    {
        $this->demand = $demand;
    }

    /**
     * @param int $page
     * @return array
     */
    public function getRedirects(int $page = 1): array
    {
        $redirects = [];

        /** @var Site $site */
        $site = $this->data['site'] ?? null;
        if (!$site instanceof NullSite && $site !== null) {
            $languageUid = (int)$this->data['databaseRow']['sys_language_uid'];
            $language = $site->getLanguageById($languageUid);
            $host = $language->getBase()->getHost();

            $this->demand = new Demand(
                $page,
                'source_host',
                'asc',
                ['*', $host],
                '',
                $this->getPageTarget(),
                [],
                0,
                null
            );
            $redirects = $this->redirectRepository->findRedirectsByDemand($this->demand);
        }

        $event = $this->eventDispatcher->dispatch(new ModifyRedirectsEvent($redirects));
        return $event->getRedirects();
    }

    /**
     * Link to the edited page, used to filter the listed redirects and as default target for new redirects
     */
    public function getPageTarget(): string
    {
        return 't3://page?uid=' . (int)($this->data['effectivePid'] ?? 0);
    }

    public function preparePagination(?Demand $demand): array
    {
        $pagination = [];
        if ($demand !== null) {
            $count = $this->redirectRepository->countRedirectsByDemand($demand);
            $numberOfPages = ceil($count / $demand->getLimit());
            $endRecord = $demand->getOffset() + $demand->getLimit();
            if ($endRecord > $count) {
                $endRecord = $count;
            }

            $pagination = [
                'current' => $demand->getPage(),
                'numberOfPages' => $numberOfPages,
                'hasLessPages' => $demand->getPage() > 1,
                'hasMorePages' => $demand->getPage() < $numberOfPages,
                'startRecord' => $demand->getOffset() + 1,
                'endRecord' => $endRecord,
            ];
            if ($pagination['current'] < $pagination['numberOfPages']) {
                $pagination['nextPage'] = $pagination['current'] + 1;
            }
            if ($pagination['current'] > 1) {
                $pagination['previousPage'] = $pagination['current'] - 1;
            }
        }
        return $pagination;
    }
}
