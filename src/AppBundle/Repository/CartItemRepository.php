<?php

namespace AppBundle\Repository;

use AppBundle\Entity\Product;
use AppBundle\Entity\User;
use Doctrine\ORM\EntityRepository;

class CartItemRepository extends EntityRepository
{
    /**
     * Cart items of the user whose product can still be bought.
     * Items of hidden products (draft, archived, trashed, inactive category)
     * are left out on purpose.
     *
     * @return \AppBundle\Entity\CartItem[]
     */
    public function findVisibleByUser(User $user)
    {
        return $this->visibleQuery()
            ->andWhere('cart.user = :user')
            ->setParameter('user', $user)
            ->orderBy('ci.id', 'ASC')
            ->getQuery()
            ->getResult();
    }

    /**
     * Finds one cart item, only if it belongs to this user.
     *
     * @param bool $visibleOnly also require that the product can still be bought
     *
     * @return \AppBundle\Entity\CartItem|null
     */
    public function findOwned(User $user, $id, $visibleOnly)
    {
        $qb = $visibleOnly
            ? $this->visibleQuery()
            : $this->createQueryBuilder('ci')->innerJoin('ci.cart', 'cart');

        return $qb
            ->andWhere('cart.user = :user')
            ->andWhere('ci.id = :id')
            ->setParameter('user', $user)
            ->setParameter('id', (int) $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Total number of units in the user's cart (for the navbar badge).
     */
    public function countQuantity(User $user)
    {
        return (int) $this->createQueryBuilder('ci')
            ->select('COALESCE(SUM(ci.quantity), 0)')
            ->innerJoin('ci.cart', 'cart')
            ->where('cart.user = :user')
            ->setParameter('user', $user)
            ->getQuery()
            ->getSingleScalarResult();
    }

    private function visibleQuery()
    {
        return $this->createQueryBuilder('ci')
            ->innerJoin('ci.cart', 'cart')
            ->innerJoin('ci.product', 'p')
            ->innerJoin('p.category', 'c')
            ->leftJoin('p.brand', 'b')
            ->leftJoin('p.inventory', 'i')
            ->addSelect('p', 'c', 'b', 'i')
            ->where('p.status = :status')
            ->andWhere('c.isActive = :categoryActive')
            ->setParameter('status', Product::STATUS_ACTIVE)
            ->setParameter('categoryActive', true);
    }
}