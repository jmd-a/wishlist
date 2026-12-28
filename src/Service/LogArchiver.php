<?php

declare(strict_types=1);

namespace App\Service;

use App\Exception\LogBackupFailed;
use DateTimeImmutable;
use DateTimeZone;
use Psr\Clock\ClockInterface;
use Symfony\Component\DependencyInjection\Attribute\Autowire;
use Symfony\Component\DependencyInjection\Attribute\Target;
use Symfony\Contracts\HttpClient\Exception\ExceptionInterface;
use Symfony\Contracts\HttpClient\HttpClientInterface;
use ZipArchive;

/**
 * Copies one calendar month of container logs from Loki into a zip archive, one file per service.
 */
final readonly class LogArchiver
{
    private const int KEPT_MONTHS = 12;

    public function __construct(
        #[Target('loki.client')]
        private HttpClientInterface $lokiClient,
        private ClockInterface $clock,
        #[Autowire('%kernel.project_dir%/var/backups/logs')]
        private string $directory,
        private int $pageSize = 5000,
    ) {
    }

    /** @return string|null path of the archive, null when the month has no logs */
    public function archivePreviousMonth(): ?string
    {
        $currentMonth = $this->clock->now()
            ->setTimezone(new DateTimeZone('UTC'))
            ->modify('first day of this month midnight');
        $month = $currentMonth->modify('-1 month');

        $files = [];
        try {
            // Day by day: Loki limits the time range of a single query
            for ($day = $month; $day < $currentMonth; $day = $day->modify('+1 day')) {
                $this->appendDay($day, $files);
            }

            $path = [] === $files ? null : $this->compress($files, $month->format('Y-m'));
        } catch (ExceptionInterface $exception) {
            throw new LogBackupFailed('Could not read logs from Loki.', previous: $exception);
        } finally {
            array_map(unlink(...), $files);
        }

        $this->deleteArchivesBefore($month->modify(\sprintf('-%d months', self::KEPT_MONTHS - 1)));

        return $path;
    }

    /** @param array<string, string> $files temporary file per service */
    private function appendDay(DateTimeImmutable $day, array &$files): void
    {
        $start = $day->getTimestamp() * 1_000_000_000;
        $end = $day->modify('+1 day')->getTimestamp() * 1_000_000_000;

        foreach ($this->findServices($start, $end) as $service) {
            $files[$service] ??= (string) tempnam(sys_get_temp_dir(), 'logs-');
            $this->appendService($service, $start, $end, $files[$service]);
        }
    }

    /** @return list<string> */
    private function findServices(int $start, int $end): array
    {
        /** @var array{data?: list<string>} $response */
        $response = $this->lokiClient->request('GET', '/loki/api/v1/label/service/values', [
            'query' => ['start' => $start, 'end' => $end],
        ])->toArray();

        return $response['data'] ?? [];
    }

    private function appendService(string $service, int $start, int $end, string $file): void
    {
        do {
            /** @var array{data: array{result: list<array{values: list<array{string, string}>}>}} $response */
            $response = $this->lokiClient->request('GET', '/loki/api/v1/query_range', [
                'query' => [
                    'query' => \sprintf('{service="%s"}', $service),
                    'start' => $start,
                    'end' => $end,
                    'limit' => $this->pageSize,
                    'direction' => 'forward',
                ],
            ])->toArray();

            // Loki groups entries by label set, so they have to be merged back by time
            $entries = array_merge([], ...array_column($response['data']['result'], 'values'));
            if ([] === $entries) {
                return;
            }
            usort($entries, static fn (array $first, array $second): int => (int) $first[0] <=> (int) $second[0]);

            file_put_contents($file, implode("\n", array_column($entries, 1))."\n", \FILE_APPEND);
            $start = (int) $entries[array_key_last($entries)][0] + 1;
        } while (\count($entries) === $this->pageSize);
    }

    /** @param array<string, string> $files */
    private function compress(array $files, string $month): string
    {
        if (!is_dir($this->directory) && !mkdir($this->directory, recursive: true)) {
            throw new LogBackupFailed(\sprintf('Could not create "%s".', $this->directory));
        }

        $path = \sprintf('%s/logs-%s.zip', $this->directory, $month);
        $archive = new ZipArchive();
        if (true !== $archive->open($path, ZipArchive::CREATE | ZipArchive::OVERWRITE)) {
            throw new LogBackupFailed(\sprintf('Could not create "%s".', $path));
        }
        foreach ($files as $service => $file) {
            $archive->addFile($file, $service.'.log');
        }
        if (!$archive->close()) {
            throw new LogBackupFailed(\sprintf('Could not write "%s".', $path));
        }

        return $path;
    }

    private function deleteArchivesBefore(DateTimeImmutable $oldestKeptMonth): void
    {
        $oldestKeptName = \sprintf('logs-%s.zip', $oldestKeptMonth->format('Y-m'));

        foreach (glob($this->directory.'/logs-*.zip') ?: [] as $path) {
            if (basename($path) < $oldestKeptName) {
                unlink($path);
            }
        }
    }
}
