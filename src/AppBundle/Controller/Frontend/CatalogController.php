<?php

namespace AppBundle\Controller\Frontend;

use AppBundle\Entity\Brand;
use AppBundle\Entity\Category;
use AppBundle\Entity\Product;
use AppBundle\Entity\Review;
use AppBundle\Form\ReviewType;
use AppBundle\Service\ReviewManager;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Route;
use Symfony\Bundle\FrameworkBundle\Controller\Controller;
use Symfony\Component\HttpFoundation\Request;

class CatalogController extends Controller
{
    const PER_PAGE = 12;
    const REVIEWS_PER_PAGE = 10;

    /**
     * @Route("/products", name="product_list")
     */
    public function listAction(Request $request)
    {
        return $this->renderListing($request, 'All products', null, null);
    }

    /**
     * @Route("/category/{slug}", name="category_show", requirements={"slug": "[a-z0-9-]+"})
     */
    public function categoryShowAction($slug, Request $request)
    {
        $category = $this->getDoctrine()->getRepository(Category::class)
            ->findOneBy(['slug' => $slug, 'isActive' => true]);

        if (null === $category) {
            throw $this->createNotFoundException();
        }

        return $this->renderListing($request, $category->getName(), $category, null);
    }

    /**
     * @Route("/brand/{slug}", name="brand_show", requirements={"slug": "[a-z0-9-]+"})
     */
    public function brandShowAction($slug, Request $request)
    {
        $brand = $this->getDoctrine()->getRepository(Brand::class)
            ->findOneBy(['slug' => $slug, 'isActive' => true]);

        if (null === $brand) {
            throw $this->createNotFoundException();
        }

        return $this->renderListing($request, $brand->getName(), null, $brand);
    }

    /**
     * @Route("/categories", name="category_index")
     */
    public function categoryIndexAction()
    {
        return $this->render('frontend/catalog/category_index.html.twig', [
            'categories' => $this->getDoctrine()->getRepository(Category::class)
                ->findBy(['isActive' => true], ['name' => 'ASC']),
        ]);
    }

    /**
     * @Route("/brands", name="brand_index")
     */
    public function brandIndexAction()
    {
        return $this->render('frontend/catalog/brand_index.html.twig', [
            'brands' => $this->getDoctrine()->getRepository(Brand::class)
                ->findBy(['isActive' => true], ['name' => 'ASC']),
        ]);
    }

    /**
     * @Route("/product/{slug}", name="product_show", requirements={"slug": "[a-z0-9-]+"}, methods={"GET", "POST"})
     */
    public function productShowAction($slug, Request $request, ReviewManager $reviews)
    {
        $repository = $this->getDoctrine()->getRepository(Product::class);
        $product = $repository->findActiveBySlug($slug);

        if (null === $product) {
            throw $this->createNotFoundException();
        }

        // The review form is on this page, so it is handled here (POST).
        $form = null;
        $myReview = null;

        if ($this->isGranted('ROLE_CUSTOMER')) {
            $user = $this->getUser();
            $myReview = $reviews->findForUser($user, $product);
            $review = $myReview ?: new Review($product, $user);

            $form = $this->createForm(ReviewType::class, $review);
            $form->handleRequest($request);

            if ($form->isSubmitted() && $form->isValid()) {
                $reviews->save($review);

                $this->addFlash('success', null === $myReview
                    ? 'Thank you! Your review was published.'
                    : 'Your review was updated.');

                return $this->redirect($this->generateUrl('product_show', ['slug' => $product->getSlug()]) . '#reviews');
            }
        }

        $pages = max(1, (int) ceil($product->getReviewCount() / self::REVIEWS_PER_PAGE));
        $page = min($pages, max(1, (int) $request->query->get('page', 1)));

        return $this->render('frontend/catalog/show.html.twig', [
            'product' => $product,
            'related' => $repository->findRelated($product, 4),
            'reviews' => $reviews->findPublished($product, $page, self::REVIEWS_PER_PAGE),
            'distribution' => $reviews->getDistribution($product),
            'review_form' => null === $form ? null : $form->createView(),
            'my_review' => $myReview,
            'review_page' => $page,
            'review_pages' => $pages,
        ]);
    }

    private function renderListing(Request $request, $heading, Category $category = null, Brand $brand = null)
    {
        $criteria = $this->readCriteria($request);

        // On a category or brand page that filter is fixed by the URL.
        if (null !== $category) {
            $criteria['category'] = $category->getSlug();
        }

        if (null !== $brand) {
            $criteria['brand'] = $brand->getSlug();
        }

        $page = max(1, (int) $request->query->get('page', 1));
        $result = $this->getDoctrine()->getRepository(Product::class)
            ->searchStorefront($criteria, $page, self::PER_PAGE);
        $pages = max(1, (int) ceil($result['total'] / self::PER_PAGE));

        if ($page > $pages) {
            return $this->redirectToRoute(
                $request->attributes->get('_route'),
                array_merge(
                    $request->attributes->get('_route_params', []),
                    $request->query->all(),
                    ['page' => $pages]
                )
            );
        }

        $doctrine = $this->getDoctrine();

        return $this->render('frontend/catalog/list.html.twig', [
            'heading' => $heading,
            'category' => $category,
            'brand' => $brand,
            'criteria' => $criteria,
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => $pages,
            'categories' => $doctrine->getRepository(Category::class)->findBy(['isActive' => true], ['name' => 'ASC']),
            'brands' => $doctrine->getRepository(Brand::class)->findBy(['isActive' => true], ['name' => 'ASC']),
        ]);
    }

    /**
     * Turns the query string into safe, typed search criteria.
     * Anything unexpected (arrays, letters in prices, unknown sort...) is ignored.
     */
    private function readCriteria(Request $request)
    {
        $sort = $this->scalarParam($request, 'sort');

        return [
            'q' => mb_substr(trim($this->scalarParam($request, 'q')), 0, 100),
            'category' => $this->slugParam($request, 'category'),
            'brand' => $this->slugParam($request, 'brand'),
            'min' => $this->priceParam($request, 'min'),
            'max' => $this->priceParam($request, 'max'),
            'sort' => in_array($sort, ['newest', 'price_asc', 'price_desc', 'name_asc', 'rating'], true) ? $sort : 'newest',
            'in_stock' => '1' === $this->scalarParam($request, 'in_stock'),
            'on_sale' => '1' === $this->scalarParam($request, 'on_sale'),
        ];
    }

    private function scalarParam(Request $request, $name)
    {
        $value = $request->query->get($name, '');

        return is_scalar($value) ? (string) $value : '';
    }

    private function slugParam(Request $request, $name)
    {
        $value = $this->scalarParam($request, $name);

        return preg_match('/^[a-z0-9-]{1,140}$/', $value) ? $value : '';
    }

    private function priceParam(Request $request, $name)
    {
        $value = str_replace(',', '.', trim($this->scalarParam($request, $name)));

        if ('' === $value || !is_numeric($value) || (float) $value < 0) {
            return null;
        }

        return number_format(min((float) $value, 99999999.99), 2, '.', '');
    }
}