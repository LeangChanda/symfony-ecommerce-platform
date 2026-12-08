<?php

namespace AppBundle\Controller\Admin;

use Sensio\Bundle\FrameworkExtraBundle\Configuration\Route;
use Symfony\Bundle\FrameworkBundle\Controller\Controller;

/**
 * @Route("/admin")
 */
class DashboardController extends Controller
{
    /**
     * @Route("", name="admin_dashboard")
     */
    public function indexAction()
    {
        return $this->render('admin/dashboard/index.html.twig');
    }
}