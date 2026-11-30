<?php
declare(strict_types=1);

namespace App\Core;

use InvalidArgumentException;

class Validator {
    private array $data;
    private array $rules;
    private array $errors = [];

    public function __construct(array $data, array $rules) {
        $this->data = $data;
        $this->rules = $rules;
    }

    public static function make(array $data, array $rules): self {
        return new self($data, $rules);
    }

    public function validate(): bool {
        $this->errors = [];

        foreach ($this->rules as $field => $fieldRules) {
            $rulesList = is_string($fieldRules) ? explode('|', $fieldRules) : $fieldRules;
            $value = $this->data[$field] ?? null;

            foreach ($rulesList as $rule) {
                $params = [];
                if (str_contains($rule, ':')) {
                    [$rule, $paramStr] = explode(':', $rule, 2);
                    $params = explode(',', $paramStr);
                }

                $this->applyRule($field, $value, $rule, $params, $rulesList);
            }
        }

        return empty($this->errors);
    }

    private function applyRule(string $field, mixed $value, string $rule, array $params, array $rulesList = []): void {
        $isEmpty = ($value === null || $value === '' || (is_array($value) && empty($value)));

        if ($rule === 'required') {
            if ($isEmpty) {
                $this->addError($field, "The {$field} field is required.");
            }
            return;
        }

        // Skip subsequent rules if field is not required and is empty
        if ($isEmpty) {
            return;
        }

        switch ($rule) {
            case 'numeric':
                if (!is_numeric($value)) {
                    $this->addError($field, "The {$field} field must be a number.");
                }
                break;

            case 'integer':
                if (filter_var($value, FILTER_VALIDATE_INT) === false) {
                    $this->addError($field, "The {$field} field must be an integer.");
                }
                break;

            case 'string':
                if (!is_string($value)) {
                    $this->addError($field, "The {$field} field must be a string.");
                }
                break;

            case 'phone':
                // Indian 10-digit mobile number format
                $clean = preg_replace('/[^\d]/', '', (string)$value);
                $config = require dirname(__DIR__) . '/config/config.php';
                $isDev = (bool)($config['otp']['dev_mode'] ?? true);
                $pattern = $isDev ? '/^\d{10}$/' : '/^[6-9]\d{9}$/';
                if (!preg_match($pattern, $clean)) {
                    $this->addError($field, "The {$field} must be a valid 10-digit Indian mobile number starting with 6-9.");
                }
                break;

            case 'email':
                if (!filter_var($value, FILTER_VALIDATE_EMAIL)) {
                    $this->addError($field, "The {$field} must be a valid email address.");
                }
                break;

            case 'in':
                if (!in_array((string)$value, $params, true)) {
                    $this->addError($field, "The {$field} must be one of: " . implode(', ', $params) . ".");
                }
                break;

            case 'min':
                $min = (float)($params[0] ?? 0);
                $isNumericField = in_array('numeric', $rulesList, true) || in_array('integer', $rulesList, true);
                if ($isNumericField && is_numeric($value)) {
                    if ((float)$value < $min) {
                        $this->addError($field, "The {$field} must be at least {$min}.");
                    }
                } elseif (is_string($value)) {
                    if (mb_strlen($value) < (int)$min) {
                        $this->addError($field, "The {$field} must have at least {$min} characters.");
                    }
                }
                break;

            case 'max':
                $max = (float)($params[0] ?? 0);
                $isNumericField = in_array('numeric', $rulesList, true) || in_array('integer', $rulesList, true);
                if ($isNumericField && is_numeric($value)) {
                    if ((float)$value > $max) {
                        $this->addError($field, "The {$field} cannot be greater than {$max}.");
                    }
                } elseif (is_string($value)) {
                    if (mb_strlen($value) > (int)$max) {
                        $this->addError($field, "The {$field} cannot exceed {$max} characters.");
                    }
                }
                break;
        }
    }

    /**
     * Validate uploaded file (size, mime type, extension)
     */
    public static function validateFile(?array $file, int $maxBytes = 5242880, array $allowedMimes = ['image/jpeg', 'image/png', 'image/webp', 'image/jpg']): ?string {
        if (!$file || !isset($file['error']) || $file['error'] === UPLOAD_ERR_NO_FILE) {
            return "Please select a file to upload.";
        }

        if ($file['error'] !== UPLOAD_ERR_OK) {
            return "File upload error code: {$file['error']}.";
        }

        if ($file['size'] > $maxBytes) {
            $mb = round($maxBytes / 1048576, 1);
            return "Uploaded file exceeds maximum allowed size of {$mb}MB.";
        }

        // Validate MIME type with PHP Fileinfo
        $finfo = finfo_open(FILEINFO_MIME_TYPE);
        $mime = finfo_file($finfo, $file['tmp_name']);
        finfo_close($finfo);

        if (!in_array($mime, $allowedMimes, true)) {
            return "Invalid file type ({$mime}). Allowed formats: JPG, PNG, WEBP.";
        }

        return null; // Valid
    }

    public function errors(): array {
        return $this->errors;
    }

    public function firstError(): string {
        foreach ($this->errors as $fieldErrors) {
            return $fieldErrors[0] ?? 'Validation failed';
        }
        return 'Validation failed';
    }

    private function addError(string $field, string $message): void {
        $this->errors[$field][] = $message;
    }
}
