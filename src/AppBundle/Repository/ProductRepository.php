<?php

namespace AppBundle\Repository;

use AppBundle\Entity\Brand;
use AppBundle\Entity\Category;
use AppBundle\Entity\Product;
use AppBundle\Entity\Favorite;
use AppBundle\Entity\User;
use Doctrine\ORM\QueryBuilder;
use Doctrine\ORM\Tools\Pagination\Paginator;

class ProductRepository extends SoftDeletableRepository
{
    /** DQL for "the price the customer pays". */
    const EFFECTIVE_PRICE = 'CASE WHEN p.salePrice IS NOT NULL AND p.salePrice < p.price THEN p.salePrice ELSE p.price END';

    // ---------------------------------------------------------------
    // Admin
    // ---------------------------------------------------------------

    /**
     * @param array $criteria q (text), category (id), brand (id),
     *                        status ('', draft, active, archived, deleted), stock ('', low, out)
     *
     * @return array ['items' => Product[], 'total' => int]
     */
    public function search(array $criteria, $page, $perPage)
    {
        $qb = $this->createQueryBuilder('p')
            ->leftJoin('p.category', 'c')
            ->leftJoin('p.brand', 'b')
            ->leftJoin('p.inventory', 'i')
            ->addSelect('c', 'b', 'i')
            ->orderBy('p.id', 'DESC');

        if ('' !== $criteria['q']) {
            $qb->andWhere('(p.name LIKE :q OR p.sku LIKE :q)')
                ->setParameter('q', '%' . addcslashes($criteria['q'], '%_\\') . '%');
        }

        if ($criteria['category'] > 0) {
            $qb->andWhere('p.category = :category')->setParameter('category', $criteria['category']);
        }

        if ($criteria['brand'] > 0) {
            $qb->andWhere('p.brand = :brand')->setParameter('brand', $criteria['brand']);
        }

        if (in_array($criteria['status'], ['draft', 'active', 'archived'], true)) {
            $qb->andWhere('p.status = :status')->setParameter('status', $criteria['status']);
        }

        if ('low' === $criteria['stock']) {
            $qb->andWhere('i.quantity > 0 AND i.quantity <= i.lowStockThreshold');
        } elseif ('out' === $criteria['stock']) {
            $qb->andWhere('i.quantity = 0');
        }

        $qb->setFirstResult(($page - 1) * $perPage)->setMaxResults($perPage);

        if ('deleted' !== $criteria['status']) {
            return $this->run($qb);
        }

        $qb->andWhere('p.deletedAt IS NOT NULL');

        return $this->withTrashed(function () use ($qb) {
            return $this->run($qb);
        });
    }

    public function countByCategory(Category $category)
    {
        return $this->countAll('p.category = :entity', $category);
    }

    public function countByBrand(Brand $brand)
    {
        return $this->countAll('p.brand = :entity', $brand);
    }

    // ---------------------------------------------------------------
    // Storefront (what customers can see)
    // ---------------------------------------------------------------

    /**
     * @param array $criteria q, category (slug), brand (slug), min, max (decimal strings or null),
     *                        sort (newest, price_asc, price_desc, name_asc), in_stock, on_sale (bool)
     *
     * @return array ['items' => Product[], 'total' => int]
     */
    public function searchStorefront(array $criteria, $page, $perPage)
    {
        $qb = $this->storefrontQuery();

        $words = preg_split('/\s+/u', $criteria['q'], -1, PREG_SPLIT_NO_EMPTY) ?: [];

        foreach (array_slice($words, 0, 5) as $index => $word) {
            $qb->andWhere(sprintf(
                '(p.name LIKE :w%1$d OR p.sku LIKE :w%1$d OR p.shortDescription LIKE :w%1$d OR b.name LIKE :w%1$d)',
                $index
            ))->setParameter('w' . $index, '%' . addcslashes($word, '%_\\') . '%');
        }

        if ('' !== $criteria['category']) {
            $qb->andWhere('c.slug = :categorySlug')->setParameter('categorySlug', $criteria['category']);
        }

        if ('' !== $criteria['brand']) {
            $qb->andWhere('b.slug = :brandSlug')->setParameter('brandSlug', $criteria['brand']);
        }

        if (null !== $criteria['min']) {
            $qb->andWhere('(' . self::EFFECTIVE_PRICE . ') >= :minPrice')->setParameter('minPrice', $criteria['min']);
        }

        if (null !== $criteria['max']) {
            $qb->andWhere('(' . self::EFFECTIVE_PRICE . ') <= :maxPrice')->setParameter('maxPrice', $criteria['max']);
        }

        if ($criteria['in_stock']) {
            $qb->andWhere('i.quantity > 0');
        }

        if ($criteria['on_sale']) {
            $qb->andWhere('p.salePrice IS NOT NULL AND p.salePrice < p.price');
        }

        switch ($criteria['sort']) {
            case 'price_asc':
            case 'price_desc':
                $qb->addSelect('(' . self::EFFECTIVE_PRICE . ') AS HIDDEN effective_price')
                    ->orderBy('effective_price', 'price_asc' === $criteria['sort'] ? 'ASC' : 'DESC')
                    ->addOrderBy('p.id', 'DESC');
                break;
            case 'name_asc':
                $qb->orderBy('p.name', 'ASC')->addOrderBy('p.id', 'ASC');
                break;
            case 'rating':
                $qb->orderBy('p.ratingAverage', 'DESC')
                    ->addOrderBy('p.reviewCount', 'DESC')
                    ->addOrderBy('p.id', 'DESC');
                break;
            default:
                $qb->orderBy('p.id', 'DESC');
        }

        $qb->setFirstResult(($page - 1) * $perPage)->setMaxResults($perPage);

        return $this->run($qb);
    }

    /**
     * @return Product|null a product customers are allowed to see
     */
    public function findActiveBySlug($slug)
    {
        return $this->storefrontQuery()
            ->andWhere('p.slug = :slug')
            ->setParameter('slug', $slug)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * @return Product|null a product customers are allowed to see
     */
    public function findActiveById($id)
    {
        return $this->storefrontQuery()
            ->andWhere('p.id = :id')
            ->setParameter('id', (int) $id)
            ->getQuery()
            ->getOneOrNullResult();
    }

    /**
     * Visible products the user has favorited, newest favorite first.
     *
     * @return array ['items' => Product[], 'total' => int]
     */
    public function findFavoritesOf(User $user, $page, $perPage)
    {
        $qb = $this->storefrontQuery()
            ->innerJoin(Favorite::class, 'f', 'WITH', 'f.product = p')
            ->andWhere('f.user = :user')
            ->setParameter('user', $user)
            ->orderBy('f.id', 'DESC')
            ->setFirstResult(($page - 1) * $perPage)
            ->setMaxResults($perPage);

        return $this->run($qb);
    }

    /**
     * @return Product[]
     */
    public function findLatestActive($limit)
    {
        return $this->storefrontQuery()
            ->orderBy('p.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * @return Product[]
     */
    public function findOnSale($limit)
    {
        return $this->storefrontQuery()
            ->andWhere('p.salePrice IS NOT NULL AND p.salePrice < p.price')
            ->orderBy('p.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Other visible products of the same category.
     *
     * @return Product[]
     */
    public function findRelated(Product $product, $limit)
    {
        return $this->storefrontQuery()
            ->andWhere('p.category = :category')
            ->andWhere('p.id <> :id')
            ->setParameter('category', $product->getCategory())
            ->setParameter('id', $product->getId())
            ->orderBy('p.id', 'DESC')
            ->setMaxResults($limit)
            ->getQuery()
            ->getResult();
    }

    /**
     * Base query for everything customers see: active products in an active category.
     * The soft-delete filter already hides trashed rows.
     */
    private function storefrontQuery()
    {
        return $this->createQueryBuilder('p')
            ->innerJoin('p.category', 'c')
            ->leftJoin('p.brand', 'b')
            ->leftJoin('p.inventory', 'i')
            ->addSelect('c', 'b', 'i')
            ->where('p.status = :status')
            ->andWhere('c.isActive = :categoryActive')
            ->setParameter('status', Product::STATUS_ACTIVE)
            ->setParameter('categoryActive', true);
    }

    /**
     * Counts products including trashed ones.
     */
    private function countAll($condition, $entity)
    {
        return $this->withTrashed(function () use ($condition, $entity) {
            return (int) $this->createQueryBuilder('p')
                ->select('COUNT(p.id)')
                ->where($condition)
                ->setParameter('entity', $entity)
                ->getQuery()
                ->getSingleScalarResult();
        });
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