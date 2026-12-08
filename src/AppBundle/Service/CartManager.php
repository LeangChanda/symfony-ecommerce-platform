<?php

namespace AppBundle\Service;

use AppBundle\Entity\Cart;
use AppBundle\Entity\CartItem;
use AppBundle\Entity\Product;
use AppBundle\Entity\User;
use Doctrine\ORM\EntityManagerInterface;

class CartManager
{
    private $em;
    private $pricing;
    private $maxQuantity;

    public function __construct(EntityManagerInterface $em, PricingCalculator $pricing, $maxQuantity)
    {
        $this->em = $em;
        $this->pricing = $pricing;
        $this->maxQuantity = (int) $maxQuantity;
    }

    /**
     * Adds units of a product. Asking for more than allowed is capped, not refused.
     *
     * @return array [flash type, message]
     */
    public function add(User $user, Product $product, $quantity)
    {
        $quantity = (int) $quantity;
        $name = $product->getName();

        if ($quantity < 1) {
            return ['danger', 'Please choose a quantity of at least 1.'];
        }

        $limit = $this->limitFor($product);

        if ($limit < 1) {
            return ['danger', sprintf('"%s" is out of stock.', $name)];
        }

        $cart = $this->getOrCreateCart($user);
        $item = null === $cart->getId()
            ? null
            : $this->em->getRepository(CartItem::class)->findOneBy(['cart' => $cart, 'product' => $product]);
        $current = null === $item ? 0 : $item->getQuantity();

        if ($current >= $limit) {
            return ['warning', sprintf(
                'You already have the maximum quantity (%d) of "%s" in your cart. %s',
                $current,
                $name,
                $this->limitReason($product)
            )];
        }

        $target = $current + $quantity;
        $capped = $target > $limit;

        if ($capped) {
            $target = $limit;
        }

        if (null === $item) {
            $item = new CartItem($cart, $product, $target);
            $cart->addItem($item);
            $this->em->persist($item);
        } else {
            $item->setQuantity($target);
        }

        $this->em->flush();

        if ($capped) {
            return ['warning', sprintf(
                '%s Your cart now has %d of "%s".',
                $this->limitReason($product),
                $target,
                $name
            )];
        }

        return ['success', sprintf('"%s" was added to your cart.', $name)];
    }

    /**
     * Sets the quantity of a cart line. 0 removes it.
     *
     * @return array [flash type, message]
     */
    public function updateQuantity(CartItem $item, $quantity)
    {
        $quantity = (int) $quantity;
        $product = $item->getProduct();
        $name = $product->getName();

        if ($quantity < 0) {
            return ['danger', 'Please enter a valid quantity.'];
        }

        if (0 === $quantity) {
            $this->remove($item);

            return ['success', sprintf('"%s" was removed from your cart.', $name)];
        }

        $limit = $this->limitFor($product);

        if ($limit < 1) {
            $this->remove($item);

            return ['warning', sprintf('"%s" is out of stock and was removed from your cart.', $name)];
        }

        if ($quantity > $limit) {
            $item->setQuantity($limit);
            $this->em->flush();

            return ['warning', sprintf('%s Your cart now has %d of "%s".', $this->limitReason($product), $limit, $name)];
        }

        $item->setQuantity($quantity);
        $this->em->flush();

        return ['success', 'Your cart was updated.'];
    }

    public function remove(CartItem $item)
    {
        $this->em->remove($item);
        $this->em->flush();
    }

    public function clear(User $user)
    {
        $cart = $this->findCart($user);

        if (null !== $cart) {
            $this->em->createQuery('DELETE FROM AppBundle\Entity\CartItem ci WHERE ci.cart = :cart')
                ->setParameter('cart', $cart)
                ->execute();
        }
    }

    /**
     * Number of units in the cart (navbar badge).
     */
    public function count(User $user)
    {
        return $this->em->getRepository(CartItem::class)->countQuantity($user);
    }

    /**
     * Finds one of the user's cart items. Items of other customers return null.
     *
     * @return CartItem|null
     */
    public function findItem(User $user, $id, $visibleOnly)
    {
        return $this->em->getRepository(CartItem::class)->findOwned($user, $id, $visibleOnly);
    }

    /**
     * Brings the cart in line with reality, then prices it:
     * items of products that are no longer sold are dropped, quantities above
     * the current stock are reduced.
     *
     * @return array ['items' => CartItem[], 'totals' => array, 'notices' => string[]]
     */
    public function summary(User $user, $shippingMethod = PricingCalculator::DEFAULT_METHOD)
    {
        $cart = $this->findCart($user);

        if (null === $cart) {
            return ['items' => [], 'totals' => $this->pricing->calculate([], $shippingMethod), 'notices' => []];
        }

        $notices = [];
        $visible = $this->em->getRepository(CartItem::class)->findVisibleByUser($user);

        $visibleIds = [];
        foreach ($visible as $item) {
            $visibleIds[$item->getId()] = true;
        }

        // Drop items whose product is hidden. Their product is never read here.
        $dropped = 0;
        foreach ($cart->getItems()->toArray() as $item) {
            if (!isset($visibleIds[$item->getId()])) {
                $this->em->remove($item);
                ++$dropped;
            }
        }

        if ($dropped > 0) {
            $notices[] = sprintf(
                '%d item%s in your cart %s no longer available and %s removed.',
                $dropped,
                1 === $dropped ? '' : 's',
                1 === $dropped ? 'is' : 'are',
                1 === $dropped ? 'was' : 'were'
            );
        }

        // Reduce quantities that exceed the stock, drop items that are sold out.
        $items = [];
        foreach ($visible as $item) {
            $product = $item->getProduct();
            $limit = $this->limitFor($product);

            if ($limit < 1) {
                $this->em->remove($item);
                $notices[] = sprintf('"%s" is out of stock and was removed from your cart.', $product->getName());

                continue;
            }

            if ($item->getQuantity() > $limit) {
                $item->setQuantity($limit);
                $notices[] = sprintf(
                    'The quantity of "%s" was reduced to %d. %s',
                    $product->getName(),
                    $limit,
                    $this->limitReason($product)
                );
            }

            $items[] = $item;
        }

        $this->em->flush();

        $lines = [];
        foreach ($items as $item) {
            $lines[] = [
                'quantity' => $item->getQuantity(),
                'regular_price' => $item->getProduct()->getPrice(),
                'unit_price' => $item->getProduct()->getEffectivePrice(),
            ];
        }

        return [
            'items' => $items,
            'totals' => $this->pricing->calculate($lines, $shippingMethod),
            'notices' => $notices,
        ];
    }

    private function findCart(User $user)
    {
        return $this->em->getRepository(Cart::class)->findOneBy(['user' => $user]);
    }

    private function getOrCreateCart(User $user)
    {
        $cart = $this->findCart($user);

        if (null === $cart) {
            $cart = new Cart($user);
            $this->em->persist($cart);
        }

        return $cart;
    }

    /**
     * The most units of this product one customer can hold in the cart.
     */
    private function limitFor(Product $product)
    {
        return min($this->maxQuantity, $product->getStockQuantity());
    }

    private function limitReason(Product $product)
    {
        $stock = $product->getStockQuantity();

        return $stock <= $this->maxQuantity
            ? sprintf('Only %d in stock.', $stock)
            : sprintf('The limit is %d per order.', $this->maxQuantity);
    }
}