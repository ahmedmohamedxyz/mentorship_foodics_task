<?php

namespace App\Services;

use App\Models\User;

class BankWebhookParser
{
    public function parse(string $bank, string $payload): array
    {
        $lines = preg_split('/\r?\n/', trim($payload));
        $transactions = [];

        foreach ($lines as $line) {
            $line = trim($line);
            if ($line === '') {
                continue;
            }

            if (strtolower($bank) === 'foodics') {
                $transactions[] = $this->parseFoodicsLine($line);
            } elseif (strtolower($bank) === 'acme') {
                $transactions[] = $this->parseAcmeLine($line);
            }
        }
        return $transactions;
    }

    private function parseFoodicsLine(string $line): array
    {
        // Format: 20250615156,50#202506159000001#note/debt payment march/internal_reference/A462JE81
        [$date, $amountReference] = explode(',', $line);

        $year = substr($date, 0, 4);
        $month = substr($date, 4, 2);
        $day = substr($date, 6, 2);
        $hour = substr($date, 8, 2);
        $minute = substr($date, 10);

        $date = \Carbon\Carbon::create($year, $month, $day, $hour, $minute)->timestamp;

        [$amount,$reference,$note ]= explode('#', $amountReference);

        $metadata = [];
        $noteArray = explode('/', $note);
        if (count($noteArray) > 1) {
            $metadata[$noteArray[0]] = implode(':', array_slice($noteArray, 1));
        }

        return [
            'bank' => 'foodics',
            'reference' => $reference,
            'amount' => $amount,
            'currency' => 'SAR',
            'transacted_at' => $date,
            'metadata' => $metadata,
        ];
    }

    private function parseAcmeLine(string $line): array
    {
        // Format: A156,50//202506159000001//20250615
        [$amount, $reference,$date] = explode('//', $line);

        $amount = str_replace(',', '.', $amount);
        $year = substr($date, 0, 4);
        $month = substr($date, 4, 2);
        $day = substr($date, 6, 2);

        $date = \Carbon\Carbon::create($year, $month, $day,'00','00')->timestamp;

        return [
            'bank' => 'acme',
            'reference' => $reference,
            'amount' => $amount,
            'currency' => 'SAR',
            'transacted_at' => $date,
            'metadata' => [],
        ];
    }
}
