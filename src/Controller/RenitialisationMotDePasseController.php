<?php

namespace App\Controller;

use App\Entity\User;
use App\Repository\UserRepository;
use App\Form\ChangePasswordFormType;
use App\Form\ResetPasswordRequestFormType;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bridge\Twig\Mime\TemplatedEmail;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\RedirectResponse;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\Mailer\MailerInterface;
use Symfony\Component\Mime\Address;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Contracts\Translation\TranslatorInterface;
use SymfonyCasts\Bundle\ResetPassword\Controller\ResetPasswordControllerTrait;
use SymfonyCasts\Bundle\ResetPassword\Exception\ResetPasswordExceptionInterface;
use SymfonyCasts\Bundle\ResetPassword\ResetPasswordHelperInterface;

#[Route('/renitialisation_motdepasse')]
class RenitialisationMotDePasseController extends AbstractController
{
    use ResetPasswordControllerTrait;

    public function __construct(
        private ResetPasswordHelperInterface $resetPasswordHelper,
        private EntityManagerInterface $entityManager
    ) {
    }

    /**
     * Display & process form to request a password reset.
     */
    #[Route('', name: 'app_requete_motdepasse_oublie')]
    public function request(Request $request, MailerInterface $mailer, TranslatorInterface $translator): Response
    {
        $form = $this->createForm(ResetPasswordRequestFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            /** @var string $email */
            $email = $form->get('email')->getData();

            return $this->processSendingPasswordResetEmail($email, $mailer, $translator);
        }

        return $this->render('renitialisation_motdepasse/renitialisation.html.twig', [
            'requestForm' => $form,
        ]);
    }

    /**
     * Confirmation page after a user has requested a password reset.
     */
    #[Route('/check-email', name: 'app_check_email')]
    public function checkEmail(): Response
    {
        // Generate a fake token if the user does not exist or someone hit this page directly.
        // This prevents exposing whether or not a user was found with the given email address or not
        if (null === ($resetToken = $this->getTokenObjectFromSession())) {
            $resetToken = $this->resetPasswordHelper->generateFakeResetToken();
        }

        return $this->render('renitialisation_motdepasse/check_email.html.twig', [
            'resetToken' => $resetToken,
        ]);
    }

    /**
     * Validates and process the reset URL that the user clicked in their email.
     */
    #[Route('/reset/{token}', name: 'app_reset_password')]
    public function reset(Request $request, UserPasswordHasherInterface $passwordHasher, TranslatorInterface $translator, ?string $token = null): Response
    {
        if ($token) {
            // We store the token in session and remove it from the URL, to avoid the URL being
            // loaded in a browser and potentially leaking the token to 3rd party JavaScript.
            $this->storeTokenInSession($token);

            return $this->redirectToRoute('app_reset_password');
        }

        $token = $this->getTokenFromSession();

        if (null === $token) {
            throw $this->createNotFoundException('No reset password token found in the URL or in the session.');
        }

        try {
            /** @var User $user */
            $user = $this->resetPasswordHelper->validateTokenAndFetchUser($token);
        } catch (ResetPasswordExceptionInterface $e) {
            $this->addFlash('reset_password_error', sprintf(
                '%s - %s',
                $translator->trans(ResetPasswordExceptionInterface::MESSAGE_PROBLEM_VALIDATE, [], 'ResetPasswordBundle'),
                $translator->trans($e->getReason(), [], 'ResetPasswordBundle')
            ));

            return $this->redirectToRoute('app_forgot_password_request');
        }



        // The token is valid; allow the user to change their password.
        $form = $this->createForm(ChangePasswordFormType::class);
        $form->handleRequest($request);

        if ($form->isSubmitted() && $form->isValid()) {
            // A password reset token should be used only once, remove it.
            $this->resetPasswordHelper->removeResetRequest($token);

            /** @var string $plainPassword */
            $plainPassword = $form->get('plainPassword')->getData();

            // Encode(hash) the plain password, and set it.
            $user->setMotDePasse($passwordHasher->hashPassword($user, $plainPassword));
            $this->entityManager->flush();

            // The session is cleaned up after the password has been changed.
            $this->cleanSessionAfterReset();

            return $this->redirectToRoute('app_connexion');
        }

        return $this->render('renitialisation_motdepasse/reset.html.twig', [
            'resetForm' => $form,
        ]);
    }

    #[Route('/organisateur/reinitialiser_motdepasse_utilisateur/{id}', name: 'app_orga_reinitialiser_motdepasse_pour_utilisateur')]
    public function resetForUser(
        int $id, // On récupère l'ID sous forme d'entier
        UserRepository $userRepository,
        MailerInterface $mailer,
        TranslatorInterface $translator
    ): Response {
        // Chargement manuel depuis le repository
        $user = $userRepository->find($id);

        if (!$user) {
            $this->addFlash('reset_password_error', "L'utilisateur avec l'ID $id n'a pas été trouvé.");
            return $this->redirectToRoute('app_requete_motdepasse_oublie');
        }

        try {
            $resetToken = $this->resetPasswordHelper->generateResetToken($user);
        } catch (ResetPasswordExceptionInterface $e) {
            $this->addFlash('reset_password_error', $translator->trans($e->getReason(), [], 'ResetPasswordBundle'));
            return $this->redirectToRoute('app_requete_motdepasse_oublie');
        }

        $email = (new TemplatedEmail())
            ->from(new Address('test@test.fr', 'Robot Clash'))
            ->to((string) $user->getEmail())
            ->subject('Réinitialisation de votre mot de passe')
            ->htmlTemplate('renitialisation_motdepasse/email.html.twig')
            ->context(['resetToken' => $resetToken]);

        $mailer->send($email);

        $this->addFlash('success', 'Email envoyé avec succès à ' . $user->getEmail());

        return $this->redirectToRoute('app_requete_motdepasse_oublie');
    }

    #[Route('/organisateur/reinitialiser_motdepasse_utilisateur/{id}', name: 'app_orga_reinitialiser_motdepasse_pour_utilisateur')]
    public function resetForUser(
        int $id, // On récupère l'ID sous forme d'entier
        UserRepository $userRepository,
        MailerInterface $mailer,
        TranslatorInterface $translator
    ): Response {
        // Chargement manuel depuis le repository
        $user = $userRepository->find($id);

        if (!$user) {
            $this->addFlash('reset_password_error', "L'utilisateur avec l'ID $id n'a pas été trouvé.");
            return $this->redirectToRoute('app_requete_motdepasse_oublie');
        }

        try {
            $resetToken = $this->resetPasswordHelper->generateResetToken($user);
        } catch (ResetPasswordExceptionInterface $e) {
            $this->addFlash('reset_password_error', $translator->trans($e->getReason(), [], 'ResetPasswordBundle'));
            return $this->redirectToRoute('app_requete_motdepasse_oublie');
        }

        $email = (new TemplatedEmail())
            ->from(new Address('test@test.fr', 'Robot Clash'))
            ->to((string) $user->getEmail())
            ->subject('Réinitialisation de votre mot de passe')
            ->htmlTemplate('renitialisation_motdepasse/email.html.twig')
            ->context(['resetToken' => $resetToken]);

        $mailer->send($email);

        $this->addFlash('success', 'Email envoyé avec succès à ' . $user->getEmail());

        return $this->redirectToRoute('app_requete_motdepasse_oublie');
    }

<<<<<<< Updated upstream
=======
    #[Route('/organisateur/reinitialiser_motdepasse_utilisateur/{id}', name: 'app_orga_reinitialiser_motdepasse_pour_utilisateur')]
    public function resetForUser(
        int $id, // On récupère l'ID sous forme d'entier
        UserRepository $userRepository,
        MailerInterface $mailer,
        TranslatorInterface $translator
    ): Response {
$user = $userRepository->find($id);
        if (!$user) {
            $this->addFlash('reset_password_error', "L'utilisateur avec l'ID $id n'a pas été trouvé.");
            return $this->redirectToRoute('app_requete_motdepasse_oublie');
        }

        try {
            $resetToken = $this->resetPasswordHelper->generateResetToken($user);
        } catch (ResetPasswordExceptionInterface $e) {
            $this->addFlash('reset_password_error', $translator->trans($e->getReason(), [], 'ResetPasswordBundle'));
            return $this->redirectToRoute('app_requete_motdepasse_oublie');
        }

        $email = (new TemplatedEmail())
            ->from(new Address('test@test.fr', 'Robot Clash'))
            ->to((string) $user->getEmail())
            ->subject('Réinitialisation de votre mot de passe')
            ->htmlTemplate('renitialisation_motdepasse/email.html.twig')
            ->context(['resetToken' => $resetToken]);

        $mailer->send($email);

        $this->addFlash('success', 'Email envoyé avec succès à ' . $user->getEmail());

        return $this->redirectToRoute('app_requete_motdepasse_oublie');
    }

>>>>>>> Stashed changes
    private function processSendingPasswordResetEmail(string $emailFormData, MailerInterface $mailer, TranslatorInterface $translator): RedirectResponse
    {
        $user = $this->entityManager->getRepository(User::class)->findOneBy([
            'email' => $emailFormData,
        ]);

        // Do not reveal whether a user account was found or not.
        if (!$user) {
            return $this->redirectToRoute('app_check_email');
        }

        try {
            $resetToken = $this->resetPasswordHelper->generateResetToken($user);
        } catch (ResetPasswordExceptionInterface $e) {
            // If you want to tell the user why a reset email was not sent, uncomment
            // the lines below and change the redirect to 'app_forgot_password_request'.
            // Caution: This may reveal if a user is registered or not.
            //
            // $this->addFlash('reset_password_error', sprintf(
            //     '%s - %s',
            //     $translator->trans(ResetPasswordExceptionInterface::MESSAGE_PROBLEM_HANDLE, [], 'ResetPasswordBundle'),
            //     $translator->trans($e->getReason(), [], 'ResetPasswordBundle')
            // ));

            return $this->redirectToRoute('app_check_email');
        }

        $email = (new TemplatedEmail())
            ->from(new Address('test@test.fr', 'Robot Clash'))
            ->to((string) $user->getEmail())
            ->subject('Your password reset request')
            ->htmlTemplate('renitialisation_motdepasse/email.html.twig')
            ->context([
                'resetToken' => $resetToken,
            ])
        ;

        $mailer->send($email);

        // Store the token object in session for retrieval in check-email route.
        $this->setTokenObjectInSession($resetToken);

        return $this->redirectToRoute('app_check_email');
    }
}