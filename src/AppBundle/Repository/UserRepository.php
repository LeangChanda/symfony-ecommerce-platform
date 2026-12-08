<?php

namespace AppBundle\Repository;

class UserRepository extends SoftDeletableRepository
{
    public function findByEmailIncludingDeleted(array $criteria)
    {
        return $this->findByIncludingDeleted($criteria);
    }
}