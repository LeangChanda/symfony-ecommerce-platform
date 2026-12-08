<?php

namespace AppBundle\Repository;

use Doctrine\ORM\EntityRepository;

class SoftDeletableRepository extends EntityRepository
{
    /**
     * Like findBy(), but also returns soft-deleted rows. Used for uniqueness
     * checks (deleted rows still hold their unique values) and for restoring.
     */
    public function findByIncludingDeleted(array $criteria)
    {
        return $this->withTrashed(function () use ($criteria) {
            return $this->findBy($criteria);
        });
    }

    /**
     * Runs the callback with the soft-delete filter switched off,
     * and switches it back on afterwards.
     */
    protected function withTrashed(callable $callback)
    {
        $filters = $this->getEntityManager()->getFilters();
        $wasEnabled = $filters->isEnabled('soft_delete');

        if ($wasEnabled) {
            $filters->disable('soft_delete');
        }

        try {
            return $callback();
        } finally {
            if ($wasEnabled) {
                $filters->enable('soft_delete');
            }
        }
    }
}