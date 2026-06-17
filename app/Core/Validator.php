<?php

declare(strict_types=1);

namespace App\Core;

class Validator
{
    protected array $data;
    protected array $errors = [];

    public function __construct(array $data)
    {
        $this->data = $data;
    }

    public static function make(array $data, array $rules): self
    {
        $v = new self($data);
        $v->validate($rules);
        return $v;
    }

    public function validate(array $rules): bool
    {
        foreach ($rules as $field => $ruleSet) {
            $rulesArr = is_array($ruleSet) ? $ruleSet : explode('|', $ruleSet);
            $value = $this->data[$field] ?? null;

            foreach ($rulesArr as $rule) {
                $param = null;
                if (str_contains($rule, ':')) {
                    [$rule, $param] = explode(':', $rule, 2);
                }
                $this->applyRule($field, $value, $rule, $param);
            }
        }
        return empty($this->errors);
    }

    protected function applyRule(string $field, mixed $value, string $rule, ?string $param): void
    {
        $label = ucwords(str_replace('_', ' ', $field));
        switch ($rule) {
            case 'required':
                if ($value === null || $value === '' || (is_array($value) && count($value) === 0)) {
                    $this->errors[$field][] = "$label is required.";
                }
                break;
            case 'email':
                if ($value && !filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->errors[$field][] = "$label must be a valid email address.";
                }
                break;
            case 'min':
                if ($value !== null && mb_strlen((string) $value) < (int) $param) {
                    $this->errors[$field][] = "$label must be at least $param characters.";
                }
                break;
            case 'max':
                if ($value !== null && mb_strlen((string) $value) > (int) $param) {
                    $this->errors[$field][] = "$label must not exceed $param characters.";
                }
                break;
            case 'numeric':
                if ($value !== null && $value !== '' && !is_numeric($value)) {
                    $this->errors[$field][] = "$label must be a number.";
                }
                break;
            case 'confirmed':
                if (($this->data[$field . '_confirmation'] ?? null) !== $value) {
                    $this->errors[$field][] = "$label confirmation does not match.";
                }
                break;
            case 'unique':
                // unique:table,column
                [$table, $column] = array_pad(explode(',', (string) $param), 2, $field);
                if ($value) {
                    $exists = (new QueryBuilder($table))->where($column, $value)->first();
                    if ($exists) {
                        $this->errors[$field][] = "$label is already taken.";
                    }
                }
                break;
        }
    }

    public function fails(): bool
    {
        return !empty($this->errors);
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function firstErrors(): array
    {
        $out = [];
        foreach ($this->errors as $f => $msgs) {
            $out[$f] = $msgs[0];
        }
        return $out;
    }

    public function flash(): void
    {
        Session::put('_errors', $this->firstErrors());
        Session::put('_old', $this->data);
    }
}
