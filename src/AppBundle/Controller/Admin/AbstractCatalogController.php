<?php

namespace AppBundle\Controller\Admin;

use AppBundle\Service\CatalogManager;
use Symfony\Bundle\FrameworkBundle\Controller\Controller;
use Symfony\Component\Form\FormInterface;
use Symfony\Component\HttpFoundation\Request;

abstract class AbstractCatalogController extends Controller
{
    const PER_PAGE = 10;

    /** @return string e.g. AppBundle\Entity\Category */
    abstract protected function getEntityClass();

    /** @return string e.g. AppBundle\Form\CategoryType */
    abstract protected function getFormClass();

    /** @return string route name prefix, e.g. admin_category */
    abstract protected function getRoutePrefix();

    /** @return string e.g. Category */
    abstract protected function getLabel();

    /** @return string e.g. Categories */
    abstract protected function getPluralLabel();

    /**
     * Number of active products that still use this entity.
     * Deletion is refused while this is above zero.
     */
    abstract protected function countDependents($entity);

    protected function doIndex(Request $request)
    {
        $term = trim((string) $request->query->get('q', ''));
        $status = (string) $request->query->get('status', '');
        if (!in_array($status, ['active', 'inactive', 'deleted'], true)) {
            $status = '';
        }
        $page = max(1, (int) $request->query->get('page', 1));

        $result = $this->getRepository()->search($term, $status, $page, self::PER_PAGE);
        $pages = max(1, (int) ceil($result['total'] / self::PER_PAGE));

        if ($page > $pages) {
            return $this->redirectToRoute(
                $this->getRoutePrefix() . '_index',
                array_merge($request->query->all(), ['page' => $pages])
            );
        }

        return $this->render('admin/catalog/index.html.twig', [
            'label' => $this->getLabel(),
            'plural_label' => $this->getPluralLabel(),
            'route_prefix' => $this->getRoutePrefix(),
            'items' => $result['items'],
            'total' => $result['total'],
            'page' => $page,
            'pages' => $pages,
            'q' => $term,
            'status' => $status,
        ]);
    }

    protected function doNew(Request $request, CatalogManager $manager)
    {
        $class = $this->getEntityClass();
        $entity = new $class();
        $form = $this->createForm($this->getFormClass(), $entity);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $manager->save($entity);
            $this->addFlash('success', sprintf('%s "%s" has been created.', $this->getLabel(), $entity->getName()));

            return $this->redirectToRoute($this->getRoutePrefix() . '_index');
        }

        return $this->renderForm($form, 'New ' . strtolower($this->getLabel()));
    }

    protected function doEdit($id, Request $request, CatalogManager $manager)
    {
        $entity = $this->findActiveOr404($id);
        $form = $this->createForm($this->getFormClass(), $entity);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $manager->save($entity);
            $this->addFlash('success', sprintf('%s "%s" has been updated.', $this->getLabel(), $entity->getName()));

            return $this->redirectToRoute($this->getRoutePrefix() . '_index');
        }

        return $this->renderForm($form, 'Edit ' . strtolower($this->getLabel()));
    }

    protected function doDelete($id, Request $request, CatalogManager $manager)
    {
        $entity = $this->findActiveOr404($id);
        $redirect = $this->redirectToRoute($this->getRoutePrefix() . '_index');

        if (!$this->isCsrfTokenValid($this->tokenId('delete', $entity), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Invalid security token. Please try again.');

            return $redirect;
        }

        if ($this->countDependents($entity) > 0) {
            $this->addFlash('danger', sprintf(
                '%s "%s" still has products and cannot be deleted. Move or delete its products first.',
                $this->getLabel(),
                $entity->getName()
            ));

            return $redirect;
        }

        $manager->softDelete($entity);
        $this->addFlash('success', sprintf('%s "%s" was moved to the trash.', $this->getLabel(), $entity->getName()));

        return $redirect;
    }

    protected function doRestore($id, Request $request, CatalogManager $manager)
    {
        $found = $this->getRepository()->findByIncludingDeleted(['id' => (int) $id]);
        $entity = $found ? $found[0] : null;

        if (null === $entity || !$entity->isDeleted()) {
            throw $this->createNotFoundException();
        }

        $redirect = $this->redirectToRoute($this->getRoutePrefix() . '_index', ['status' => 'deleted']);

        if (!$this->isCsrfTokenValid($this->tokenId('restore', $entity), $request->request->get('_token'))) {
            $this->addFlash('danger', 'Invalid security token. Please try again.');

            return $redirect;
        }

        $manager->restore($entity);
        $this->addFlash('success', sprintf('%s "%s" has been restored.', $this->getLabel(), $entity->getName()));

        return $redirect;
    }

    private function getRepository()
    {
        return $this->getDoctrine()->getRepository($this->getEntityClass());
    }

    private function findActiveOr404($id)
    {
        $entity = $this->getRepository()->find((int) $id);

        if (null === $entity) {
            throw $this->createNotFoundException();
        }

        return $entity;
    }

    private function tokenId($action, $entity)
    {
        return $action . '_' . $this->getRoutePrefix() . '_' . $entity->getId();
    }

    private function renderForm(FormInterface $form, $title)
    {
        return $this->render('admin/catalog/form.html.twig', [
            'form' => $form->createView(),
            'title' => $title,
            'route_prefix' => $this->getRoutePrefix(),
        ]);
    }
}