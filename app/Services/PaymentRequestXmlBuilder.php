<?php

namespace App\Services;

class PaymentRequestXmlBuilder
{
    public function build(array $data): string
    {
        $doc = new \DOMDocument('1.0', 'utf-8');
        $doc->formatOutput = true;

        $root = $doc->createElement('PaymentRequestMessage');
        $doc->appendChild($root);

        $transferInfo = $doc->createElement('TransferInfo');
        $root->appendChild($transferInfo);

        $this->appendTextElement($doc, $transferInfo, 'Reference', $data['reference']);
        $this->appendTextElement($doc, $transferInfo, 'Date', $data['date']);
        $this->appendTextElement($doc, $transferInfo, 'Amount', (string) $data['amount']);
        $this->appendTextElement($doc, $transferInfo, 'Currency', $data['currency'] ?? 'SAR');

        $senderInfo = $doc->createElement('SenderInfo');
        $root->appendChild($senderInfo);
        $this->appendTextElement($doc, $senderInfo, 'AccountNumber', $data['sender_account']);

        $receiverInfo = $doc->createElement('ReceiverInfo');
        $root->appendChild($receiverInfo);
        $this->appendTextElement($doc, $receiverInfo, 'BankCode', $data['receiver_bank_code']);
        $this->appendTextElement($doc, $receiverInfo, 'AccountNumber', $data['receiver_account']);
        $this->appendTextElement($doc, $receiverInfo, 'BeneficiaryName', $data['receiver_name']);

        $notes = $data['notes'] ?? [];
        if (!empty($notes)) {
            $notesElement = $doc->createElement('Notes');
            foreach ($notes as $note) {
                $this->appendTextElement($doc, $notesElement, 'Note', $note);
            }
            $root->appendChild($notesElement);
        }

        if (isset($data['payment_type']) && (string) $data['payment_type'] !== '99') {
            $this->appendTextElement($doc, $root, 'PaymentType', (string) $data['payment_type']);
        }

        if (isset($data['charge_details']) && strtoupper($data['charge_details']) !== 'SHA') {
            $this->appendTextElement($doc, $root, 'ChargeDetails', strtoupper($data['charge_details']));
        }

        return $doc->saveXML();
    }

    private function appendTextElement(\DOMDocument $doc, \DOMElement $parent, string $name, string $value): void
    {
        $element = $doc->createElement($name);
        $element->appendChild($doc->createTextNode($value));
        $parent->appendChild($element);
    }
}
