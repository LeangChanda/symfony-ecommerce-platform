<?php

namespace AppBundle\Controller\Admin;

use AppBundle\Entity\Brand;
use AppBundle\Form\BrandType;
use AppBundle\Entity\Product;
use AppBundle\Service\CatalogManager;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Route;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/admin/brands")
 */
class BrandController extends AbstractCatalogController
{
    /**
     * @Route("", name="admin_brand_index")
     */
    public function indexAction(Request $request)
    {
        return $this->doIndex($request);
    }

    /**
     * @Route("/new", name="admin_brand_new")
     */
    public function newAction(Request $request, CatalogManager $manager)
    {
        return $this->doNew($request, $manager);
    }

    /**
     * @Route("/{id}/edit", name="admin_brand_edit", requirements={"id": "\d+"})
     */
    public function editAction($id, Request $request, CatalogManager $manager)
    {
        return $this->doEdit($id, $request, $manager);
    }

    /**
     * @Route("/{id}/delete", name="admin_brand_delete", requirements={"id": "\d+"}, methods={"POST"})
     */
    public function deleteAction($id, Request $request, CatalogManager $manager)
    {
        return $this->doDelete($id, $request, $manager);
    }

    /**
     * @Route("/{id}/restore", name="admin_brand_restore", requirements={"id": "\d+"}, methods={"POST"})
     */
    public function restoreAction($id, Request $request, CatalogManager $manager)
    {
        return $this->doRestore($id, $request, $manager);
    }

    protected function getEntityClass()
    {
        return Brand::class;
    }

    protected function getFormClass()
    {
        return BrandType::class;
    }

    protected function getRoutePrefix()
    {
        return 'admin_brand';
    }

    protected function getLabel()
    {
        return 'Brand';
    }

    protected function getPluralLabel()
    {
        return 'Brands';
    }

    protected function countDependents($entity)
    {
        return $this->getDoctrine()->getRepository(Product::class)->countByBrand($entity);
    }
}