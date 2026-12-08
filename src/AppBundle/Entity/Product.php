<?php

namespace AppBundle\Entity;

use AppBundle\Entity\Traits\TimestampsTrait;
use Doctrine\Common\Collections\ArrayCollection;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Validator\Constraints as Assert;
use Symfony\Component\Validator\Context\ExecutionContextInterface;

/**
 * @ORM\Entity(repositoryClass="AppBundle\Repository\ProductRepository")
 * @ORM\Table(name="products", indexes={
 *     @ORM\Index(name="idx_products_status", columns={"status"})
 * })
 * @ORM\HasLifecycleCallbacks
 * @UniqueEntity(
 *     fields={"sku"},
 *     repositoryMethod="findByIncludingDeleted",
 *     message="This SKU is already used by another product (it may be in the trash)."
 * )
 */
class Product
{
    use TimestampsTrait;

    const STATUS_DRAFT = 'draft';
    const STATUS_ACTIVE = 'active';
    const STATUS_ARCHIVED = 'archived';

    const MAX_IMAGES = 8;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\ManyToOne(targetEntity="Category")
     * @ORM\JoinColumn(nullable=false, onDelete="RESTRICT")
     * @Assert\NotNull(message="Please choose a category.")
     */
    private $category;

    /**
     * @ORM\ManyToOne(targetEntity="Brand")
     * @ORM\JoinColumn(nullable=true, onDelete="SET NULL")
     */
    private $brand;

    /**
     * @ORM\Column(type="string", length=64, unique=true)
     * @Assert\NotBlank(message="Please enter a SKU.")
     * @Assert\Length(max=64)
     * @Assert\Regex(
     *     pattern="/^[A-Z0-9][A-Z0-9._-]*$/",
     *     message="A SKU may only contain letters, numbers, dots, dashes and underscores."
     * )
     */
    private $sku;

    /**
     * @ORM\Column(type="string", length=200)
     * @Assert\NotBlank(message="Please enter a product name.")
     * @Assert\Length(max=200)
     */
    private $name;

    /**
     * @ORM\Column(type="string", length=220, unique=true)
     */
    private $slug;

    /**
     * @ORM\Column(type="string", length=255, nullable=true)
     * @Assert\Length(max=255)
     */
    private $shortDescription;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Assert\Length(max=10000)
     */
    private $description;

    /**
     * @ORM\Column(type="decimal", precision=10, scale=2)
     * @Assert\NotBlank(message="Please enter a price.")
     * @Assert\Range(min=0, max=99999999.99, minMessage="The price cannot be negative.")
     */
    private $price;

    /**
     * @ORM\Column(type="decimal", precision=10, scale=2, nullable=true)
     * @Assert\Range(min=0, max=99999999.99, minMessage="The sale price cannot be negative.")
     */
    private $salePrice;

    /**
     * @ORM\Column(type="string", length=20)
     * @Assert\Choice(choices={"draft", "active", "archived"})
     */
    private $status = self::STATUS_DRAFT;

    /**
     * Average of the published ratings (0.00 when there are none).
     * Kept up to date by ReviewManager.
     *
     * @ORM\Column(type="decimal", precision=3, scale=2, options={"default": 0})
     */
    private $ratingAverage = '0.00';

    /**
     * Number of published reviews.
     *
     * @ORM\Column(type="integer", options={"default": 0})
     */
    private $reviewCount = 0;

    /**
     * @ORM\OneToMany(targetEntity="ProductImage", mappedBy="product", cascade={"persist"})
     * @ORM\OrderBy({"id" = "ASC"})
     */
    private $images;

    /**
     * @ORM\OneToOne(targetEntity="Inventory", mappedBy="product", cascade={"persist"})
     * @Assert\Valid
     */
    private $inventory;

    public function __construct()
    {
        $this->images = new ArrayCollection();
        $this->inventory = new Inventory($this);
    }

    public static function statusChoices()
    {
        return [
            'Draft (hidden)' => self::STATUS_DRAFT,
            'Active (for sale)' => self::STATUS_ACTIVE,
            'Archived (hidden)' => self::STATUS_ARCHIVED,
        ];
    }

    /**
     * @Assert\Callback
     */
    public function validateSalePrice(ExecutionContextInterface $context)
    {
        if (null !== $this->salePrice && null !== $this->price && (float) $this->salePrice >= (float) $this->price) {
            $context->buildViolation('The sale price must be lower than the regular price.')
                ->atPath('salePrice')
                ->addViolation();
        }
    }

    public function getId()
    {
        return $this->id;
    }

    public function getCategory()
    {
        return $this->category;
    }

    public function setCategory(Category $category = null)
    {
        $this->category = $category;

        return $this;
    }

    public function getBrand()
    {
        return $this->brand;
    }

    public function setBrand(Brand $brand = null)
    {
        $this->brand = $brand;

        return $this;
    }

    public function getSku()
    {
        return $this->sku;
    }

    public function setSku($sku)
    {
        $this->sku = null === $sku ? null : mb_strtoupper(trim($sku));

        return $this;
    }

    public function getName()
    {
        return $this->name;
    }

    public function setName($name)
    {
        $this->name = null === $name ? null : trim($name);

        return $this;
    }

    public function getSlug()
    {
        return $this->slug;
    }

    public function setSlug($slug)
    {
        $this->slug = $slug;

        return $this;
    }

    public function getShortDescription()
    {
        return $this->shortDescription;
    }

    public function setShortDescription($shortDescription)
    {
        $shortDescription = null === $shortDescription ? null : trim($shortDescription);
        $this->shortDescription = '' === $shortDescription ? null : $shortDescription;

        return $this;
    }

    public function getDescription()
    {
        return $this->description;
    }

    public function setDescription($description)
    {
        $description = null === $description ? null : trim($description);
        $this->description = '' === $description ? null : $description;

        return $this;
    }

    public function getPrice()
    {
        return $this->price;
    }

    public function setPrice($price)
    {
        $this->price = $this->toDecimal($price);

        return $this;
    }

    public function getSalePrice()
    {
        return $this->salePrice;
    }

    public function setSalePrice($salePrice)
    {
        $this->salePrice = $this->toDecimal($salePrice);

        return $this;
    }

    public function isOnSale()
    {
        return null !== $this->salePrice && null !== $this->price && (float) $this->salePrice < (float) $this->price;
    }

    /**
     * The price a customer pays: the sale price when there is a valid one.
     */
    public function getEffectivePrice()
    {
        return $this->isOnSale() ? $this->salePrice : $this->price;
    }

    public function getStatus()
    {
        return $this->status;
    }

    public function setStatus($status)
    {
        $this->status = $status;

        return $this;
    }

    public function isActive()
    {
        return self::STATUS_ACTIVE === $this->status;
    }

    public function getRatingAverage()
    {
        return $this->ratingAverage;
    }

    public function getReviewCount()
    {
        return $this->reviewCount;
    }

    public function setReviewStats($count, $average)
    {
        $this->reviewCount = (int) $count;
        $this->ratingAverage = number_format((float) $average, 2, '.', '');

        return $this;
    }

    public function getImages()
    {
        return $this->images;
    }

    public function addImage(ProductImage $image)
    {
        if (!$this->images->contains($image)) {
            if (!$this->hasPrimaryImage()) {
                $image->setIsPrimary(true);
            }
            $this->images->add($image);
        }

        return $this;
    }

    public function removeImage(ProductImage $image)
    {
        $this->images->removeElement($image);

        return $this;
    }

    public function hasPrimaryImage()
    {
        foreach ($this->images as $image) {
            if ($image->isPrimary()) {
                return true;
            }
        }

        return false;
    }

    /**
     * The primary image, or the first one, or null when there are no images.
     */
    public function getPrimaryImage()
    {
        foreach ($this->images as $image) {
            if ($image->isPrimary()) {
                return $image;
            }
        }

        return $this->images->isEmpty() ? null : $this->images->first();
    }

    /**
     * All images, with the main image first (used by the product gallery).
     */
    public function getImagesPrimaryFirst()
    {
        $primary = $this->getPrimaryImage();
        $ordered = null === $primary ? [] : [$primary];

        foreach ($this->images as $image) {
            if ($image !== $primary) {
                $ordered[] = $image;
            }
        }

        return $ordered;
    }

    /**
     * Whole-number percentage saved, 0 when the product is not on sale.
     */
    public function getDiscountPercent()
    {
        if (!$this->isOnSale() || (float) $this->price <= 0) {
            return 0;
        }

        return (int) round((1 - (float) $this->salePrice / (float) $this->price) * 100);
    }

    public function getInventory()
    {
        return $this->inventory;
    }

    public function getStockQuantity()
    {
        return null === $this->inventory ? 0 : (int) $this->inventory->getQuantity();
    }

    public function isInStock()
    {
        return $this->getStockQuantity() > 0;
    }

    public function __toString()
    {
        return (string) $this->name;
    }

    private function toDecimal($value)
    {
        if (null === $value || '' === $value) {
            return null;
        }

        return number_format((float) $value, 2, '.', '');
    }
}