<?php

namespace App\Services\Resume\Exceptions;

use RuntimeException;

class NoResumeUploaded extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('Upload a resume before generating a tailored version.');
    }
}
