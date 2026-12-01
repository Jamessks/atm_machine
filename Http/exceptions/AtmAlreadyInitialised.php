<?php

namespace Http\exceptions;

class AtmAlreadyInitialised extends \Exception
{
    protected $message = 'The ATM is already initialised. Notes cannot be added.';
}
