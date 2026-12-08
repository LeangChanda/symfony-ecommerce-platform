<?php

namespace AppBundle\Entity\Traits;

use Doctrine\ORM\Mapping as ORM;

/**
 * Adds createdAt, updatedAt and deletedAt (soft delete) to an entity.
 *
 * The entity using this trait MUST also have @ORM\HasLifecycleCallbacks
 * in its class docblock, otherwise the timestamps are never filled in.
 */
trait TimestampsTrait
{
    /**
     * @ORM\Column(type="datetime")
     */
    private $createdAt;

    /**
     * @ORM\Column(type="datetime")
     */
    private $updatedAt;

    /**
     * @ORM\Column(type="datetime", nullable=true)
     */
    private $deletedAt;

    /**
     * @ORM\PrePersist
     */
    public function initTimestamps()
    {
        $now = new \DateTime();

        if (null === $this->createdAt) {
            $this->createdAt = $now;
        }

        if (null === $this->updatedAt) {
            $this->updatedAt = $now;
        }
    }

    /**
     * @ORM\PreUpdate
     */
    public function refreshUpdatedAt()
    {
        $this->updatedAt = new \DateTime();
    }

    public function getCreatedAt()
    {
        return $this->createdAt;
    }

    public function getUpdatedAt()
    {
        return $this->updatedAt;
    }

    public function getDeletedAt()
    {
        return $this->deletedAt;
    }

    public function isDeleted()
    {
        return null !== $this->deletedAt;
    }

    public function softDelete()
    {
        if (null === $this->deletedAt) {
            $this->deletedAt = new \DateTime();
        }

        return $this;
    }

    public function restore()
    {
        $this->deletedAt = null;

        return $this;
    }
}