<?php

namespace AppBundle\Controller\Frontend;

use AppBundle\Entity\Product;
use AppBundle\Service\CartManager;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Route;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/cart")
 */
class CartController extends AbstractShopController
{
    /**
     * @Route("", name="cart_index")
     */
    public function indexAction(CartManager $cart)
    {
        $summary = $cart->summary($this->getUser());

        return $this->render('frontend/cart/index.html.twig', [
            'items' => $summary['items'],
            'totals' => $summary['totals'],
            'notices' => $summary['notices'],
        ]);
    }

    /**
     * @Route("/add/{id}", name="cart_add", requirements={"id": "\d+"}, methods={"POST"})
     */
    public function addAction($id, Request $request, CartManager $cart)
    {
        $product = $this->getDoctrine()->getRepository(Product::class)->findActiveById($id);

        if (null === $product) {
            throw $this->createNotFoundException();
        }

        if (!$this->isCsrfTokenValid('cart_add_' . $product->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Invalid security token. Please try again.');
        } else {
            list($type, $message) = $cart->add($this->getUser(), $product, $this->quantityParam($request));
            $this->addFlash($type, $message);
        }

        return $this->redirectBack($request, 'product_show', ['slug' => $product->getSlug()]);
    }

    /**
     * @Route("/items/{id}/update", name="cart_update", requirements={"id": "\d+"}, methods={"POST"})
     */
    public function updateAction($id, Request $request, CartManager $cart)
    {
        if (!$this->isCsrfTokenValid('cart_update_' . (int) $id, $request->request->get('_token'))) {
            $this->addFlash('danger', 'Invalid security token. Please try again.');

            return $this->redirectToRoute('cart_index');
        }

        $item = $cart->findItem($this->getUser(), $id, true);

        if (null === $item) {
            // Either not the customer's item, or its product is no longer sold.
            if (null === $cart->findItem($this->getUser(), $id, false)) {
                throw $this->createNotFoundException();
            }

            $this->addFlash('warning', 'That product is no longer available.');

            return $this->redirectToRoute('cart_index');
        }

        list($type, $message) = $cart->updateQuantity($item, $this->quantityParam($request));
        $this->addFlash($type, $message);

        return $this->redirectToRoute('cart_index');
    }

    /**
     * @Route("/items/{id}/remove", name="cart_remove", requirements={"id": "\d+"}, methods={"POST"})
     */
    public function removeAction($id, Request $request, CartManager $cart)
    {
        $item = $cart->findItem($this->getUser(), $id, false);

        if (null === $item) {
            throw $this->createNotFoundException();
        }

        if (!$this->isCsrfTokenValid('cart_remove_' . $item->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Invalid security token. Please try again.');
        } else {
            $cart->remove($item);
            $this->addFlash('success', 'The item was removed from your cart.');
        }

        return $this->redirectToRoute('cart_index');
    }

    /**
     * @Route("/clear", name="cart_clear", methods={"POST"})
     */
    public function clearAction(Request $request, CartManager $cart)
    {
        if (!$this->isCsrfTokenValid('cart_clear', $request->request->get('_token'))) {
            $this->addFlash('danger', 'Invalid security token. Please try again.');
        } else {
            $cart->clear($this->getUser());
            $this->addFlash('success', 'Your cart is now empty.');
        }

        return $this->redirectToRoute('cart_index');
    }

    /**
     * The submitted quantity as an integer, or -1 when it is not a number
     * (so "abc" is never mistaken for 0, which would remove the item).
     */
    private function quantityParam(Request $request)
    {
        $value = $request->request->get('quantity', 1);

        return is_scalar($value) && is_numeric($value) ? (int) $value : -1;
    }
}