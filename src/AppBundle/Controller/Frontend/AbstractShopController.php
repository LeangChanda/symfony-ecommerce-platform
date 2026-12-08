<?php

namespace AppBundle\Controller\Frontend;

use Symfony\Bundle\FrameworkBundle\Controller\Controller;
use Symfony\Component\HttpFoundation\Request;

abstract class AbstractShopController extends Controller
{
    /**
     * Sends the customer back to the page they came from, so a click on a heart
     * or a cart button feels like it happened "in place". Only addresses on
     * this same site are accepted; anything else uses the fallback route.
     */
    protected function redirectBack(Request $request, $fallbackRoute, array $fallbackParameters = [])
    {
        $referer = (string) $request->headers->get('referer', '');
        $origin = $request->getSchemeAndHttpHost() . '/';

        if (0 === strpos($referer, $origin)) {
            return $this->redirect($referer);
        }

        return $this->redirectToRoute($fallbackRoute, $fallbackParameters);
    }
}