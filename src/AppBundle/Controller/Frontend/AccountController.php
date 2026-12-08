<?php

namespace AppBundle\Controller\Frontend;

use AppBundle\Form\AccountEditType;
use AppBundle\Form\ChangePasswordType;
use AppBundle\Service\UserManager;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Route;
use Symfony\Bundle\FrameworkBundle\Controller\Controller;
use Symfony\Component\HttpFoundation\Request;

/**
 * @Route("/account")
 */
class AccountController extends Controller
{
    /**
     * @Route("", name="account_profile")
     */
    public function profileAction()
    {
        return $this->render('frontend/account/profile.html.twig', [
            'user' => $this->getUser(),
        ]);
    }

    /**
     * @Route("/edit", name="account_profile_edit")
     */
    public function editAction(Request $request, UserManager $userManager)
    {
        $user = $this->getUser();
        $form = $this->createForm(AccountEditType::class, $user);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $userManager->update($user);
            $this->addFlash('success', 'Your profile has been updated.');

            return $this->redirectToRoute('account_profile');
        }

        if ($form->isSubmitted()) {
            // Rejected input must not stay on the session user (it would log the user out).
            $userManager->refresh($user);
        }

        return $this->render('frontend/account/edit.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/password", name="account_change_password")
     */
    public function changePasswordAction(Request $request, UserManager $userManager)
    {
        $form = $this->createForm(ChangePasswordType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $userManager->changePassword($this->getUser(), $form->get('plainPassword')->getData());
            $this->addFlash('success', 'Your password has been changed.');

            return $this->redirectToRoute('account_profile');
        }

        return $this->render('frontend/account/password.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}