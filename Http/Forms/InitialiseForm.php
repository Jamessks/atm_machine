<?php

namespace Http\Forms;

use Core\Validator;

class InitialiseForm
{
    protected $errors = [];
    protected $counts = [];

    public function __construct(public array $attributes)
    {
        $notes = $attributes['notes'] ?? null;

        if (!is_array($notes) || empty($notes)) {
            $this->errors['notes'] = 'Provided notes must be an object of note => count.';
            return;
        }

        foreach ($notes as $value => $count) {
            if (!Validator::integer($value) || !Validator::integer($count)) {
                $this->errors['notes'] = 'Provided notes and counts must be whole numbers.';
                return;
            }

            $this->counts[(int)$value] = (int)$count;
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

    public function counts()
    {
        return $this->counts;
    }
}
