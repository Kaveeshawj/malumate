<?php

namespace App\Support\Logging;

use Illuminate\Database\QueryException;
use Monolog\Formatter\FormatterInterface;
use Monolog\LogRecord;
use Throwable;

class ReadableLineFormatter implements FormatterInterface
{
    public function format(LogRecord $record): string
    {
        $context = $record->context;
        $event = (string) ($context['_event'] ?? 'app.event');
        unset($context['_event']);

        $level = str_pad(strtoupper((string) $record->level->getName()), 7);
        $timestamp = $record->datetime->format('Y-m-d H:i:s');
        $req = (string) ($context['req'] ?? '--------');
        $user = (string) ($context['user'] ?? 'guest');
        unset($context['req'], $context['user']);

        $redactor = new LogRedactor;
        $context = $redactor->redact($context);

        $exception = $context['exception'] ?? null;
        unset($context['exception']);

        $ref = (string) ($context['ref'] ?? '');
        unset($context['ref']);

        $message = $redactor->redactString((string) $record->message);
        $header = sprintf('%s | %s | req=%s | user=%s | %s | %s', $timestamp, $level, $req, $user, $event, $message);

        $contextText = $this->formatContext($context, $redactor);
        if ($contextText !== '') {
            $header .= ' | '.$contextText;
        }

        if (! $exception instanceof Throwable) {
            return $header.PHP_EOL;
        }

        if ($ref !== '') {
            $header .= ' | ref='.$ref;
        }

        $lines = [$header];
        $sqlstate = null;
        $detail = null;

        if ($exception instanceof QueryException) {
            $sqlstate = $exception->errorInfo[0] ?? null;
            $detail = $exception->getCode() !== 0 ? (string) $exception->getCode() : null;
            $lines[] = '    exception=QueryException | sqlstate='.($sqlstate ?? 'unknown').($detail ? ' | driver_code='.$detail : '').' | detail="SQL values omitted"';
        } else {
            $detail = $redactor->redactString($exception->getMessage());
            $lines[] = '    exception='.basename(str_replace('\\', '/', $exception::class)).' | detail="'.$detail.'"';
        }

        $frames = [];
        foreach ($exception->getTrace() as $frame) {
            $file = (string) ($frame['file'] ?? '');
            $line = (int) ($frame['line'] ?? 0);
            if ($file === '' || str_contains(str_replace('\\', '/', $file), '/vendor/')) {
                continue;
            }
            $frames[] = '    at '.$this->relativePath($file).($line ? ':'.$line : '');
            if (count($frames) >= 5) {
                break;
            }
        }

        return implode(PHP_EOL, array_merge($lines, $frames)).PHP_EOL;
    }

    public function formatBatch(array $records): string
    {
        return implode('', array_map(fn (LogRecord $record) => $this->format($record), $records));
    }

    private function formatContext(array $context, LogRedactor $redactor): string
    {
        $parts = [];
        foreach ($context as $key => $value) {
            if (is_array($value) || is_object($value)) {
                continue;
            }
            $key = $redactor->isSensitiveKey(strtolower((string) $key)) ? '***' : (string) $key;
            $parts[] = $key.'='.$redactor->redactString((string) $value);
        }

        return implode(' | ', $parts);
    }

    private function relativePath(string $file): string
    {
        $base = str_replace('\\', '/', base_path()).'/';
        $file = str_replace('\\', '/', $file);

        return str_starts_with($file, $base) ? substr($file, strlen($base)) : $file;
    }
}
