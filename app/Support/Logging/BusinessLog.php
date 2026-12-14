<?php

namespace App\Support\Logging;

use Illuminate\Support\Facades\Log;
use Throwable;

class BusinessLog
{
    public static function info(string $event, string $message, array $context = []): void
    {
        self::write('info', $event, $message, $context);
    }

    public static function warning(string $event, string $message, array $context = []): void
    {
        self::write('warning', $event, $message, $context);
    }

    public static function error(string $event, string $message, array $context = [], ?Throwable $exception = null): void
    {
        if ($exception) {
            $context['exception'] = $exception;
        }
        self::write('error', $event, $message, $context);
    }

    public static function debug(string $event, string $message, array $context = []): void
    {
        self::write('debug', $event, $message, $context);
    }

    private static function write(string $level, string $event, string $message, array $context): void
    {
        try {
            $redactor = new LogRedactor;
            $safeContext = $redactor->redact($context);
            $safeMessage = $redactor->redactString($message);
            $safeContext['_event'] = $event;
            Log::{$level}($safeMessage, $safeContext);
        } catch (Throwable $loggingFailure) {
            error_log('Logging failed: '.$loggingFailure->getMessage());
        }
    }
}
