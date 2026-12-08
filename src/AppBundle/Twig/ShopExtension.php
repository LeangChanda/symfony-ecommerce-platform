<?php

namespace AppBundle\Twig;

use AppBundle\Entity\Product;
use AppBundle\Entity\User;
use AppBundle\Service\CartManager;
use AppBundle\Service\FavoriteManager;
use Symfony\Component\Security\Core\Authentication\Token\Storage\TokenStorageInterface;

class ShopExtension extends \Twig_Extension
{
    private $tokenStorage;
    private $favorites;
    private $cart;

    public function __construct(TokenStorageInterface $tokenStorage, FavoriteManager $favorites, CartManager $cart)
    {
        $this->tokenStorage = $tokenStorage;
        $this->favorites = $favorites;
        $this->cart = $cart;
    }

    public function getFunctions()
    {
        return [
            new \Twig_SimpleFunction('is_favorite', [$this, 'isFavorite']),
            new \Twig_SimpleFunction('cart_count', [$this, 'cartCount']),
        ];
    }

    public function isFavorite(Product $product)
    {
        $user = $this->currentUser();

        return null !== $user && $this->favorites->isFavorite($user, $product);
    }

    /**
     * Units in the logged-in customer's cart, 0 for visitors.
     */
    public function cartCount()
    {
        $user = $this->currentUser();

        return null === $user ? 0 : $this->cart->count($user);
    }

    private function currentUser()
    {
        $token = $this->tokenStorage->getToken();

        if (null === $token) {
            return null;
        }

        $user = $token->getUser();

        return $user instanceof User ? $user : null;
    }
}