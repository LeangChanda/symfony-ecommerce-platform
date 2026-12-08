<?php

namespace AppBundle\Repository;

use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

class CatalogRepository extends SoftDeletableRepository
{
    /**
     * @param string $term    text to look for in the name ('' = no search)
     * @param string $status  '' (all), 'active', 'inactive' or 'deleted' (trash)
     *
     * @return array ['items' => object[], 'total' => int]
     */
    public function search($term, $status, $page, $perPage)
    {
        $qb = $this->createQueryBuilder('e')
            ->orderBy('e.name', 'ASC')
            ->addOrderBy('e.id', 'ASC');

        if ('' !== $term) {
            $qb->andWhere('e.name LIKE :term')
                ->setParameter('term', '%' . addcslashes($term, '%_\\') . '%');
        }

        if ('active' === $status) {
            $qb->andWhere('e.isActive = :flag')->setParameter('flag', true);
        } elseif ('inactive' === $status) {
            $qb->andWhere('e.isActive = :flag')->setParameter('flag', false);
        }

        $qb->setFirstResult(($page - 1) * $perPage)->setMaxResults($perPage);

        if ('deleted' !== $status) {
            return $this->run($qb);
        }

        // Trash view: show only rows hidden by the soft-delete filter.
        $qb->andWhere('e.deletedAt IS NOT NULL');
        $filters = $this->getEntityManager()->getFilters();
        $wasEnabled = $filters->isEnabled('soft_delete');

        if ($wasEnabled) {
            $filters->disable('soft_delete');
        }

        try {
            return $this->run($qb);
        } finally {
            if ($wasEnabled) {
                $filters->enable('soft_delete');
            }
        }
    }

    private function run(QueryBuilder $qb)
    {
        $paginator = new Paginator($qb, false);

        return [
            'items' => iterator_to_array($paginator->getIterator()),
            'total' => count($paginator),
        ];
    }
}