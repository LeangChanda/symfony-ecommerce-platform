<?php

namespace AppBundle\Entity;

use AppBundle\Entity\Traits\TimestampsTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @ORM\Entity
 * @ORM\Table(name="inventories")
 * @ORM\HasLifecycleCallbacks
 */
class Inventory
{
    use TimestampsTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\OneToOne(targetEntity="Product", inversedBy="inventory")
     * @ORM\JoinColumn(name="product_id", referencedColumnName="id", nullable=false, unique=true, onDelete="CASCADE")
     */
    private $product;

    /**
     * @ORM\Column(type="integer", options={"default": 0})
     * @Assert\NotNull(message="Please enter the stock quantity.")
     * @Assert\Range(min=0, max=1000000, minMessage="Stock cannot be negative.")
     */
    private $quantity = 0;

    /**
     * @ORM\Column(type="integer", options={"default": 5})
     * @Assert\NotNull(message="Please enter the low-stock level.")
     * @Assert\Range(min=0, max=1000000)
     */
    private $lowStockThreshold = 5;

    public function __construct(Product $product)
    {
        $this->product = $product;
    }

    public function getId()
    {
        return $this->id;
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
        $this->quantity = $quantity;

        return $this;
    }

    public function getLowStockThreshold()
    {
        return $this->lowStockThreshold;
    }

    public function setLowStockThreshold($lowStockThreshold)
    {
        $this->lowStockThreshold = $lowStockThreshold;

        return $this;
    }

    public function isOut()
    {
        return $this->quantity <= 0;
    }

    public function isLow()
    {
        return $this->quantity > 0 && $this->quantity <= $this->lowStockThreshold;
    }
}