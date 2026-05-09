<?php

namespace App\Controller;

use App\Entity\ProjectInvitation;
use App\Entity\ProjectMember;
use App\Entity\User;
use App\Repository\UserRepository;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Bundle\FrameworkBundle\Controller\AbstractController;
use Symfony\Component\HttpFoundation\Request;
use Symfony\Component\HttpFoundation\Response;
use Symfony\Component\PasswordHasher\Hasher\UserPasswordHasherInterface;
use Symfony\Component\Routing\Attribute\Route;
use Symfony\Component\Security\Http\Attribute\IsGranted;

class InvitationController extends AbstractController
{
    #[Route('/invite/{token}', name: 'invitation_accept')]
    #[IsGranted('PUBLIC_ACCESS')]
    public function accept(
        string $token,
        Request $request,
        EntityManagerInterface $em,
        UserRepository $userRepo,
        UserPasswordHasherInterface $hasher
    ): Response {
        /** @var ProjectInvitation|null $invitation */
        $invitation = $em->getRepository(ProjectInvitation::class)->findOneBy(['token' => $token]);

        if (!$invitation || !$invitation->isPending()) {
            return $this->render('invitation/invalid.html.twig');
        }

        $project = $invitation->getProject();

        // ── Already logged in: accept immediately ────────────────────────────
        if ($this->getUser() instanceof User) {
            $currentUser = $this->getUser();

            // Guard: manager or already a member
            if ($currentUser->getId() === $project->getManager()->getId()) {
                $this->addFlash('success', 'You are already the manager of this project.');
                return $this->redirectToRoute('project_show', ['id' => $project->getId()]);
            }
            foreach ($project->getMembers() as $m) {
                if ($m->getUser()->getId() === $currentUser->getId()) {
                    $this->addFlash('success', 'You are already a member of this project.');
                    return $this->redirectToRoute('project_show', ['id' => $project->getId()]);
                }
            }

            // Add as member
            $member = (new ProjectMember())->setProject($project)->setUser($currentUser)->setRole($invitation->getRole());
            $em->persist($member);
            $invitation->accept();
            $em->flush();

            $this->addFlash('success', "You have joined \"{$project->getTitle()}\" as " . ucfirst($invitation->getRole()) . '.');
            return $this->redirectToRoute('project_show', ['id' => $project->getId()]);
        }

        // ── Not logged in: show registration form ────────────────────────────
        $error = null;

        if ($request->isMethod('POST')) {
            $fullName = trim($request->request->get('full_name', ''));
            $password = $request->request->get('password', '');
            $confirm  = $request->request->get('confirm', '');

            if (strlen($fullName) < 2) {
                $error = 'Please enter your full name.';
            } elseif (strlen($password) < 8) {
                $error = 'Password must be at least 8 characters.';
            } elseif ($password !== $confirm) {
                $error = 'Passwords do not match.';
            } else {
                // Check if email already registered
                $existing = $userRepo->findOneBy(['email' => $invitation->getEmail()]);
                if ($existing) {
                    $error = 'An account with this email already exists. Please log in to accept the invitation.';
                } else {
                    // Create account
                    $user = new User();
                    $user->setEmail($invitation->getEmail());
                    $user->setFullName($fullName);
                    $user->setPassword($hasher->hashPassword($user, $password));
                    $em->persist($user);

                    // Add as member
                    $member = (new ProjectMember())->setProject($project)->setUser($user)->setRole($invitation->getRole());
                    $em->persist($member);
                    $invitation->accept();
                    $em->flush();

                    $this->addFlash('success', "Account created! You've joined \"{$project->getTitle()}\" as " . ucfirst($invitation->getRole()) . '. Please log in.');
                    return $this->redirectToRoute('app_login');
                }
            }
        }

        return $this->render('invitation/accept.html.twig', [
            'invitation' => $invitation,
            'project'    => $project,
            'error'      => $error,
        ]);
    }
}
