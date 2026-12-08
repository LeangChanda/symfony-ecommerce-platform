<?php

namespace AppBundle\Entity;

use AppBundle\Entity\Traits\TimestampsTrait;
use Doctrine\ORM\Mapping as ORM;

/**
 * A product a customer saved for later.
 *
 * Favorites are removed for real (not soft-deleted): the (user, product) pair
 * is unique, so a hidden row would block favoriting the product again.
 *
 * @ORM\Entity
 * @ORM\Table(name="favorites", uniqueConstraints={
 *     @ORM\UniqueConstraint(name="uniq_favorites_user_product", columns={"user_id", "product_id"})
 * })
 * @ORM\HasLifecycleCallbacks
 */
class Favorite
{
    use TimestampsTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity="User")
     * @ORM\JoinColumn(nullable=false, onDelete="CASCADE")
     */
    private $user;

    /**
     * @ORM\ManyToOne(targetEntity="Product")
     * @ORM\JoinColumn(nullable=false, onDelete="CASCADE")
     */
    private $product;

    public function __construct(User $user, Product $product)
    {
        $this->user = $user;
        $this->product = $product;
    }

    public function getId()
    {
        return $this->id;
    }

    public function getUser()
    {
        return $this->user;
    }

    public function getProduct()
    {
        return $this->product;
    }
}