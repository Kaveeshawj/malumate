<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;

class ShowLogs extends Command
{
    protected $signature = 'malumate:logs
        {--level= : Filter level}
        {--event= : Filter event}
        {--req= : Filter request id}
        {--user= : Filter user}
        {--trip= : Filter trip id}
        {--date=today : today or YYYY-MM-DD}
        {--last=50 : Number of header blocks}
        {--errors : Print error blocks with indented lines}
        {--summary : Print counts per level and event}';

    protected $description = 'Read MaluMate logs from the end';

    public function handle(): int
    {
        $path = storage_path('logs/malumate.log');
        $date = (string) $this->option('date');
        $date = $date === 'today' ? date('Y-m-d') : $date;

        $dailyPath = storage_path('logs/malumate-'.$date.'.log');
        if (is_file($dailyPath)) {
            $path = $dailyPath;
        }

        if (! is_file($path)) {
            $this->warn('No log file found.');

            return self::SUCCESS;
        }

        $lines = $this->readTailLines($path, 5000);
        $headers = [];
        $blocks = [];

        foreach ($lines as $index => $line) {
            if (preg_match('/^\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2} \| (INFO|WARNING|ERROR|DEBUG)/', $line)) {
                $blocks[] = [$line];
                $headers[] = count($blocks) - 1;
            } elseif (! empty($blocks)) {
                $blocks[array_key_last($blocks)][] = $line;
            }
        }

        $filtered = array_values(array_filter($blocks, fn (array $block) => $this->matchesFilters($block[0], $date)));

        if ($this->option('summary')) {
            $levels = [];
            $events = [];
            foreach ($filtered as $block) {
                if (preg_match('/\| (INFO|WARNING|ERROR|DEBUG)\s+\|/', $block[0], $levelMatch)) {
                    $levels[$levelMatch[1]] = ($levels[$levelMatch[1]] ?? 0) + 1;
                }
                if (preg_match('/ \| req=[^ ]+ \| user=[^ ]+ \| ([^ |]+) \|/', $block[0], $eventMatch)) {
                    $events[$eventMatch[1]] = ($events[$eventMatch[1]] ?? 0) + 1;
                }
            }
            $this->line('LEVELS');
            foreach ($levels as $level => $count) {
                $this->line($level.'='.$count);
            }
            $this->line('EVENTS');
            foreach ($events as $event => $count) {
                $this->line($event.'='.$count);
            }

            return self::SUCCESS;
        }

        $last = max(1, (int) $this->option('last'));
        $filtered = array_slice($filtered, -$last);

        foreach ($filtered as $block) {
            $header = $block[0];
            if (str_contains($header, '| ERROR')) {
                $this->getOutput()->writeln('<fg=red>'.$header.'</>');
            } elseif (str_contains($header, '| WARNING')) {
                $this->getOutput()->writeln('<fg=yellow>'.$header.'</>');
            } else {
                $this->getOutput()->writeln('<fg=green>'.$header.'</>');
            }

            if ($this->option('errors') && str_contains($header, '| ERROR')) {
                foreach (array_slice($block, 1, 5) as $detail) {
                    $this->line('  '.$detail);
                }
            }
        }

        return self::SUCCESS;
    }

    private function matchesFilters(string $header, string $date): bool
    {
        if (! str_starts_with($header, $date.' ')) {
            return false;
        }

        $level = strtolower((string) $this->option('level'));
        if ($level !== '' && ! preg_match('/\| '.strtoupper($level).'\s*\|/', $header)) {
            return false;
        }

        foreach (['event' => ' \| ([^ |]+) \| ', 'req' => 'req=', 'user' => 'user=', 'trip' => 'trip_id='] as $option => $pattern) {
            $value = (string) $this->option($option);
            if ($value !== '' && ! str_contains($header, $option === 'event' ? ' | '.$value.' | ' : $pattern.$value)) {
                return false;
            }
        }

        return true;
    }

    private function readTailLines(string $path, int $limit): array
    {
        $handle = fopen($path, 'rb');
        if (! $handle) {
            return [];
        }

        fseek($handle, 0, SEEK_END);
        $size = ftell($handle);
        $chunkSize = 8192;
        $remaining = $size;
        $content = '';

        while ($remaining > 0 && substr_count($content, "\n") <= $limit) {
            $readSize = min($chunkSize, $remaining);
            $remaining -= $readSize;
            fseek($handle, $remaining);
            $content = fread($handle, $readSize).$content;
        }

        fclose($handle);
        $lines = preg_split('/\R/', trim($content)) ?: [];

        return array_slice($lines, -$limit);
    }
}
