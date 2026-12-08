<?php

namespace AppBundle\Controller\Admin;

use AppBundle\Entity\Category;
use AppBundle\Entity\Product;
use AppBundle\Form\CategoryType;
use AppBundle\Service\CatalogManager;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Route;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/admin/categories")
 */
class CategoryController extends AbstractCatalogController
{
    /**
     * @Route("", name="admin_category_index")
     */
    public function indexAction(Request $request)
    {
        return $this->doIndex($request);
    }

    /**
     * @Route("/new", name="admin_category_new")
     */
    public function newAction(Request $request, CatalogManager $manager)
    {
        return $this->doNew($request, $manager);
    }

    /**
     * @Route("/{id}/edit", name="admin_category_edit", requirements={"id": "\d+"})
     */
    public function editAction($id, Request $request, CatalogManager $manager)
    {
        return $this->doEdit($id, $request, $manager);
    }

    /**
     * @Route("/{id}/delete", name="admin_category_delete", requirements={"id": "\d+"}, methods={"POST"})
     */
    public function deleteAction($id, Request $request, CatalogManager $manager)
    {
        return $this->doDelete($id, $request, $manager);
    }

    /**
     * @Route("/{id}/restore", name="admin_category_restore", requirements={"id": "\d+"}, methods={"POST"})
     */
    public function restoreAction($id, Request $request, CatalogManager $manager)
    {
        return $this->doRestore($id, $request, $manager);
    }

    protected function getEntityClass()
    {
        return Category::class;
    }

    protected function getFormClass()
    {
        return CategoryType::class;
    }

    protected function getRoutePrefix()
    {
        return 'admin_category';
    }

    protected function getLabel()
    {
        return 'Category';
    }

    protected function getPluralLabel()
    {
        return 'Categories';
    }

    protected function countDependents($entity)
    {
        return $this->getDoctrine()->getRepository(Product::class)->countByCategory($entity);
    }
}