<?php

namespace App\Services\JobAnalysis\Exceptions;

use RuntimeException;

class IncompleteProfile extends RuntimeException
{
    /**
     * @param  list<string>  $errors
     */
    public function __construct(public readonly array $errors)
    {
        parent::__construct('Your profile is missing details the analysis depends on.');
    }
}
