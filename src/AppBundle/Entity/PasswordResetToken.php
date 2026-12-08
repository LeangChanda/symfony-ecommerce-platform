<?php

namespace AppBundle\Entity;

use AppBundle\Entity\Traits\TimestampsTrait;
use Doctrine\ORM\Mapping as ORM;

/**
 * @ORM\Entity
 * @ORM\Table(name="password_reset_tokens", indexes={
 *     @ORM\Index(name="idx_prt_expires_at", columns={"expires_at"})
 * })
 * @ORM\HasLifecycleCallbacks
 */
class PasswordResetToken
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
     * SHA-256 hash of the token that was emailed to the user.
     *
     * @ORM\Column(type="string", length=64, unique=true)
     */
    private $tokenHash;

    /**
     * @ORM\Column(type="datetime")
     */
    private $expiresAt;

    public function __construct(User $user, $tokenHash, \DateTime $expiresAt)
    {
        $this->user = $user;
        $this->tokenHash = $tokenHash;
        $this->expiresAt = $expiresAt;
    }

    public function getId()
    {
        return $this->id;
    }

    public function getUser()
    {
        return $this->user;
    }

    public function getTokenHash()
    {
        return $this->tokenHash;
    }

    public function getExpiresAt()
    {
        return $this->expiresAt;
    }

    public function isExpired()
    {
        return $this->expiresAt < new \DateTime();
    }
}