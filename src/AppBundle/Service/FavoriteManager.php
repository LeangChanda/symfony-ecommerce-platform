<?php

namespace AppBundle\Service;

use AppBundle\Entity\Favorite;
use AppBundle\Entity\Product;
use AppBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class FavoriteManager
{
    private $em;

    /** @var array user id => list of favorited product ids (cached per request) */
    private $idsCache = [];

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
    }

    /**
     * Adds the product to the user's favorites, or removes it when it is already there.
     *
     * @return bool true when the product is now a favorite
     */
    public function toggle(User $user, Product $product)
    {
        $existing = $this->em->getRepository(Favorite::class)->findOneBy([
            'user' => $user,
            'product' => $product,
        ]);

        unset($this->idsCache[$user->getId()]);

        if (null !== $existing) {
            $this->em->remove($existing);
            $this->em->flush();

            return false;
        }

        $this->em->persist(new Favorite($user, $product));
        $this->em->flush();

        return true;
    }

    public function isFavorite(User $user, Product $product)
    {
        return in_array((int) $product->getId(), $this->favoriteIds($user), true);
    }

    /**
     * One query per request, however many product cards the page shows.
     *
     * @return int[]
     */
    public function favoriteIds(User $user)
    {
        $userId = $user->getId();

        if (!isset($this->idsCache[$userId])) {
            $rows = $this->em->createQuery(
                'SELECT IDENTITY(f.product) AS productId FROM AppBundle\Entity\Favorite f WHERE f.user = :user'
            )->setParameter('user', $user)->getScalarResult();

            $this->idsCache[$userId] = array_map('intval', array_column($rows, 'productId'));
        }

        return $this->idsCache[$userId];
    }
}