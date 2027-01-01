<?php

declare(strict_types=1);

namespace App\Core;

class Validator
{
    public const USERNAME = '/^[A-Za-z0-9_]{3,30}$/';
    public const HEX_COLOR = '/^#[0-9A-Fa-f]{6}$/';
    public const COUNTRY_CODE = '/^[A-Z]{2}$/';
    public const PERSON_NAME = "/^[\\p{L}][\\p{L} '\\-]{0,39}$/u";
    public const DATE = '/^\d{4}-\d{2}-\d{2}$/';
    public const PASSWORD = '/^(?=.*[A-Za-z])(?=.*\d).{8,72}$/';

    private array $errors = [];

    public function __construct(private array $data)
    {
    }

    public function required(string $field): self
    {
        $value = $this->data[$field] ?? null;
        if ($value === null || (is_string($value) && trim($value) === '')) {
            $this->addError($field, 'This field is required.');
        }

        return $this;
    }

    public function length(string $field, int $min, int $max): self
    {
        if ($this->isPresent($field)) {
            $length = mb_strlen((string) $this->data[$field]);
            if ($length < $min || $length > $max) {
                $this->addError($field, "Must be between $min and $max characters.");
            }
        }

        return $this;
    }

    public function pattern(string $field, string $regex, string $message): self
    {
        if ($this->isPresent($field) && !preg_match($regex, (string) $this->data[$field])) {
            $this->addError($field, $message);
        }

        return $this;
    }

    public function email(string $field): self
    {
        if ($this->isPresent($field) && filter_var($this->data[$field], FILTER_VALIDATE_EMAIL) === false) {
            $this->addError($field, 'Must be a valid email address.');
        }

        return $this;
    }

    public function integer(string $field, int $min, int $max): self
    {
        if ($this->isPresent($field)) {
            $value = filter_var($this->data[$field], FILTER_VALIDATE_INT);
            if ($value === false || $value < $min || $value > $max) {
                $this->addError($field, "Must be a whole number from $min to $max.");
            }
        }

        return $this;
    }

    public function number(string $field, float $min, float $max): self
    {
        if ($this->isPresent($field)) {
            $value = filter_var($this->data[$field], FILTER_VALIDATE_FLOAT);
            if ($value === false || $value < $min || $value > $max) {
                $this->addError($field, "Must be a number from $min to $max.");
            }
        }

        return $this;
    }

    public function in(string $field, array $allowed): self
    {
        if ($this->isPresent($field) && !in_array($this->data[$field], $allowed, true)) {
            $this->addError($field, 'Must be one of: ' . implode(', ', $allowed) . '.');
        }

        return $this;
    }

    public function boolean(string $field): self
    {
        $value = $this->data[$field] ?? null;
        if ($value !== null && filter_var($value, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE) === null) {
            $this->addError($field, 'Must be true or false.');
        }

        return $this;
    }

    public function date(string $field): self
    {
        if ($this->isPresent($field)) {
            $value = (string) $this->data[$field];
            $parts = explode('-', $value);
            if (!preg_match(self::DATE, $value) || !checkdate((int) $parts[1], (int) $parts[2], (int) $parts[0])) {
                $this->addError($field, 'Must be a real date like 2001-05-30.');
            }
        }

        return $this;
    }

    public function errors(): array
    {
        return $this->errors;
    }

    public function validate(): void
    {
        if ($this->errors !== []) {
            throw new ValidationException($this->errors);
        }
    }

    private function isPresent(string $field): bool
    {
        $value = $this->data[$field] ?? null;

        return $value !== null && !(is_string($value) && trim($value) === '');
    }

    private function addError(string $field, string $message): void
    {
        $this->errors[$field] ??= $message;
    }
}