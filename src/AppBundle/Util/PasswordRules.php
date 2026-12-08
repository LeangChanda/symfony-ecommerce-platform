<?php

namespace AppBundle\Util;

use Symfony\Component\Validator\Constraints as Assert;

class PasswordRules
{
    /**
     * @return \Symfony\Component\Validator\Constraint[]
     */
    public static function constraints()
    {
        return [
            new Assert\NotBlank(['message' => 'Please enter a password.']),
            new Assert\Length([
                'min' => 8,
                'minMessage' => 'Your password must be at least {{ limit }} characters long.',
            ]),
            // No "u" flag, so this counts bytes. bcrypt only uses the first 72 bytes.
            new Assert\Regex([
                'pattern' => '/^[\s\S]{0,72}$/',
                'message' => 'Your password is too long (maximum 72 bytes).',
            ]),
        ];
    }
}