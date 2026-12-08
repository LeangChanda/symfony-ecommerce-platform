<?php

namespace AppBundle\Entity;

use AppBundle\Entity\Traits\TimestampsTrait;
use AppBundle\Util\Money;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity(repositoryClass="AppBundle\Repository\CartItemRepository")
 * @ORM\Table(name="cart_items", uniqueConstraints={
 *     @ORM\UniqueConstraint(name="uniq_cart_items_cart_product", columns={"cart_id", "product_id"})
 * })
 * @ORM\HasLifecycleCallbacks
 */
class CartItem
{
    use TimestampsTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity="Cart", inversedBy="items")
     * @ORM\JoinColumn(nullable=false, onDelete="CASCADE")
     */
    private $cart;

    /**
     * @ORM\ManyToOne(targetEntity="Product")
     * @ORM\JoinColumn(nullable=false, onDelete="CASCADE")
     */
    private $product;

    /**
     * @ORM\Column(type="integer")
     */
    private $quantity;

    public function __construct(Cart $cart, Product $product, $quantity)
    {
        $this->cart = $cart;
        $this->product = $product;
        $this->quantity = (int) $quantity;
    }

    public function getId()
    {
        return $this->id;
    }

    public function getCart()
    {
        return $this->cart;
    }

    public function getProduct()
    {
        return $this->product;
    }

    public function getQuantity()
    {
        return $this->quantity;
    }

    public function setQuantity($quantity)
    {
        $this->quantity = (int) $quantity;

        return $this;
    }

    /**
     * Price of this line today (sale price when there is one), as "12.50".
     */
    public function getLineTotal()
    {
        return Money::format(Money::toCents($this->product->getEffectivePrice()) * $this->quantity);
    }

    /**
     * What this line would cost without any sale price.
     */
    public function getRegularLineTotal()
    {
        return Money::format(Money::toCents($this->product->getPrice()) * $this->quantity);
    }
}