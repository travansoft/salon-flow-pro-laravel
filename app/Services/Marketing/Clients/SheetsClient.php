<?php

namespace App\Services\Marketing\Clients;

/** @see https://developers.google.com/sheets/api/reference/rest/v4/spreadsheets.values */
class SheetsClient
{
    private const Base = 'https://sheets.googleapis.com/v4/spreadsheets/';

    public function __construct(private GoogleApi $google) {}

    /** @return array<int, string> */
    public function tabs(string $sheetId): array
    {
        $sheet = $this->google->send('GET', self::Base."{$sheetId}?fields=sheets.properties.title", GoogleApi::SheetsScope);

        return array_column(array_column($sheet['sheets'] ?? [], 'properties'), 'title');
    }

    /** @param array<int, string> $titles */
    public function ensureTabs(string $sheetId, array $titles): void
    {
        $missing = array_values(array_diff($titles, $this->tabs($sheetId)));

        if ($missing === []) {
            return;
        }

        $this->google->send('POST', self::Base."{$sheetId}:batchUpdate", GoogleApi::SheetsScope, [
            'requests' => array_map(fn (string $title): array => ['addSheet' => ['properties' => ['title' => $title]]], $missing),
        ]);
    }

    /** @return array<int, array<int, mixed>> */
    public function read(string $sheetId, string $tab): array
    {
        return $this->google->send('GET', self::Base."{$sheetId}/values/".rawurlencode($tab).'?valueRenderOption=UNFORMATTED_VALUE', GoogleApi::SheetsScope)['values'] ?? [];
    }

    /**
     * RAW stores text as typed, so a campaign name can never run as a formula.
     *
     * @param  array<int, array<int, mixed>>  $rows
     */
    public function write(string $sheetId, string $tab, array $rows): void
    {
        $this->google->send('PUT', self::Base."{$sheetId}/values/".rawurlencode("{$tab}!A1").'?valueInputOption=RAW', GoogleApi::SheetsScope, ['values' => $rows]);
    }
}
