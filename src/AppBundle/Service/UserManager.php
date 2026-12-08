<?php

namespace AppBundle\Service;

use AppBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;

class UserManager
{
    private $em;
    private $encoder;

    public function __construct(EntityManagerInterface $em, UserPasswordEncoderInterface $encoder)
    {
        $this->em = $em;
        $this->encoder = $encoder;
    }

    public function register(User $user, array $roles = [User::ROLE_CUSTOMER])
    {
        $user->setRoles($roles);
        $this->hashPassword($user, (string) $user->getPlainPassword());
        $user->eraseCredentials();

        $this->em->persist($user);
        $this->em->flush();
    }

    public function changePassword(User $user, $plainPassword)
    {
        $this->hashPassword($user, (string) $plainPassword);
        $this->em->flush();
    }

    public function update(User $user)
    {
        $this->em->flush();
    }

    /**
     * Discards unsaved changes. Used when a profile form was rejected, so the
     * logged-in user object does not keep an invalid email in the session.
     */
    public function refresh(User $user)
    {
        $this->em->refresh($user);
    }

    /**
     * Hides the account. The user can no longer log in and is logged out on
     * their next request. The email address stays reserved.
     */
    public function softDelete(User $user)
    {
        $user->softDelete();
        $user->getProfile()->softDelete();
        $this->em->flush();
    }

    public function restore(User $user)
    {
        $user->restore();
        $user->getProfile()->restore();
        $this->em->flush();
    }

    private function hashPassword(User $user, $plainPassword)
    {
        $user->setPassword($this->encoder->encodePassword($user, $plainPassword));
    }
}