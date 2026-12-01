<?php

namespace App\Services;

use App\Models\Application;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use RuntimeException;

class GoogleSheetsExporter
{
    public function isClientCodeRejected(string $clientCode): bool
    {
        $normalizedCode = $this->normalizeLookupValue($clientCode);

        if ($normalizedCode === '') {
            return false;
        }

        [$sheetConfig, $spreadsheetId, $accessToken] = $this->prepareGoogleClient();

        $rejectionSheetName = trim((string) ($sheetConfig['rejection_sheet'] ?? 'Стоп-лист'));
        if ($rejectionSheetName === '') {
            return false;
        }

        $rejectionSheetTitle = $this->resolveSheetTitleByName($accessToken, $spreadsheetId, $rejectionSheetName);
        if ($rejectionSheetTitle === null) {
            return false;
        }

        $uniqueHeader = trim((string) ($sheetConfig['unique_column_header'] ?? 'Client ID'));
        $lookupColumnIndex = $this->findColumnIndexByHeader($accessToken, $spreadsheetId, $rejectionSheetTitle, $uniqueHeader);

        if ($lookupColumnIndex === null) {
            return false;
        }

        return $this->findRowByColumnValue(
            $accessToken,
            $spreadsheetId,
            $rejectionSheetTitle,
            $lookupColumnIndex,
            $normalizedCode,
            $uniqueHeader,
            true
        ) !== null;
    }

    public function appendApplication(Application $application): string
    {
        [$sheetConfig, $spreadsheetId, $accessToken] = $this->prepareGoogleClient();
        $range = trim((string) ($sheetConfig['range'] ?? ''));
        $columns = (array) ($sheetConfig['columns'] ?? []);
        $row = $this->buildRow($application, $columns);
        $sheetTitle = $this->resolveSheetTitle($accessToken, $spreadsheetId, $sheetConfig);

        $uniqueSource = trim((string) ($sheetConfig['unique_column_source'] ?? 'client_code'));
        $uniqueHeader = trim((string) ($sheetConfig['unique_column_header'] ?? 'Client ID'));
        $lookupColumnIndex = $this->findColumnIndexBySource($columns, $uniqueSource);
        $lookupValue = trim((string) data_get($application, $uniqueSource, ''));

        if ($lookupColumnIndex !== null && $lookupValue !== '') {
            $existingRowNumber = $this->findRowByColumnValue(
                $accessToken,
                $spreadsheetId,
                $sheetTitle,
                $lookupColumnIndex,
                $lookupValue,
                $uniqueHeader
            );

            if ($existingRowNumber !== null) {
                $updateRange = $this->buildRowRange($sheetTitle, count($row), $existingRowNumber);
                $updateResponse = $this->updateRow($accessToken, $spreadsheetId, $updateRange, $row);

                if (!$updateResponse->successful()) {
                    throw new RuntimeException('Google Sheets update failed: '.$updateResponse->body());
                }

                return 'updated';
            }
        }

        $primaryColumnIndex = $this->findColumnIndexBySource($columns, 'source_channel') ?? 0;
        $timeColumnIndex = $this->findColumnIndexBySource($columns, 'processed_time');
        $reusableRowNumber = $this->findReusableRow(
            $accessToken,
            $spreadsheetId,
            $sheetTitle,
            count($columns),
            $primaryColumnIndex,
            $timeColumnIndex
        );

        if ($reusableRowNumber !== null) {
            $updateRange = $this->buildRowRange($sheetTitle, count($row), $reusableRowNumber);
            $updateResponse = $this->updateRow($accessToken, $spreadsheetId, $updateRange, $row);

            if (!$updateResponse->successful()) {
                throw new RuntimeException('Google Sheets insert into reusable row failed: '.$updateResponse->body());
            }

            return 'appended';
        }

        if ($range === '') {
            $range = $this->buildRangeFromSheetName($sheetTitle);
        }

        $response = $this->appendRow($accessToken, $spreadsheetId, $range, $row);

        if (!$response->successful() && str_contains((string) $response->body(), 'Unable to parse range')) {
            $resolvedSheetTitle = $this->resolveSheetTitle($accessToken, $spreadsheetId, $sheetConfig);
            $fallbackRange = $this->buildRangeFromSheetName($resolvedSheetTitle);
            $response = $this->appendRow($accessToken, $spreadsheetId, $fallbackRange, $row);
        }

        if (!$response->successful()) {
            throw new RuntimeException('Google Sheets append failed: '.$response->body());
        }

        return 'appended';
    }

    private function updateRow(string $accessToken, string $spreadsheetId, string $range, array $row): Response
    {
        return Http::withToken($accessToken)
            ->put(sprintf('https://sheets.googleapis.com/v4/spreadsheets/%s/values/%s?valueInputOption=USER_ENTERED', $spreadsheetId, rawurlencode($range)), [
                'majorDimension' => 'ROWS',
                'values' => [$row],
            ]);
    }

    private function findRowByColumnValue(
        string $accessToken,
        string $spreadsheetId,
        string $sheetTitle,
        int $columnIndex,
        string $needle,
        string $headerLabel = 'Client ID',
        bool $normalizeValues = false
    ): ?int {
        $columnLetter = $this->columnNumberToLetter($columnIndex + 1);
        $columnRange = sprintf("'%s'!%s:%s", str_replace("'", "''", $sheetTitle), $columnLetter, $columnLetter);

        $response = Http::withToken($accessToken)
            ->get(sprintf('https://sheets.googleapis.com/v4/spreadsheets/%s/values/%s', $spreadsheetId, rawurlencode($columnRange)));

        if (!$response->successful()) {
            throw new RuntimeException('Failed to read Google Sheets lookup column: '.$response->body());
        }

        $values = (array) data_get($response->json(), 'values', []);

        foreach ($values as $index => $row) {
            $cellValue = trim((string) ($row[0] ?? ''));

            if ($index === 0 && mb_strtolower($cellValue) === mb_strtolower($headerLabel)) {
                continue;
            }

            if ($normalizeValues) {
                if ($this->normalizeLookupValue($cellValue) === $needle) {
                    return $index + 1;
                }

                continue;
            }

            if ($cellValue === $needle) {
                return $index + 1;
            }
        }

        return null;
    }

    private function findReusableRow(
        string $accessToken,
        string $spreadsheetId,
        string $sheetTitle,
        int $columnCount,
        int $primaryColumnIndex,
        ?int $timeColumnIndex
    ): ?int {
        $lastColumnLetter = $this->columnNumberToLetter(max($columnCount, 1));
        $safeSheetTitle = str_replace("'", "''", $sheetTitle);
        $range = sprintf("'%s'!A2:%s", $safeSheetTitle, $lastColumnLetter);

        $response = Http::withToken($accessToken)
            ->get(sprintf('https://sheets.googleapis.com/v4/spreadsheets/%s/values/%s', $spreadsheetId, rawurlencode($range)));

        if (!$response->successful()) {
            throw new RuntimeException('Failed to read Google Sheets rows: '.$response->body());
        }

        $rows = (array) data_get($response->json(), 'values', []);

        if ($rows === []) {
            return 2;
        }

        foreach ($rows as $index => $row) {
            $primaryValue = trim((string) ($row[$primaryColumnIndex] ?? ''));

            if ($primaryValue !== '') {
                continue;
            }

            if ($this->isRowEmptyExceptTime($row, $columnCount, $timeColumnIndex)) {
                return $index + 2;
            }
        }

        return null;
    }

    private function isRowEmptyExceptTime(array $row, int $columnCount, ?int $timeColumnIndex): bool
    {
        for ($columnIndex = 0; $columnIndex < $columnCount; $columnIndex++) {
            if ($timeColumnIndex !== null && $columnIndex === $timeColumnIndex) {
                continue;
            }

            $cellValue = trim((string) ($row[$columnIndex] ?? ''));
            if ($cellValue !== '') {
                return false;
            }
        }

        return true;
    }

    private function buildRowRange(string $sheetTitle, int $columnCount, int $rowNumber): string
    {
        $lastColumnLetter = $this->columnNumberToLetter(max($columnCount, 1));
        $safeSheetName = str_replace("'", "''", trim($sheetTitle));

        return sprintf("'%s'!A%d:%s%d", $safeSheetName === '' ? 'Sheet1' : $safeSheetName, $rowNumber, $lastColumnLetter, $rowNumber);
    }

    private function findColumnIndexBySource(array $columns, string $source): ?int
    {
        foreach ($columns as $index => $column) {
            if (($column['source'] ?? null) === $source) {
                return $index;
            }
        }

        return null;
    }

    private function columnNumberToLetter(int $columnNumber): string
    {
        $letters = '';

        while ($columnNumber > 0) {
            $remainder = ($columnNumber - 1) % 26;
            $letters = chr(65 + $remainder).$letters;
            $columnNumber = intdiv($columnNumber - 1, 26);
        }

        return $letters;
    }

    private function appendRow(string $accessToken, string $spreadsheetId, string $range, array $row): Response
    {
        return Http::withToken($accessToken)
            ->post(sprintf('https://sheets.googleapis.com/v4/spreadsheets/%s/values/%s:append?valueInputOption=USER_ENTERED&insertDataOption=INSERT_ROWS', $spreadsheetId, rawurlencode($range)), [
                'majorDimension' => 'ROWS',
                'values' => [$row],
            ]);
    }

    private function buildRangeFromSheetName(string $sheetName): string
    {
        $safeSheetName = str_replace("'", "''", trim($sheetName));

        return sprintf("'%s'!A1", $safeSheetName === '' ? 'Sheet1' : $safeSheetName);
    }

    private function resolveSheetTitle(string $accessToken, string $spreadsheetId, array $sheetConfig): string
    {
        $response = Http::withToken($accessToken)->get(
            sprintf('https://sheets.googleapis.com/v4/spreadsheets/%s?fields=sheets(properties(sheetId,title))', $spreadsheetId)
        );

        if (!$response->successful()) {
            throw new RuntimeException('Failed to read spreadsheet metadata: '.$response->body());
        }

        $sheets = (array) data_get($response->json(), 'sheets', []);

        if ($sheets === []) {
            throw new RuntimeException('No sheets were found in the spreadsheet.');
        }

        $configuredGid = $sheetConfig['sheet_gid'] ?? null;
        if ($configuredGid !== null && $configuredGid !== '') {
            foreach ($sheets as $sheet) {
                $sheetId = data_get($sheet, 'properties.sheetId');
                if ((string) $sheetId === (string) $configuredGid) {
                    return (string) data_get($sheet, 'properties.title');
                }
            }
        }

        $configuredSheetName = trim((string) ($sheetConfig['sheet'] ?? ''));
        if ($configuredSheetName !== '') {
            foreach ($sheets as $sheet) {
                $title = (string) data_get($sheet, 'properties.title');
                if ($title === $configuredSheetName) {
                    return $title;
                }
            }
        }

        return (string) data_get($sheets[0], 'properties.title', 'Sheet1');
    }

    private function resolveSheetTitleByName(string $accessToken, string $spreadsheetId, string $sheetName): ?string
    {
        $response = Http::withToken($accessToken)->get(
            sprintf('https://sheets.googleapis.com/v4/spreadsheets/%s?fields=sheets(properties(title))', $spreadsheetId)
        );

        if (!$response->successful()) {
            throw new RuntimeException('Failed to read spreadsheet metadata: '.$response->body());
        }

        $sheets = (array) data_get($response->json(), 'sheets', []);

        foreach ($sheets as $sheet) {
            $title = trim((string) data_get($sheet, 'properties.title', ''));

            if ($title === $sheetName) {
                return $title;
            }
        }

        return null;
    }

    private function findColumnIndexByHeader(string $accessToken, string $spreadsheetId, string $sheetTitle, string $header): ?int
    {
        if ($header === '') {
            return null;
        }

        $safeSheetTitle = str_replace("'", "''", $sheetTitle);
        $range = sprintf("'%s'!1:1", $safeSheetTitle);

        $response = Http::withToken($accessToken)
            ->get(sprintf('https://sheets.googleapis.com/v4/spreadsheets/%s/values/%s', $spreadsheetId, rawurlencode($range)));

        if (!$response->successful()) {
            throw new RuntimeException('Failed to read Google Sheets header row: '.$response->body());
        }

        $headerRow = (array) data_get($response->json(), 'values.0', []);

        foreach ($headerRow as $index => $value) {
            if (mb_strtolower(trim((string) $value)) === mb_strtolower($header)) {
                return $index;
            }
        }

        return null;
    }

    private function normalizeLookupValue(string $value): string
    {
        return preg_replace('/\s+/', '', trim($value));
    }

    private function prepareGoogleClient(): array
    {
        $sheetConfig = config('google_sheets');

        $credentialsPath = $sheetConfig['credentials_path'] ?? null;
        $spreadsheetId = (string) ($sheetConfig['spreadsheet_id'] ?? '');

        if (!$credentialsPath || $spreadsheetId === '') {
            throw new RuntimeException('Google Sheets config is incomplete.');
        }

        $absoluteCredentialsPath = base_path($credentialsPath);

        if (!is_file($absoluteCredentialsPath)) {
            throw new RuntimeException('Google credentials file was not found.');
        }

        $credentials = json_decode((string) file_get_contents($absoluteCredentialsPath), true);

        if (!is_array($credentials) || empty($credentials['client_email']) || empty($credentials['private_key']) || empty($credentials['token_uri'])) {
            throw new RuntimeException('Google credentials are invalid.');
        }

        $accessToken = $this->fetchAccessToken($credentials['client_email'], $credentials['private_key'], $credentials['token_uri']);

        return [$sheetConfig, $spreadsheetId, $accessToken];
    }

    private function fetchAccessToken(string $clientEmail, string $privateKey, string $tokenUri): string
    {
        $now = time();
        $header = ['alg' => 'RS256', 'typ' => 'JWT'];
        $payload = [
            'iss' => $clientEmail,
            'scope' => 'https://www.googleapis.com/auth/spreadsheets',
            'aud' => $tokenUri,
            'exp' => $now + 3600,
            'iat' => $now,
        ];

        $encodedHeader = $this->base64UrlEncode(json_encode($header, JSON_UNESCAPED_SLASHES));
        $encodedPayload = $this->base64UrlEncode(json_encode($payload, JSON_UNESCAPED_SLASHES));
        $unsignedToken = $encodedHeader.'.'.$encodedPayload;

        $signature = '';
        $signed = openssl_sign($unsignedToken, $signature, $privateKey, OPENSSL_ALGO_SHA256);

        if (!$signed) {
            throw new RuntimeException('Failed to sign Google JWT.');
        }

        $assertion = $unsignedToken.'.'.$this->base64UrlEncode($signature);

        $response = Http::asForm()->post($tokenUri, [
            'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
            'assertion' => $assertion,
        ]);

        if (!$response->successful() || empty($response['access_token'])) {
            throw new RuntimeException('Failed to fetch Google access token.');
        }

        return (string) $response['access_token'];
    }

    private function buildRow(Application $application, array $columns): array
    {
        $row = [];

        foreach ($columns as $column) {
            $source = $column['source'] ?? null;

            if (!$source) {
                $row[] = (string) ($column['default'] ?? '');
                continue;
            }

            $value = data_get($application, $source);
            $row[] = $value === null ? '' : (string) $value;
        }

        return $row;
    }

    private function base64UrlEncode(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
