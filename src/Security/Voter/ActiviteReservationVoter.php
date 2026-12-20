<?php

namespace App\Security\Voter;

use App\Entity\ActiviteReservation;
use App\Entity\User;
use Symfony\Component\Security\Core\Authentication\Token\TokenInterface;
use Symfony\Component\Security\Core\Authorization\Voter\Vote;
use Symfony\Component\Security\Core\Authorization\Voter\Voter;

/** @extends Voter<string, ActiviteReservation> */
class ActiviteReservationVoter extends Voter
{
    public const VIEW = 'ACTIVITE_RESERVATION_VIEW';
    public const CANCEL = 'ACTIVITE_RESERVATION_CANCEL';

    protected function supports(string $attribute, mixed $subject): bool
    {
        return in_array($attribute, [self::VIEW, self::CANCEL], true) && $subject instanceof ActiviteReservation;
    }

    protected function voteOnAttribute(string $attribute, mixed $subject, TokenInterface $token, ?Vote $vote = null): bool
    {
        $user = $token->getUser();
        if (!$user instanceof User) {
            return false;
        }
        /** @var ActiviteReservation $subject */
        $owner = $subject->getUser()?->getId() === $user->getId();
        return match ($attribute) {
            self::VIEW => $owner,
            self::CANCEL => $owner && $subject->isCancellable(),
            default => false,
        };
    }
}
