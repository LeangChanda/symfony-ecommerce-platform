<?php

namespace AppBundle\Entity;

use AppBundle\Entity\Traits\TimestampsTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * One customer's review of one product.
 *
 * The author's display name is copied onto the review as text, so the page
 * never has to load the user (which may be deleted or hidden by now).
 * Reviews are removed for real: the (user, product) pair is unique.
 *
 * @ORM\Entity(repositoryClass="AppBundle\Repository\ReviewRepository")
 * @ORM\Table(name="reviews",
 *     uniqueConstraints={
 *         @ORM\UniqueConstraint(name="uniq_reviews_user_product", columns={"user_id", "product_id"})
 *     },
 *     indexes={
 *         @ORM\Index(name="idx_reviews_product_published", columns={"product_id", "is_published"})
 *     }
 * )
 * @ORM\HasLifecycleCallbacks
 */
class Review
{
    use TimestampsTrait;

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
     * @ORM\ManyToOne(targetEntity="User")
     * @ORM\JoinColumn(nullable=false, onDelete="CASCADE")
     */
    private $user;

    /**
     * @ORM\Column(type="string", length=100)
     */
    private $authorName = '';

    /**
     * @ORM\Column(type="integer")
     * @Assert\NotNull(message="Please choose a rating.")
     * @Assert\Range(min=1, max=5, minMessage="Please choose a rating.", maxMessage="Please choose a rating.")
     */
    private $rating;

    /**
     * @ORM\Column(type="string", length=100, nullable=true)
     * @Assert\Length(max=100)
     */
    private $title;

    /**
     * @ORM\Column(type="text", nullable=true)
     * @Assert\Length(max=2000)
     */
    private $comment;

    /**
     * @ORM\Column(type="boolean", options={"default": true})
     */
    private $isPublished = true;

    public function __construct(Product $product, User $user)
    {
        $this->product = $product;
        $this->user = $user;
    }

    public function getId()
    {
        return $this->id;
    }

    public function getProduct()
    {
        return $this->product;
    }

    public function getUser()
    {
        return $this->user;
    }

    public function getAuthorName()
    {
        return $this->authorName;
    }

    public function setAuthorName($authorName)
    {
        $this->authorName = (string) $authorName;

        return $this;
    }

    public function getRating()
    {
        return $this->rating;
    }

    public function setRating($rating)
    {
        $this->rating = $rating;

        return $this;
    }

    public function getTitle()
    {
        return $this->title;
    }

    public function setTitle($title)
    {
        $title = null === $title ? null : trim($title);
        $this->title = '' === $title ? null : $title;

        return $this;
    }

    public function getComment()
    {
        return $this->comment;
    }

    public function setComment($comment)
    {
        $comment = null === $comment ? null : trim($comment);
        $this->comment = '' === $comment ? null : $comment;

        return $this;
    }

    public function isPublished()
    {
        return $this->isPublished;
    }

    public function setIsPublished($isPublished)
    {
        $this->isPublished = (bool) $isPublished;

        return $this;
    }
}