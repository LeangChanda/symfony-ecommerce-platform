<?php

namespace AppBundle\Controller\Frontend;

use AppBundle\Entity\Product;
use AppBundle\Service\FavoriteManager;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Route;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/favorites")
 */
class FavoriteController extends AbstractShopController
{
    const PER_PAGE = 12;

    /**
     * @Route("", name="favorite_index")
     */
    public function indexAction(Request $request)
    {
        $page = max(1, (int) $request->query->get('page', 1));
        $result = $this->getDoctrine()->getRepository(Product::class)
            ->findFavoritesOf($this->getUser(), $page, self::PER_PAGE);
        $pages = max(1, (int) ceil($result['total'] / self::PER_PAGE));

        if ($page > $pages) {
            return $this->redirectToRoute('favorite_index', ['page' => $pages]);
        }

        return $this->render('frontend/favorite/index.html.twig', [
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => $pages,
        ]);
    }

    /**
     * @Route("/{id}/toggle", name="favorite_toggle", requirements={"id": "\d+"}, methods={"POST"})
     */
    public function toggleAction($id, Request $request, FavoriteManager $favorites)
    {
        $product = $this->getDoctrine()->getRepository(Product::class)->findActiveById($id);

        if (null === $product) {
            throw $this->createNotFoundException();
        }

        if (!$this->isCsrfTokenValid('favorite_' . $product->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Invalid security token. Please try again.');
        } elseif ($favorites->toggle($this->getUser(), $product)) {
            $this->addFlash('success', sprintf('"%s" was added to your favorites.', $product->getName()));
        } else {
            $this->addFlash('success', sprintf('"%s" was removed from your favorites.', $product->getName()));
        }

        return $this->redirectBack($request, 'product_show', ['slug' => $product->getSlug()]);
    }
}