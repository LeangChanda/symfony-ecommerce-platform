<?php

namespace AppBundle\Service;

use AppBundle\Entity\Product;
use AppBundle\Entity\ProductImage;
use AppBundle\Entity\StockMovement;
use Doctrine\ORM\EntityManagerInterface;

class ProductManager
{
    private $em;
    private $slugGenerator;
    private $uploader;

    public function __construct(
        EntityManagerInterface $em,
        SlugGenerator $slugGenerator,
        ProductImageUploader $uploader
    ) {
        $this->em = $em;
        $this->slugGenerator = $slugGenerator;
        $this->uploader = $uploader;
    }

    /**
     * Saves the product, its inventory, new images and a stock movement
     * (when the quantity changed) in one database transaction.
     *
     * @param int                                                  $previousQuantity stock before the form was submitted
     * @param string|null                                          $actorEmail       who made the change
     * @param \Symfony\Component\HttpFoundation\File\UploadedFile[] $uploads
     */
    public function save(Product $product, $previousQuantity, $actorEmail = null, array $uploads = [])
    {
        $isNew = null === $product->getId();
        $storedFiles = [];

        try {
            $this->em->transactional(function () use ($product, $previousQuantity, $actorEmail, $uploads, $isNew, &$storedFiles) {
                if (!$product->getSlug()) {
                    $product->setSlug($this->slugGenerator->generate(Product::class, $product->getName(), 210));
                }

                $this->em->persist($product);

                foreach ($uploads as $file) {
                    $originalName = $file->getClientOriginalName();
                    $filename = $this->uploader->upload($file);
                    $storedFiles[] = $filename;

                    $image = new ProductImage($product, $filename, $originalName);
                    $product->addImage($image);
                    $this->em->persist($image);
                }

                $quantity = (int) $product->getInventory()->getQuantity();
                $change = $quantity - (int) $previousQuantity;

                if (0 !== $change) {
                    $this->em->persist(new StockMovement(
                        $product,
                        $isNew ? StockMovement::TYPE_INITIAL : StockMovement::TYPE_ADJUSTMENT,
                        $change,
                        $quantity,
                        $isNew ? 'Initial stock' : 'Changed in the product form',
                        $actorEmail
                    ));
                }

                $this->em->flush();
            });
        } catch (\Exception $e) {
            // The database rolled back, so do not leave orphan files behind.
            foreach ($storedFiles as $filename) {
                $this->uploader->remove($filename);
            }

            throw $e;
        }
    }

    public function softDelete(Product $product)
    {
        $product->softDelete();
        $this->em->flush();
    }

    public function restore(Product $product)
    {
        $product->restore();
        $this->em->flush();
    }

    public function deleteImage(Product $product, ProductImage $image)
    {
        $wasPrimary = $image->isPrimary();
        $filename = $image->getFilename();

        $product->removeImage($image);
        $this->em->remove($image);

        if ($wasPrimary) {
            $next = $product->getImages()->first();

            if ($next) {
                $next->setIsPrimary(true);
            }
        }

        $this->em->flush();
        $this->uploader->remove($filename);
    }

    public function setPrimaryImage(Product $product, ProductImage $image)
    {
        foreach ($product->getImages() as $candidate) {
            $candidate->setIsPrimary($candidate === $image);
        }

        $this->em->flush();
    }
}