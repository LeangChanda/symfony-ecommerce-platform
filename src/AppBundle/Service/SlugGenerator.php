<?php

namespace AppBundle\Service;

use AppBundle\Util\Slugger;
use Doctrine\ORM\EntityManagerInterface;

class SlugGenerator
{
    private $em;
    private $slugger;

    public function __construct(EntityManagerInterface $em, Slugger $slugger)
    {
        $this->em = $em;
        $this->slugger = $slugger;
    }

    /**
     * Returns a slug that no row of the given entity class uses yet,
     * trashed rows included (the database column is unique).
     */
    public function generate($entityClass, $text, $maxLength = 130)
    {
        $repository = $this->em->getRepository($entityClass);
        $base = $this->slugger->slugify($text, $maxLength);
        $slug = $base;
        $suffix = 2;

        while (count($repository->findByIncludingDeleted(['slug' => $slug])) > 0) {
            $slug = $base . '-' . $suffix++;
        }

        return $slug;
    }
}