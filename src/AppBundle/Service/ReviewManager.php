<?php

namespace AppBundle\Service;

use AppBundle\Entity\Product;
use AppBundle\Entity\Review;
use AppBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class ReviewManager
{
    private $em;

    public function __construct(EntityManagerInterface $em)
    {
        $this->em = $em;
    }

    /**
     * @return Review|null the customer's own review of this product
     */
    public function findForUser(User $user, Product $product)
    {
        return $this->em->getRepository(Review::class)->findOneBy([
            'user' => $user,
            'product' => $product,
        ]);
    }

    public function findPublished(Product $product, $page, $perPage)
    {
        return $this->em->getRepository(Review::class)->findPublished($product, $page, $perPage);
    }

    public function getDistribution(Product $product)
    {
        return $this->em->getRepository(Review::class)->getDistribution($product);
    }

    /**
     * Saves a new or edited review and refreshes the product's average, in one transaction.
     */
    public function save(Review $review)
    {
        $review->setAuthorName($this->displayName($review->getUser()));

        $this->em->transactional(function () use ($review) {
            $this->em->persist($review);
            $this->em->flush();
            $this->recalculate($review->getProduct());
        });
    }

    public function delete(Review $review)
    {
        $product = $review->getProduct();

        $this->em->transactional(function () use ($review, $product) {
            $this->em->remove($review);
            $this->em->flush();
            $this->recalculate($product);
        });
    }

    /**
     * Recomputes rating_average and review_count from the published reviews.
     * The Phase 6 admin must call this after hiding or showing a review.
     */
    public function recalculate(Product $product)
    {
        $row = $this->em->createQuery(
            'SELECT COUNT(r.id) AS reviewTotal, AVG(r.rating) AS ratingMean
             FROM AppBundle\Entity\Review r
             WHERE r.product = :product AND r.isPublished = :published'
        )
            ->setParameter('product', $product)
            ->setParameter('published', true)
            ->getSingleResult();

        $product->setReviewStats((int) $row['reviewTotal'], null === $row['ratingMean'] ? 0 : $row['ratingMean']);
        $this->em->flush();
    }

    /**
     * "Chanda S." - first name and the initial of the last name.
     */
    private function displayName(User $user)
    {
        $profile = $user->getProfile();
        $initial = mb_substr((string) $profile->getLastName(), 0, 1);
        $name = trim($profile->getFirstName() . ('' !== $initial ? ' ' . mb_strtoupper($initial) . '.' : ''));

        return mb_substr($name, 0, 100);
    }
}