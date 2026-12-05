<?php

declare(strict_types=1);

namespace Ayacoo\RedirectTab\Repository;

use TYPO3\CMS\Core\Database\Query\QueryBuilder;
use TYPO3\CMS\Redirects\Repository\Demand;
use TYPO3\CMS\Redirects\Repository\RedirectRepository;

/**
 * The core repository only supports a substring match (LIKE '%target%') on the target field.
 * For a page target like "t3://page?uid=1" this also matches "t3://page?uid=10", "t3://page?uid=1234" etc.
 *
 * This repository narrows the target constraint to an exact match, optionally followed by
 * further link parameters ("&...") or a fragment ("#..."). As the constraint is added to the
 * query builder of the demand, it applies to the result list and the pagination count alike.
 */
class PageRedirectRepository extends RedirectRepository
{
    protected function getQueryBuilderForDemand(Demand $demand, bool $createCountQuery = false): QueryBuilder
    {
        $queryBuilder = parent::getQueryBuilderForDemand($demand, $createCountQuery);

        if ($demand->hasTarget()) {
            $target = $demand->getTarget();
            $escapedTarget = $queryBuilder->escapeLikeWildcards($target);
            $queryBuilder->andWhere(
                $queryBuilder->expr()->or(
                    $queryBuilder->expr()->eq(
                        'target',
                        $queryBuilder->createNamedParameter($target)
                    ),
                    $queryBuilder->expr()->like(
                        'target',
                        $queryBuilder->createNamedParameter($escapedTarget . '&%')
                    ),
                    $queryBuilder->expr()->like(
                        'target',
                        $queryBuilder->createNamedParameter($escapedTarget . '#%')
                    )
                )
            );
        }

        return $queryBuilder;
    }
}
