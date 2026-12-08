<?php

namespace AppBundle\Service;

use AppBundle\Entity\PasswordResetToken;
use AppBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;
use Psr\Log\LoggerInterface;
use Symfony\Component\Routing\Generator\UrlGeneratorInterface;
use Symfony\Component\Security\Core\Encoder\UserPasswordEncoderInterface;

class PasswordResetService
{
    const TTL_SECONDS = 3600;

    private $em;
    private $encoder;
    private $mailer;
    private $twig;
    private $router;
    private $logger;
    private $fromEmail;

    public function __construct(
        EntityManagerInterface $em,
        UserPasswordEncoderInterface $encoder,
        \Swift_Mailer $mailer,
        \Twig_Environment $twig,
        UrlGeneratorInterface $router,
        LoggerInterface $logger,
        $fromEmail
    ) {
        $this->em = $em;
        $this->encoder = $encoder;
        $this->mailer = $mailer;
        $this->twig = $twig;
        $this->router = $router;
        $this->logger = $logger;
        $this->fromEmail = $fromEmail;
    }

    /**
     * Creates a reset token and emails the link. Does nothing (silently) when
     * the email is unknown, so callers cannot tell whether an account exists.
     */
    public function requestReset($email)
    {
        $user = $this->em->getRepository(User::class)->findOneBy([
            'email' => mb_strtolower(trim($email)),
            'isActive' => true,
        ]);

        if (null === $user) {
            return;
        }

        // Only one valid token per user.
        $this->em->createQuery('DELETE FROM AppBundle\Entity\PasswordResetToken t WHERE t.user = :user')
            ->setParameter('user', $user)
            ->execute();

        $plainToken = bin2hex(random_bytes(32));
        $expiresAt = new \DateTime('+' . self::TTL_SECONDS . ' seconds');

        $this->em->persist(new PasswordResetToken($user, hash('sha256', $plainToken), $expiresAt));
        $this->em->flush();

        $this->sendEmail($user, $plainToken);
    }

    /**
     * @return PasswordResetToken|null
     */
    public function findValidToken($plainToken)
    {
        $token = $this->em->getRepository(PasswordResetToken::class)
            ->findOneBy(['tokenHash' => hash('sha256', (string) $plainToken)]);

        if (null === $token) {
            return null;
        }

        if ($token->isExpired()) {
            $this->em->remove($token);
            $this->em->flush();

            return null;
        }

        return $token;
    }

    public function resetPassword(PasswordResetToken $token, $plainPassword)
    {
        $user = $token->getUser();
        $user->setPassword($this->encoder->encodePassword($user, (string) $plainPassword));

        $this->em->remove($token);
        $this->em->flush();
    }

    private function sendEmail(User $user, $plainToken)
    {
        $url = $this->router->generate(
            'reset_password',
            ['token' => $plainToken],
            UrlGeneratorInterface::ABSOLUTE_URL
        );

        $body = $this->twig->render('emails/reset_password.html.twig', [
            'user' => $user,
            'url' => $url,
            'minutes' => (int) (self::TTL_SECONDS / 60),
        ]);

        $message = (new \Swift_Message('Reset your MyShop password'))
            ->setFrom($this->fromEmail)
            ->setTo($user->getEmail())
            ->setBody($body, 'text/html');

        try {
            $this->mailer->send($message);
        } catch (\Swift_TransportException $e) {
            // Do not reveal mail problems to the visitor; log them instead.
            $this->logger->error('Could not send password reset email: ' . $e->getMessage());
        }
    }
}