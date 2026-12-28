<?php

declare(strict_types=1);

namespace App\Tests\Unit\Service;

use App\Exception\LogBackupFailed;
use App\Service\LogArchiver;
use PHPUnit\Framework\TestCase;
use Symfony\Component\Clock\MockClock;
use Symfony\Component\HttpClient\MockHttpClient;
use Symfony\Component\HttpClient\Response\JsonMockResponse;
use Symfony\Component\HttpClient\Response\MockResponse;
use ZipArchive;

final class LogArchiverTest extends TestCase
{
    private string $directory;

    protected function setUp(): void
    {
        $this->directory = sys_get_temp_dir().'/log-archiver-'.bin2hex(random_bytes(6));
        mkdir($this->directory);
    }

    protected function tearDown(): void
    {
        array_map(unlink(...), glob($this->directory.'/*') ?: []);
        rmdir($this->directory);
    }

    public function testArchivesPreviousMonthWithOneFilePerService(): void
    {
        $archiver = $this->createArchiver([
            'php' => [['2026-11-01 00:00:00', 'first php line'], ['2026-11-30 23:59:59', 'last php line']],
            'nginx' => [['2026-11-15 12:00:00', 'nginx line']],
        ]);

        $path = $archiver->archivePreviousMonth();

        self::assertSame($this->directory.'/logs-2026-11.zip', $path);
        self::assertSame("first php line\nlast php line\n", $this->readFromArchive($path, 'php.log'));
        self::assertSame("nginx line\n", $this->readFromArchive($path, 'nginx.log'));
    }

    public function testLeavesOtherMonthsOut(): void
    {
        $archiver = $this->createArchiver([
            'php' => [
                ['2026-10-31 23:59:59', 'october'],
                ['2026-11-10 00:00:00', 'november'],
                ['2026-12-01 00:00:00', 'december'],
            ],
        ]);

        $path = $archiver->archivePreviousMonth();

        self::assertSame("november\n", $this->readFromArchive($path, 'php.log'));
    }

    public function testReadsAllPagesOfAService(): void
    {
        $archiver = $this->createArchiver([
            'php' => [
                ['2026-11-10 00:00:01', 'one'],
                ['2026-11-10 00:00:02', 'two'],
                ['2026-11-10 00:00:03', 'three'],
            ],
        ], pageSize: 2);

        $path = $archiver->archivePreviousMonth();

        self::assertSame("one\ntwo\nthree\n", $this->readFromArchive($path, 'php.log'));
    }

    public function testCreatesNoArchiveWhenThereAreNoLogs(): void
    {
        $archiver = $this->createArchiver([]);

        $path = $archiver->archivePreviousMonth();

        self::assertNull($path);
        self::assertSame([], glob($this->directory.'/*'));
    }

    public function testLeavesNoArchiveWhenLokiFails(): void
    {
        $lokiClient = new MockHttpClient(new MockResponse('', ['http_code' => 500]), 'http://loki');
        $archiver = new LogArchiver($lokiClient, new MockClock('2026-12-01 00:00:00 UTC'), $this->directory);

        try {
            $archiver->archivePreviousMonth();
            self::fail('Expected the backup to fail.');
        } catch (LogBackupFailed) {
            self::assertSame([], glob($this->directory.'/*'));
        }
    }

    public function testDeletesArchivesOlderThanTwelveMonths(): void
    {
        touch($this->directory.'/logs-2025-11.zip');
        touch($this->directory.'/logs-2025-12.zip');
        $archiver = $this->createArchiver(['php' => [['2026-11-10 00:00:00', 'line']]]);

        $archiver->archivePreviousMonth();

        self::assertFileDoesNotExist($this->directory.'/logs-2025-11.zip');
        self::assertFileExists($this->directory.'/logs-2025-12.zip');
    }

    /** @param array<string, list<array{string, string}>> $logs */
    private function createArchiver(array $logs, int $pageSize = 5000): LogArchiver
    {
        $loki = static function (string $method, string $url) use ($logs): JsonMockResponse {
            parse_str((string) parse_url($url, \PHP_URL_QUERY), $query);
            $start = (int) $query['start'];
            $end = (int) $query['end'];
            $isInRange = static function (array $entry) use ($start, $end): bool {
                $timestamp = strtotime($entry[0].' UTC') * 1_000_000_000;

                return $timestamp >= $start && $timestamp < $end;
            };

            if (str_contains($url, '/label/service/values')) {
                $services = array_keys(array_filter($logs, static fn (array $entries): bool => [] !== array_filter($entries, $isInRange)));

                return new JsonMockResponse(['status' => 'success', 'data' => $services]);
            }

            self::assertIsString($query['query']);
            self::assertSame(1, preg_match('/service="([^"]+)"/', $query['query'], $matches));
            $service = $matches[1] ?? '';
            $entries = \array_slice(array_values(array_filter($logs[$service], $isInRange)), 0, (int) $query['limit']);
            $values = array_map(
                static fn (array $entry): array => [(string) (strtotime($entry[0].' UTC') * 1_000_000_000), $entry[1]],
                $entries,
            );

            return new JsonMockResponse(['status' => 'success', 'data' => ['result' => [['values' => $values]]]]);
        };

        return new LogArchiver(
            new MockHttpClient($loki, 'http://loki'),
            new MockClock('2026-12-01 00:00:00 UTC'),
            $this->directory,
            $pageSize,
        );
    }

    private function readFromArchive(?string $path, string $file): string
    {
        self::assertNotNull($path);
        $archive = new ZipArchive();
        self::assertTrue($archive->open($path));
        $contents = $archive->getFromName($file);
        $archive->close();
        self::assertIsString($contents);

        return $contents;
    }
}
