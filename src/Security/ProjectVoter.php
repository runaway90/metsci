<?php

namespace App\Security;

use App\Entity\Project;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

class ProjectVoter extends Voter
{
    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, ['view', 'edit', 'manage']) && $subject instanceof Project;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }

        // Manager has unconditional full access
        if ($subject->getManager()->getId() === $user->getId()) {
            return true;
        }

        // manage is manager-only (add/remove members, delete project)
        if ($attribute === 'manage') {
            return false;
        }

        foreach ($subject->getMembers() as $member) {
            if ($member->getUser()->getId() !== $user->getId()) {
                continue;
            }
            if ($attribute === 'view') {
                return true;
            }
            if ($attribute === 'edit') {
                return $member->getRole() === 'editor';
            }
        }

        return false;
    }
}
