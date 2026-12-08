<?php

namespace AppBundle\Controller\Frontend;

use AppBundle\Form\ForgotPasswordType;
use AppBundle\Form\ResetPasswordType;
use AppBundle\Service\PasswordResetService;
use Sensio\Bundle\FrameworkExtraBundle\Configuration\Route;
use Symfony\Bundle\FrameworkBundle\Controller\Controller;
use Symfony\Component\HttpFoundation\Request;

class ResetPasswordController extends Controller
{
    /**
     * @Route("/forgot-password", name="forgot_password")
     */
    public function forgotAction(Request $request, PasswordResetService $resetService)
    {
        $form = $this->createForm(ForgotPasswordType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $resetService->requestReset($form->get('email')->getData());

            // Same message whether or not the account exists.
            $this->addFlash('success', 'If that email address is registered, we have sent a password reset link.');

            return $this->redirectToRoute('login');
        }

        return $this->render('frontend/reset_password/forgot.html.twig', [
            'form' => $form->createView(),
        ]);
    }

    /**
     * @Route("/reset-password/{token}", name="reset_password", requirements={"token": "[a-f0-9]{64}"})
     */
    public function resetAction($token, Request $request, PasswordResetService $resetService)
    {
        $resetToken = $resetService->findValidToken($token);

        if (null === $resetToken) {
            $this->addFlash('danger', 'This password reset link is invalid or has expired. Please request a new one.');

            return $this->redirectToRoute('forgot_password');
        }

        $form = $this->createForm(ResetPasswordType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            $resetService->resetPassword($resetToken, $form->get('plainPassword')->getData());

            $this->addFlash('success', 'Your password has been changed. You can now log in.');

            return $this->redirectToRoute('login');
        }

        return $this->render('frontend/reset_password/reset.html.twig', [
            'form' => $form->createView(),
        ]);
    }
}