<?php

namespace AppBundle\Entity;

use AppBundle\Entity\Traits\TimestampsTrait;
use Doctrine\ORM\Mapping as ORM;
use Symfony\Bridge\Doctrine\Validator\Constraints\UniqueEntity;
use Symfony\Component\Security\Core\User\AdvancedUserInterface;
use Symfony\Component\Validator\Constraints as Assert;

/**
 * @ORM\Entity(repositoryClass="AppBundle\Repository\UserRepository")
 * @ORM\Table(name="users")
 * @ORM\HasLifecycleCallbacks
 * @UniqueEntity(
 *     fields={"email"},
 *     repositoryMethod="findByEmailIncludingDeleted",
 *     message="This email address is already registered."
 * )
 */
class User implements AdvancedUserInterface, \Serializable
{
    use TimestampsTrait;

    const ROLE_CUSTOMER = 'ROLE_CUSTOMER';
    const ROLE_ADMIN = 'ROLE_ADMIN';

    /**
     * @ORM\Id
     * @ORM\GeneratedValue
     * @ORM\Column(type="integer")
     */
    private $id;

    /**
     * @ORM\Column(type="string", length=180, unique=true)
     * @Assert\NotBlank(message="Please enter your email address.")
     * @Assert\Email(message="Please enter a valid email address.")
     * @Assert\Length(max=180)
     */
    private $email;

    /**
     * @ORM\Column(type="string", length=255)
     */
    private $password;

    /**
     * Not persisted. Only used while registering or changing a password.
     */
    private $plainPassword;

    /**
     * @ORM\Column(type="simple_array")
     */
    private $roles = [];

    /**
     * @ORM\Column(type="boolean", options={"default": true})
     */
    private $isActive = true;

    /**
     * @ORM\OneToOne(targetEntity="UserProfile", mappedBy="user", cascade={"persist", "remove"})
     * @Assert\Valid
     */
    private $profile;

    public function __construct()
    {
        $this->profile = new UserProfile($this);
        $this->roles = [self::ROLE_CUSTOMER];
    }

    public function getId()
    {
        return $this->id;
    }

    public function getEmail()
    {
        return $this->email;
    }

    public function setEmail($email)
    {
        $this->email = null === $email ? null : mb_strtolower(trim($email));

        return $this;
    }

    public function getPassword()
    {
        return $this->password;
    }

    public function setPassword($password)
    {
        $this->password = $password;

        return $this;
    }

    public function getPlainPassword()
    {
        return $this->plainPassword;
    }

    public function setPlainPassword($plainPassword)
    {
        $this->plainPassword = $plainPassword;

        return $this;
    }

    public function getRoles()
    {
        $roles = (array) $this->roles;
        $roles[] = self::ROLE_CUSTOMER;

        return array_values(array_unique($roles));
    }

    public function setRoles(array $roles)
    {
        $this->roles = $roles;

        return $this;
    }

    public function isAdmin()
    {
        return in_array(self::ROLE_ADMIN, (array) $this->roles, true);
    }

    public function isActive()
    {
        return $this->isActive;
    }

    public function setIsActive($isActive)
    {
        $this->isActive = (bool) $isActive;

        return $this;
    }

    public function getProfile()
    {
        return $this->profile;
    }

    public function setProfile(UserProfile $profile)
    {
        $this->profile = $profile;

        return $this;
    }

    // UserInterface

    public function getUsername()
    {
        return $this->email;
    }

    public function getSalt()
    {
        // bcrypt generates and embeds its own salt.
        return null;
    }

    public function eraseCredentials()
    {
        $this->plainPassword = null;
    }

    // AdvancedUserInterface

    public function isAccountNonExpired()
    {
        return true;
    }

    public function isAccountNonLocked()
    {
        return true;
    }

    public function isCredentialsNonExpired()
    {
        return true;
    }

    public function isEnabled()
    {
        return $this->isActive;
    }

    // Serializable (what is stored in the session)

    public function serialize()
    {
        return serialize([$this->id, $this->email, $this->password, $this->isActive]);
    }

    public function unserialize($serialized)
    {
        list($this->id, $this->email, $this->password, $this->isActive) =
            unserialize($serialized, ['allowed_classes' => false]);
    }
}