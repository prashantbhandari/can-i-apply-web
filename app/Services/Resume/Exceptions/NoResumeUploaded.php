<?php

namespace App\Services\Resume\Exceptions;

use RuntimeException;

class NoResumeUploaded extends RuntimeException
{
    public function __construct(string $message = 'Upload a resume before generating a tailored version.')
    {
        parent::__construct($message);
    }
}
