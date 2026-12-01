<?php

namespace Http\exceptions;

class AtmNotInitialised extends \Exception
{
    protected $message = 'The ATM has not been initialised.';
}
