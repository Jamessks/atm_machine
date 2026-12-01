<?php

namespace Http\Forms;

use Core\Validator;

class WithdrawForm
{
    protected $errors = [];

    public function __construct(public array $attributes)
    {
        if (!isset($attributes['amount']) || !Validator::integer($attributes['amount'])) {
            $this->errors['amount'] = 'Provided amount must be a whole number.';
        }
    }

    public function failed()
    {
        return count($this->errors);
    }

    public function errors()
    {
        return $this->errors;
    }

    public function amount()
    {
        return (int)$this->attributes['amount'];
    }
}
