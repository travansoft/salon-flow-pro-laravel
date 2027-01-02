<?php

namespace App\Services\Marketing;

use App\Exceptions\MarketingApiException;
use App\Repositories\Contracts\PlatformAnalyticsRepositoryInterface;
use App\Services\Formatter;
use App\Services\Marketing\Clients\AnalyticsClient;
use App\Services\Marketing\Clients\ClarityClient;
use App\Services\Marketing\Clients\SearchConsoleClient;
use App\Services\Marketing\Clients\SheetsClient;
use App\Services\PlatformSettingsService;
use Illuminate\Support\Carbon;
use Throwable;

/**
 * Writes totals only to the results sheet: no salon or customer details.
 */
class MarketingSyncService
{
    public const StatusKey = 'mkt.sync.status';

    private const Headers = [
        'Traffic' => ['date', 'source', 'medium', 'campaign', 'content', 'users', 'sessions', 'engaged sessions', 'average engagement time (seconds)'],
        'Events' => ['date', 'source', 'campaign', 'event name', 'count', 'content'],
        'Search' => ['date', 'query', 'page', 'clicks', 'impressions', 'position'],
        'Clarity' => ['date', 'sessions', 'scroll depth', 'rage clicks', 'dead clicks'],
        'Signups' => ['date', 'source', 'campaign', 'registered', 'verified', 'first bill made', 'paid', 'content'],
        'Posts' => ['date', 'source', 'campaign', 'content', 'link visits', 'registered', 'verified', 'first bill made', 'paid'],
    ];

    private const StatusTab = 'Status';

    private const AnalyticsDays = 3;

    private const SearchDays = 5;

    public function __construct(
        private MarketingSettings $settings,
        private PlatformSettingsService $platformSettings,
        private AnalyticsClient $analytics,
        private SearchConsoleClient $searchConsole,
        private ClarityClient $clarity,
        private SheetsClient $sheets,
        private PlatformAnalyticsRepositoryInterface $platformAnalytics,
        private PostReport $posts,
    ) {}

    /** @return array{ok: bool, message: string} */
    public function run(): array
    {
        $sheetId = $this->settings->value('sheet', 'sheet_id');

        if ($sheetId === null) {
            return ['ok' => false, 'message' => 'The results sheet is switched off or has no Sheet ID.'];
        }

        $open = $this->attempt(function () use ($sheetId): string {
            $this->sheets->ensureTabs($sheetId, [...array_keys(self::Headers), self::StatusTab]);

            return 'Updated';
        });

        $results = [];

        if (! $open['ok']) {
            $results['Sheet'] = $open;
        }

        if ($open['ok']) {
            foreach (array_keys(self::Headers) as $tab) {
                $results[$tab] = $this->attempt(fn (): string => $this->sync($sheetId, $tab));
            }

            $written = $this->attempt(fn (): string => $this->writeStatusTab($sheetId, $results));

            if (! $written['ok']) {
                $results[self::StatusTab] = $written;
            }
        }

        $this->remember($results);

        $failed = array_keys(array_filter($results, fn (array $result): bool => ! $result['ok']));

        return $failed === []
            ? ['ok' => true, 'message' => 'Results sheet updated.']
            : ['ok' => false, 'message' => 'Failed: '.implode(', ', $failed).'.'];
    }

    /** @return array{ok: bool, message: string} */
    public function test(string $target): array
    {
        return $this->attempt(function () use ($target): string {
            $yesterday = $this->day(1);

            if ($target === 'ga4') {
                $this->analytics->report($this->required('ga4', 'property_id', 'Property ID'), $yesterday, $yesterday, ['date'], ['sessions'], 1);

                return 'Google Analytics answered.';
            }

            if ($target === 'search_console') {
                $this->searchConsole->query($this->required('search_console', 'property', 'property name'), $yesterday, $yesterday, 1);

                return 'Search Console answered.';
            }

            if ($target === 'clarity') {
                $this->clarity->lastDay($this->clarityToken());

                return 'Clarity answered.';
            }

            $this->sheets->tabs($this->required('sheet', 'sheet_id', 'Google Sheet ID'));

            return 'The sheet can be opened. The first sync confirms that it can also be edited.';
        });
    }

    /** @return ?array{at: string, results: array<string, array{ok: bool, message: string}>} */
    public function lastRun(): ?array
    {
        return json_decode($this->settings->stored()[self::StatusKey] ?? '', true);
    }

    private function sync(string $sheetId, string $tab): string
    {
        $group = ['Traffic' => 'ga4', 'Events' => 'ga4', 'Search' => 'search_console', 'Clarity' => 'clarity'][$tab] ?? null;

        if ($group !== null && ! $this->settings->enabled($group)) {
            return 'Skipped: switched off';
        }

        match ($tab) {
            'Traffic' => $this->replaceDays($sheetId, $tab, $this->day(self::AnalyticsDays), $this->day(1), $this->trafficRows()),
            'Events' => $this->replaceDays($sheetId, $tab, $this->day(self::AnalyticsDays), $this->day(1), $this->eventRows()),
            'Search' => $this->replaceDays($sheetId, $tab, $this->day(self::SearchDays), $this->day(1), $this->searchRows()),
            'Clarity' => $this->replaceDays($sheetId, $tab, $this->day(1), $this->day(1), $this->clarityRows()),
            'Signups' => $this->overwrite($sheetId, $tab, $this->signupRows()),
            'Posts' => $this->overwrite($sheetId, $tab, $this->postRows()),
        };

        return 'Updated';
    }

    /** @param array<int, array<int, mixed>> $rows */
    private function replaceDays(string $sheetId, string $tab, string $from, string $to, array $rows): void
    {
        $existing = $this->sheets->read($sheetId, $tab);

        $kept = array_filter(array_slice($existing, 1), function (array $row) use ($from, $to): bool {
            $date = (string) ($row[0] ?? '');

            return $date !== '' && ($date < $from || $date > $to);
        });

        $this->write($sheetId, $tab, [...$kept, ...$rows], count($existing));
    }

    /** @param array<int, array<int, mixed>> $rows */
    private function overwrite(string $sheetId, string $tab, array $rows): void
    {
        $this->write($sheetId, $tab, $rows, count($this->sheets->read($sheetId, $tab)));
    }

    /**
     * Written in one call, with blank rows over whatever is left of the old
     * content, so a failure can never leave the tab half empty.
     *
     * @param  array<int, array<int, mixed>>  $rows
     */
    private function write(string $sheetId, string $tab, array $rows, int $previousLength): void
    {
        $header = self::Headers[$tab];
        $width = count($header);

        // The Sheets API drops trailing empty cells when reading, so rows are padded back.
        $rows = array_map(fn (array $row): array => array_pad($row, $width, ''), $rows);

        usort($rows, fn (array $a, array $b): int => $a <=> $b);

        $table = [$header, ...$rows];

        while (count($table) < $previousLength) {
            $table[] = array_fill(0, $width, '');
        }

        $this->sheets->write($sheetId, $tab, $table);
    }

    /** @return array<int, array<int, mixed>> */
    private function trafficRows(): array
    {
        $rows = $this->analytics->report(
            $this->required('ga4', 'property_id', 'Property ID'),
            $this->day(self::AnalyticsDays),
            $this->day(1),
            ['date', 'sessionSource', 'sessionMedium', 'sessionCampaignName', 'sessionManualAdContent'],
            ['activeUsers', 'sessions', 'engagedSessions', 'userEngagementDuration'],
        );

        return array_map(fn (array $row): array => [
            Carbon::createFromFormat('Ymd', $row[0])->toDateString(),
            $row[1], $row[2], $row[3], $row[4],
            (int) $row[5], (int) $row[6], (int) $row[7],
            (int) $row[5] === 0 ? 0 : round((float) $row[8] / (int) $row[5], 1),
        ], $rows);
    }

    /** @return array<int, array<int, mixed>> */
    private function eventRows(): array
    {
        $rows = $this->analytics->report(
            $this->required('ga4', 'property_id', 'Property ID'),
            $this->day(self::AnalyticsDays),
            $this->day(1),
            ['date', 'sessionSource', 'sessionCampaignName', 'eventName', 'sessionManualAdContent'],
            ['eventCount'],
        );

        return array_map(fn (array $row): array => [
            Carbon::createFromFormat('Ymd', $row[0])->toDateString(),
            $row[1], $row[2], $row[3], (int) $row[5], $row[4],
        ], $rows);
    }

    /** @return array<int, array<int, mixed>> */
    private function searchRows(): array
    {
        $rows = $this->searchConsole->query($this->required('search_console', 'property', 'property name'), $this->day(self::SearchDays), $this->day(1));

        return array_map(fn (array $row): array => [
            ...$row['keys'],
            (int) $row['clicks'],
            (int) $row['impressions'],
            round((float) ($row['position'] ?? 0), 1),
        ], $rows);
    }

    /** @return array<int, array<int, mixed>> */
    private function clarityRows(): array
    {
        $totals = $this->clarity->lastDay($this->clarityToken());

        return [[$this->day(1), $totals['sessions'], $totals['scroll_depth'], $totals['rage_clicks'], $totals['dead_clicks']]];
    }

    /** @return array<int, array<int, mixed>> */
    private function signupRows(): array
    {
        $totals = [];

        foreach ($this->platformAnalytics->signupsForExport($this->settings->testSalonIds()) as $salon) {
            $date = $salon->created_at->timezone(MarketingSettings::Timezone)->toDateString();
            $source = $salon->utm_source ?? '(direct)';
            $campaign = $salon->utm_campaign ?? '';
            $content = $salon->utm_content ?? '';
            $key = "{$date}|{$source}|{$campaign}|{$content}";
            $funnel = PostReport::funnel($salon);

            $totals[$key] ??= [$date, $source, $campaign, 0, 0, 0, 0, $content];
            $totals[$key][3] += $funnel['registered'];
            $totals[$key][4] += $funnel['verified'];
            $totals[$key][5] += $funnel['first_bill'];
            $totals[$key][6] += $funnel['paid'];
        }

        return array_values($totals);
    }

    /** @return array<int, array<int, mixed>> */
    private function postRows(): array
    {
        return array_map(fn (array $row): array => array_values($row), $this->posts->rows());
    }

    /** @param array<string, array{ok: bool, message: string}> $results */
    private function writeStatusTab(string $sheetId, array $results): string
    {
        $time = now(MarketingSettings::Timezone)->format('Y-m-d H:i');
        $rows = [['source', 'last run (India time)', 'result']];

        foreach ($results as $source => $result) {
            $rows[] = [$source, $time, $result['ok'] ? $result['message'] : "Error: {$result['message']}"];
        }

        $this->sheets->write($sheetId, self::StatusTab, $rows);

        return 'Updated';
    }

    /**
     * @param  callable(): string  $work
     * @return array{ok: bool, message: string}
     */
    private function attempt(callable $work): array
    {
        try {
            return ['ok' => true, 'message' => $work()];
        } catch (MarketingApiException $exception) {
            return ['ok' => false, 'message' => $exception->getMessage()];
        } catch (Throwable $exception) {
            report($exception);

            return ['ok' => false, 'message' => 'Unexpected error. The server log has the details.'];
        }
    }

    /** @param array<string, array{ok: bool, message: string}> $results */
    private function remember(array $results): void
    {
        $this->platformSettings->setMany([
            self::StatusKey => json_encode(['at' => now(MarketingSettings::Timezone)->format(Formatter::DateTimeFormat), 'results' => $results]),
        ]);
        $this->settings->forget();
    }

    private function required(string $group, string $field, string $label): string
    {
        return $this->settings->saved($group, $field) ?? throw new MarketingApiException("Save the {$label} first.");
    }

    private function clarityToken(): string
    {
        return $this->settings->secret('clarity', 'token') ?? throw new MarketingApiException('Save the Clarity Data Export API token first.');
    }

    private function day(int $daysAgo): string
    {
        return now(MarketingSettings::Timezone)->subDays($daysAgo)->toDateString();
    }
}
