<?php

namespace App\Services\JobAnalysis\Exceptions;

use RuntimeException;

class MissingApiKey extends RuntimeException
{
    public function __construct()
    {
        parent::__construct('No API key set. Add one in Settings before analysing a posting.');
    }
}
