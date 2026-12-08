<?php

namespace AppBundle\Entity;

use AppBundle\Entity\Traits\TimestampsTrait;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity
 * @ORM\Table(name="product_images")
 * @ORM\HasLifecycleCallbacks
 */
class ProductImage
{
    use TimestampsTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity="Product", inversedBy="images")
     * @ORM\JoinColumn(nullable=false, onDelete="CASCADE")
     */
    private $product;

    /**
     * Random file name inside web/uploads/products.
     *
     * @ORM\Column(type="string", length=64)
     */
    private $filename;

    /**
     * The name the file had on the uploader's computer. Display only.
     *
     * @ORM\Column(type="string", length=255)
     */
    private $originalName;

    /**
     * @ORM\Column(type="boolean", options={"default": false})
     */
    private $isPrimary = false;

    public function __construct(Product $product, $filename, $originalName)
    {
        $this->product = $product;
        $this->filename = $filename;
        $this->originalName = mb_substr((string) $originalName, 0, 255);
    }

    public function getId()
    {
        return $this->id;
    }

    public function getProduct()
    {
        return $this->product;
    }

    public function getFilename()
    {
        return $this->filename;
    }

    public function getOriginalName()
    {
        return $this->originalName;
    }

    public function isPrimary()
    {
        return $this->isPrimary;
    }

    public function setIsPrimary($isPrimary)
    {
        $this->isPrimary = (bool) $isPrimary;

        return $this;
    }
}