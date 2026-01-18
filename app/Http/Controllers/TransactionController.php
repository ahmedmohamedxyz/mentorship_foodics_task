<?php

namespace App\Http\Controllers;

use App\Models\Transaction;
use App\Services\PaymentRequestXmlBuilder;
use Illuminate\Http\Request;

class TransactionController extends Controller
{
    public function __construct(private PaymentRequestXmlBuilder $xmlBuilder)
    {
    }

    public function listXml(Request $request)
    {
        $transactions = Transaction::query()
            ->when($request->bank, fn($q) => $q->where('bank', $request->bank))
            ->get();

        $xmlDocuments = [];

        foreach ($transactions as $transaction) {
            $data = [
                'reference' => $transaction->reference,
                'date' => $transaction->transacted_at->format('Y-m-d H:i:sP'),
                'amount' => $transaction->amount,
                'currency' => $transaction->currency,
                'sender_account' => $transaction->metadata['sender_account'] ?? '',
                'receiver_bank_code' => $transaction->metadata['receiver_bank_code'] ?? '',
                'receiver_account' => $transaction->metadata['receiver_account'] ?? '',
                'receiver_name' => $transaction->metadata['receiver_name'] ?? '',
            ];

            if (!empty($transaction->metadata['note'])) {
                $data['notes'] = explode(':', $transaction->metadata['note']);
            }

            if (isset($transaction->metadata['payment_type'])) {
                $data['payment_type'] = $transaction->metadata['payment_type'];
            }

            if (isset($transaction->metadata['charge_details'])) {
                $data['charge_details'] = $transaction->metadata['charge_details'];
            }

            $xmlDocuments[] = $this->xmlBuilder->build($data);
        }

        $combinedXml = '<?xml version="1.0" encoding="utf-8"?>' . "\n";
        $combinedXml .= '<PaymentRequests>' . "\n";

        foreach ($xmlDocuments as $xml) {
            $xml = preg_replace('/<\?xml[^?]+\?>\s*/', '', $xml);
            $combinedXml .= $xml;
        }

        $combinedXml .= '</PaymentRequests>';

        return response($combinedXml, 200)->header('Content-Type', 'application/xml');
    }
}
