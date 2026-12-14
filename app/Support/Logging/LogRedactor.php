<?php

namespace App\Support\Logging;

class LogRedactor
{
    private const SENSITIVE_KEYS = [
        'password', 'pin', 'nic', 'nic_no', 'token', 'remember_token',
        'cookie', 'authorization', 'bank', 'account', 'contents', 'file_contents',
    ];

    public function redact(mixed $value): mixed
    {
        if (is_array($value)) {
            $redacted = [];
            foreach ($value as $key => $item) {
                $keyName = strtolower((string) $key);
                if ($this->isSensitiveKey($keyName)) {
                    $redacted[$key] = '***';
                } elseif (is_string($item) && $this->isPhoneKey($keyName)) {
                    $redacted[$key] = $this->maskPhone($item);
                } else {
                    $redacted[$key] = $this->redact($item);
                }
            }

            return $redacted;
        }

        if (is_string($value)) {
            return $this->redactString($value);
        }

        return $value;
    }

    public function redactString(string $value): string
    {
        $value = preg_replace('/(?<!\d)(\d{8,})(?!\d)/', '***', $value) ?? $value;

        return preg_replace_callback('/(?:\+?94|0)?\d{9,11}/', fn (array $match) => $this->maskPhone($match[0]), $value) ?? $value;
    }

    public function maskPhone(string $phone): string
    {
        $digits = preg_replace('/[^0-9]/', '', $phone) ?? '';
        if (strlen($digits) < 7) {
            return '***';
        }

        if (strlen($digits) === 11 && str_starts_with($digits, '94')) {
            $digits = '0'.substr($digits, 2);
        }

        return substr($digits, 0, 3).'***'.substr($digits, -4);
    }

    public function isSensitiveKey(string $key): bool
    {
        foreach (self::SENSITIVE_KEYS as $needle) {
            if (str_contains($key, $needle)) {
                return true;
            }
        }

        return false;
    }

    private function isPhoneKey(string $key): bool
    {
        return str_contains($key, 'phone') || str_contains($key, 'mobile');
    }
}
