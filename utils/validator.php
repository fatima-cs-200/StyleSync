<?php
// ============================================================
// STYLESYNC — VALIDATION UTILITY
// File: utils/validator.php
// ============================================================

class Validator {
    private array $errors = [];
    private array $data;

    public function __construct(array $data) {
        $this->data = $data;
    }

    // ── Required Field ───────────────────────────────────
    public function required(string $field, string $label = ''): static {
        $label = $label ?: ucfirst($field);
        if (empty($this->data[$field]) && $this->data[$field] !== '0') {
            $this->errors[$field] = "$label is required.";
        }
        return $this;
    }

    // ── Min Length ───────────────────────────────────────
    public function minLength(string $field, int $min, string $label = ''): static {
        $label = $label ?: ucfirst($field);
        if (isset($this->data[$field]) && strlen($this->data[$field]) < $min) {
            $this->errors[$field] = "$label must be at least $min characters.";
        }
        return $this;
    }

    // ── Max Length ───────────────────────────────────────
    public function maxLength(string $field, int $max, string $label = ''): static {
        $label = $label ?: ucfirst($field);
        if (isset($this->data[$field]) && strlen($this->data[$field]) > $max) {
            $this->errors[$field] = "$label must not exceed $max characters.";
        }
        return $this;
    }

    // ── Email ────────────────────────────────────────────
    public function email(string $field, string $label = 'Email'): static {
        if (!empty($this->data[$field]) && !filter_var($this->data[$field], FILTER_VALIDATE_EMAIL)) {
            $this->errors[$field] = "$label must be a valid email address.";
        }
        return $this;
    }

    // ── Numeric ──────────────────────────────────────────
    public function numeric(string $field, string $label = ''): static {
        $label = $label ?: ucfirst($field);
        if (isset($this->data[$field]) && !is_numeric($this->data[$field])) {
            $this->errors[$field] = "$label must be a number.";
        }
        return $this;
    }

    // ── Min Value ────────────────────────────────────────
    public function min(string $field, float $min, string $label = ''): static {
        $label = $label ?: ucfirst($field);
        if (isset($this->data[$field]) && is_numeric($this->data[$field]) && $this->data[$field] < $min) {
            $this->errors[$field] = "$label must be at least $min.";
        }
        return $this;
    }

    // ── Check If Valid ───────────────────────────────────
    public function passes(): bool {
        return empty($this->errors);
    }

    public function fails(): bool {
        return !empty($this->errors);
    }

    public function getErrors(): array {
        return $this->errors;
    }

    // ── Static factory ───────────────────────────────────
    public static function make(array $data): static {
        return new static($data);
    }
}
