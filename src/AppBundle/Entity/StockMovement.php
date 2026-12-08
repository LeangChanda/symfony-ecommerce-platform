<?php

namespace AppBundle\Entity;

use AppBundle\Entity\Traits\TimestampsTrait;
use Doctrine\ORM\Mapping as ORM;

/**
 * Append-only history of stock changes.
 *
 * @ORM\Entity
 * @ORM\Table(name="stock_movements", indexes={
 *     @ORM\Index(name="idx_stock_movements_product_created", columns={"product_id", "created_at"})
 * })
 * @ORM\HasLifecycleCallbacks
 */
class StockMovement
{
    use TimestampsTrait;

    const TYPE_INITIAL = 'initial';
    const TYPE_ADJUSTMENT = 'adjustment';
    const TYPE_SALE = 'sale';
    const TYPE_RETURN = 'return';

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity="Product")
     * @ORM\JoinColumn(nullable=false, onDelete="CASCADE")
     */
    private $product;

    /**
     * @ORM\Column(type="string", length=20)
     */
    private $type;

    /**
     * Signed: +10 added stock, -3 removed stock.
     *
     * @ORM\Column(type="integer")
     */
    private $quantityChange;

    /**
     * @ORM\Column(type="integer")
     */
    private $quantityAfter;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     */
    private $note;

    /**
     * Email of whoever made the change, copied as text so the history
     * survives even if that account is deleted later.
     *
     * @ORM\Column(type="string", length=180, nullable=true)
     */
    private $actorEmail;

    public function __construct(Product $product, $type, $quantityChange, $quantityAfter, $note = null, $actorEmail = null)
    {
        $this->product = $product;
        $this->type = $type;
        $this->quantityChange = (int) $quantityChange;
        $this->quantityAfter = (int) $quantityAfter;
        $this->note = $note;
        $this->actorEmail = $actorEmail;
    }

    public function getId()
    {
        return $this->id;
    }

    public function getProduct()
    {
        return $this->product;
    }

    public function getType()
    {
        return $this->type;
    }

    public function getQuantityChange()
    {
        return $this->quantityChange;
    }

    public function getQuantityAfter()
    {
        return $this->quantityAfter;
    }

    public function getNote()
    {
        return $this->note;
    }

    public function getActorEmail()
    {
        return $this->actorEmail;
    }
}