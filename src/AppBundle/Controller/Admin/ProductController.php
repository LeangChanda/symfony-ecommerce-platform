<?php

namespace AppBundle\Controller\Admin;

use AppBundle\Entity\Brand;
use AppBundle\Entity\Category;
use AppBundle\Entity\Product;
use AppBundle\Entity\StockMovement;
use AppBundle\Form\ProductType;
use AppBundle\Service\ProductManager;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Route;
use Symfony\Bundle\FrameworkBundle\Controller\Controller;
use Symfony\Component\Form\FormError;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/admin/products")
 */
class ProductController extends Controller
{
    const PER_PAGE = 10;

    /**
     * @Route("", name="admin_product_index")
     */
    public function indexAction(Request $request)
    {
        $criteria = [
            'q' => trim((string) $request->query->get('q', '')),
            'category' => (int) $request->query->get('category', 0),
            'brand' => (int) $request->query->get('brand', 0),
            'status' => (string) $request->query->get('status', ''),
            'stock' => (string) $request->query->get('stock', ''),
        ];

        if (!in_array($criteria['status'], ['draft', 'active', 'archived', 'deleted'], true)) {
            $criteria['status'] = '';
        }

        if (!in_array($criteria['stock'], ['low', 'out'], true)) {
            $criteria['stock'] = '';
        }

        $page = max(1, (int) $request->query->get('page', 1));
        $result = $this->getDoctrine()->getRepository(Product::class)->search($criteria, $page, self::PER_PAGE);
        $pages = max(1, (int) ceil($result['total'] / self::PER_PAGE));

        if ($page > $pages) {
            return $this->redirectToRoute('admin_product_index', array_merge($request->query->all(), ['page' => $pages]));
        }

        $doctrine = $this->getDoctrine();

        return $this->render('admin/product/index.html.twig', [
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => $pages,
            'criteria' => $criteria,
            'categories' => $doctrine->getRepository(Category::class)->findBy([], ['name' => 'ASC']),
            'brands' => $doctrine->getRepository(Brand::class)->findBy([], ['name' => 'ASC']),
        ]);
    }

    /**
     * @Route("/new", name="admin_product_new")
     */
    public function newAction(Request $request, ProductManager $manager)
    {
        return $this->handleForm($request, $manager, new Product(), 'New product');
    }

    /**
     * @Route("/{id}/edit", name="admin_product_edit", requirements={"id": "\d+"})
     */
    public function editAction($id, Request $request, ProductManager $manager)
    {
        $product = $this->findProductOr404($id);

        return $this->handleForm($request, $manager, $product, 'Edit product');
    }

    /**
     * @Route("/{id}/delete", name="admin_product_delete", requirements={"id": "\d+"}, methods={"POST"})
     */
    public function deleteAction($id, Request $request, ProductManager $manager)
    {
        $product = $this->findProductOr404($id);

        if (!$this->isCsrfTokenValid('delete_product_' . $product->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Invalid security token. Please try again.');
        } else {
            $manager->softDelete($product);
            $this->addFlash('success', sprintf('Product "%s" was moved to the trash.', $product->getName()));
        }

        return $this->redirectToRoute('admin_product_index');
    }

    /**
     * @Route("/{id}/restore", name="admin_product_restore", requirements={"id": "\d+"}, methods={"POST"})
     */
    public function restoreAction($id, Request $request, ProductManager $manager)
    {
        $found = $this->getDoctrine()->getRepository(Product::class)->findByIncludingDeleted(['id' => (int) $id]);
        $product = $found ? $found[0] : null;

        if (null === $product || !$product->isDeleted()) {
            throw $this->createNotFoundException();
        }

        if (!$this->isCsrfTokenValid('restore_product_' . $product->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Invalid security token. Please try again.');
        } else {
            $manager->restore($product);
            $this->addFlash('success', sprintf('Product "%s" has been restored.', $product->getName()));
        }

        return $this->redirectToRoute('admin_product_index', ['status' => 'deleted']);
    }

    /**
     * @Route("/{id}/images/{imageId}/delete", name="admin_product_image_delete",
     *     requirements={"id": "\d+", "imageId": "\d+"}, methods={"POST"})
     */
    public function imageDeleteAction($id, $imageId, Request $request, ProductManager $manager)
    {
        $product = $this->findProductOr404($id);
        $image = $this->findImageOr404($product, $imageId);

        if (!$this->isCsrfTokenValid('delete_image_' . $image->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Invalid security token. Please try again.');
        } else {
            $manager->deleteImage($product, $image);
            $this->addFlash('success', 'The image was deleted.');
        }

        return $this->redirectToRoute('admin_product_edit', ['id' => $product->getId()]);
    }

    /**
     * @Route("/{id}/images/{imageId}/primary", name="admin_product_image_primary",
     *     requirements={"id": "\d+", "imageId": "\d+"}, methods={"POST"})
     */
    public function imagePrimaryAction($id, $imageId, Request $request, ProductManager $manager)
    {
        $product = $this->findProductOr404($id);
        $image = $this->findImageOr404($product, $imageId);

        if (!$this->isCsrfTokenValid('primary_image_' . $image->getId(), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Invalid security token. Please try again.');
        } else {
            $manager->setPrimaryImage($product, $image);
            $this->addFlash('success', 'The main image was changed.');
        }

        return $this->redirectToRoute('admin_product_edit', ['id' => $product->getId()]);
    }

    private function handleForm(Request $request, ProductManager $manager, Product $product, $title)
    {
        // Must be read before the form changes the inventory object.
        $previousQuantity = (int) $product->getInventory()->getQuantity();

        $form = $this->createForm(ProductType::class, $product);
        $form->handleRequest($request);

        if ($form->isSubmitted()) {
            $uploads = $form->get('newImages')->getData() ?: [];

            if (count($product->getImages()) + count($uploads) > Product::MAX_IMAGES) {
                $form->get('newImages')->addError(new FormError(
                    sprintf('A product can have at most %d images.', Product::MAX_IMAGES)
                ));
            }

            if ($form->isValid()) {
                $manager->save($product, $previousQuantity, $this->getUser()->getEmail(), $uploads);

                $this->addFlash('success', sprintf('Product "%s" has been saved.', $product->getName()));

                if ('continue' === $request->request->get('save_action')) {
                    return $this->redirectToRoute('admin_product_edit', ['id' => $product->getId()]);
                }

                return $this->redirectToRoute('admin_product_index');
            }
        }

        $movements = [];

        if (null !== $product->getId()) {
            $movements = $this->getDoctrine()->getRepository(StockMovement::class)
                ->findBy(['product' => $product], ['id' => 'DESC'], 10);
        }

        return $this->render('admin/product/form.html.twig', [
            'form' => $form->createView(),
            'title' => $title,
            'product' => $product,
            'movements' => $movements,
        ]);
    }

    private function findProductOr404($id)
    {
        $product = $this->getDoctrine()->getRepository(Product::class)->find((int) $id);

        if (null === $product) {
            throw $this->createNotFoundException();
        }

        return $product;
    }

    private function findImageOr404(Product $product, $imageId)
    {
        foreach ($product->getImages() as $image) {
            if ($image->getId() === (int) $imageId) {
                return $image;
            }
        }

        throw $this->createNotFoundException();
    }
}