<?php

namespace AppBundle\Service;

use Doctrine\ORM\EntityManagerInterface;

/**
 * Saving, deleting and restoring catalog entities (Category, Brand).
 */
class CatalogManager
{
    private $em;
    private $slugGenerator;

    public function __construct(EntityManagerInterface $em, SlugGenerator $slugGenerator)
    {
        $this->em = $em;
        $this->slugGenerator = $slugGenerator;
    }

    /**
     * @param \AppBundle\Entity\Category|\AppBundle\Entity\Brand $entity
     */
    public function save($entity)
    {
        if (!$entity->getSlug()) {
            $entity->setSlug($this->slugGenerator->generate(get_class($entity), $entity->getName()));
        }

        $this->em->persist($entity);
        $this->em->flush();
    }

    public function softDelete($entity)
    {
        $entity->softDelete();
        $this->em->flush();
    }

    public function restore($entity)
    {
        $entity->restore();
        $this->em->flush();
    }
}