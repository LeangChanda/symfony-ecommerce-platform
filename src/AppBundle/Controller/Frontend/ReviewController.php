<?php

namespace AppBundle\Controller\Frontend;

use AppBundle\Entity\Product;
use AppBundle\Service\ReviewManager;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Route;
use Symfony\Bundle\FrameworkBundle\Controller\Controller;
use Symfony\Component\HttpFoundation\Request;

class ReviewController extends Controller
{
    /**
     * Deletes the logged-in customer's own review of the product.
     * There is no review id in the URL: a customer has at most one review per
     * product, so nobody can reach someone else's review.
     *
     * @Route("/product/{slug}/review/delete", name="review_delete",
     *     requirements={"slug": "[a-z0-9-]+"}, methods={"POST"})
     */
    public function deleteAction($slug, Request $request, ReviewManager $reviews)
    {
        $this->denyAccessUnlessGranted('ROLE_CUSTOMER');

        $product = $this->getDoctrine()->getRepository(Product::class)->findActiveBySlug($slug);

        if (null === $product) {
            throw $this->createNotFoundException();
        }

        if (!$this->isCsrfTokenValid('review_delete_' . $product->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Invalid security token. Please try again.');
        } else {
            $review = $reviews->findForUser($this->getUser(), $product);

            if (null !== $review) {
                $reviews->delete($review);
                $this->addFlash('success', 'Your review was deleted.');
            }
        }

        return $this->redirect($this->generateUrl('product_show', ['slug' => $product->getSlug()]) . '#reviews');
    }
}