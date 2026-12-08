<?php

namespace AppBundle\Entity;

use AppBundle\Entity\Traits\TimestampsTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @ORM\Entity
 * @ORM\Table(name="user_profiles")
 * @ORM\HasLifecycleCallbacks
 */
class UserProfile
{
    use TimestampsTrait;

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\OneToOne(targetEntity="User", inversedBy="profile")
     * @ORM\JoinColumn(name="user_id", referencedColumnName="id", nullable=false, unique=true, onDelete="CASCADE")
     */
    private $user;

    /**
     * @ORM\Column(type="string", length=100)
     * @Assert\NotBlank(message="Please enter your first name.")
     * @Assert\Length(max=100)
     */
    private $firstName;

    /**
     * @ORM\Column(type="string", length=100)
     * @Assert\NotBlank(message="Please enter your last name.")
     * @Assert\Length(max=100)
     */
    private $lastName;

    /**
     * @ORM\Column(type="string", length=30, nullable=true)
     * @Assert\Regex(pattern="/^[0-9+() -]{6,30}$/", message="Please enter a valid phone number.")
     */
    private $phone;

    public function __construct(User $user)
    {
        $this->user = $user;
    }

    public function getId()
    {
        return $this->id;
    }

    public function getUser()
    {
        return $this->user;
    }

    public function getFirstName()
    {
        return $this->firstName;
    }

    public function setFirstName($firstName)
    {
        $this->firstName = null === $firstName ? null : trim($firstName);

        return $this;
    }

    public function getLastName()
    {
        return $this->lastName;
    }

    public function setLastName($lastName)
    {
        $this->lastName = null === $lastName ? null : trim($lastName);

        return $this;
    }

    public function getFullName()
    {
        return trim($this->firstName . ' ' . $this->lastName);
    }

    public function getPhone()
    {
        return $this->phone;
    }

    public function setPhone($phone)
    {
        $phone = null === $phone ? null : trim($phone);
        $this->phone = '' === $phone ? null : $phone;

        return $this;
    }
}