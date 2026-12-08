<?php

namespace AppBundle\Repository;

use AppBundle\Entity\Product;
use Doctrine\ORM\EntityRepository;

class ReviewRepository extends EntityRepository
{
    /**
     * @return \AppBundle\Entity\Review[] newest first
     */
    public function findPublished(Product $product, $page, $perPage)
    {
        return $this->createQueryBuilder('r')
            ->where('r.product = :product')
            ->andWhere('r.isPublished = :published')
            ->setParameter('product', $product)
            ->setParameter('published', true)
            ->orderBy('r.id', 'DESC')
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage)
            ->getQuery()
            ->getResult();
    }

    /**
     * How many published reviews each star level has.
     *
     * @return int[] [5 => n, 4 => n, 3 => n, 2 => n, 1 => n]
     */
    public function getDistribution(Product $product)
    {
        $rows = $this->createQueryBuilder('r')
            ->select('r.rating AS stars, COUNT(r.id) AS total')
            ->where('r.product = :product')
            ->andWhere('r.isPublished = :published')
            ->setParameter('product', $product)
            ->setParameter('published', true)
            ->groupBy('r.rating')
            ->getQuery()
            ->getArrayResult();

        $distribution = [5 => 0, 4 => 0, 3 => 0, 2 => 0, 1 => 0];

        foreach ($rows as $row) {
            $stars = (int) $row['stars'];

            if (isset($distribution[$stars])) {
                $distribution[$stars] = (int) $row['total'];
            }
        }

        return $distribution;
    }
}