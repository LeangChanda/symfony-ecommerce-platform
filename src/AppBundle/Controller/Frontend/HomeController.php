<?php

namespace AppBundle\Controller\Frontend;

use AppBundle\Entity\Category;
use AppBundle\Entity\Product;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Route;
use Symfony\Bundle\FrameworkBundle\Controller\Controller;

class HomeController extends Controller
{
    /**
     * @Route("/", name="home")
     */
    public function indexAction()
    {
        $doctrine = $this->getDoctrine();
        $products = $doctrine->getRepository(Product::class);

        return $this->render('frontend/home/index.html.twig', [
            'categories' => $doctrine->getRepository(Category::class)
                ->findBy(['isActive' => true], ['name' => 'ASC'], 8),
            'latest' => $products->findLatestActive(8),
            'on_sale' => $products->findOnSale(4),
        ]);
    }
}