<?php

namespace App\Http\Controllers;

use App\Models\{BankTransfer, Customer, Payment};
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class BankTransferController extends Controller
{
    public function index()
    {
        return view('bank-transfers.index', [
            'transfers' => BankTransfer::with(['customer', 'reviewer'])->latest()->paginate(30),
            'customers' => Customer::orderBy('name')->get(),
        ]);
    }

    // Endpoint for the dedicated Android phone. It only records incoming SMS data.
    public function ingest(Request $request)
    {
        $expected = (string) config('app.bank_sms_token', env('BANK_SMS_INGEST_TOKEN', ''));
        // Header/Bearer are preferred, but some Android forwarder versions do
        // not support custom headers, so they may send the token in JSON.
        $provided = (string) ($request->header('X-Bank-SMS-Token')
            ?: $request->bearerToken()
            ?: $request->input('token', $request->input('api_token')));
        abort_if($expected === '' || ! hash_equals($expected, $provided), 401, 'رمز استقبال الحوالات غير صحيح.');

        // Forward SMS sends its own extra fields. Keep only the optional fields
        // understood by this endpoint and parse the SMS text below.
        $data = [];
        foreach (['bank', 'sender_name', 'reference', 'message'] as $field) {
            if (is_string($request->input($field))) {
                $data[$field] = mb_substr($request->input($field), 0, $field === 'message' ? 2000 : 160);
            }
        }
        if ($request->filled('amount') && is_numeric($request->input('amount'))) {
            $data['amount'] = (float) $request->input('amount');
        }
        if ($request->filled('transferred_at') && is_string($request->input('transferred_at'))
            && strtotime($request->input('transferred_at')) !== false) {
            $data['transferred_at'] = $request->input('transferred_at');
        }

        // SMS Forwarder may send the complete SMS under any of these common keys.
        $message = null;
        foreach (['message', 'sms', 'body', 'text', 'content', 'transformedBody', 'originalBody'] as $field) {
            if (is_string($request->input($field))) {
                $message = $request->input($field);
                break;
            }
        }
        $message ??= $this->findSmsText($request->all());
        if (! isset($data['sender_name']) && is_string($request->input('sender'))) {
            $data['sender_name'] = mb_substr($request->input('sender'), 0, 160);
        }
        if (! isset($data['transferred_at']) && is_string($request->input('receivedAt'))
            && strtotime($request->input('receivedAt')) !== false) {
            $data['transferred_at'] = $request->input('receivedAt');
        }
        if ($message === null && trim($request->getContent()) !== '' && ! $request->isJson()) {
            $message = trim($request->getContent());
        }
        if ($message !== null) {
            abort_if(! is_string($message) || mb_strlen($message) > 2000, 422, 'نص الرسالة غير صالح.');
            $data['message'] = $message;

            $parsed = $this->parseBankSms($message);
            if ($parsed['type'] === 'withdrawal') {
                return response()->json([
                    'ok' => true,
                    'ignored' => true,
                    'reason' => 'withdrawal',
                ]);
            }

            if ($parsed['type'] === 'deposit') {
                $data['amount'] ??= $parsed['amount'];
                $data['sender_name'] ??= $parsed['sender_name'];
            }
        }

        if (empty($data['amount']) || (float) $data['amount'] <= 0) {
            return response()->json([
                'ok' => false,
                'error' => 'تعذر استخراج مبلغ الإيداع من الرسالة.',
                'received_message' => $message,
                'received_fields' => array_keys($request->all()),
            ], 422);
        }
        $data['transferred_at'] ??= now();
        $data['fingerprint'] = hash('sha256', implode('|', [
            $data['bank'] ?? '', $data['sender_name'] ?? '', $data['amount'],
            $data['reference'] ?? '', $data['transferred_at'], $data['message'] ?? '',
        ]));

        $transfer = BankTransfer::firstOrCreate(['fingerprint' => $data['fingerprint']], $data);
        return response()->json(['ok' => true, 'id' => $transfer->id, 'status' => $transfer->status], $transfer->wasRecentlyCreated ? 201 : 200);
    }

    private function findSmsText(array $payload): ?string
    {
        foreach ($payload as $value) {
            if (is_array($value)) {
                $found = $this->findSmsText($value);
                if ($found !== null) {
                    return $found;
                }
            } elseif (is_string($value) && preg_match('/(?:أ?ودع|ايدع|إيداع|سحب|سحبت).*[0-9]/u', $value)) {
                return $value;
            }
        }

        return null;
    }

    private function parseBankSms(string $message): array
    {
        $normalized = str_replace(['٬', '،'], ',', $message);

        if (preg_match('/سحب|سحبت|مسحوب/u', $normalized)) {
            return ['type' => 'withdrawal'];
        }

        if (! preg_match('/أ?ودع|ايدع|إيداع/u', $normalized)) {
            return ['type' => 'unknown'];
        }

        // The first currency value is the transaction amount; the later one is the balance.
        if (! preg_match('/([0-9][0-9,]*(?:\.[0-9]+)?)\s*(?:ر\s*\.?\s*ي|ريال)/u', $normalized, $amountMatch)) {
            return ['type' => 'deposit'];
        }

        $amount = (float) str_replace(',', '', $amountMatch[1]);
        $sender = null;
        if (preg_match('/(?:أ?ودع|ايدع|إيداع)\s+(.+?)\s+[0-9]/u', $normalized, $nameMatch)) {
            $sender = trim($nameMatch[1]);
        }

        return ['type' => 'deposit', 'amount' => $amount, 'sender_name' => $sender];
    }

    public function approve(Request $request, BankTransfer $bankTransfer)
    {
        abort_if($bankTransfer->status !== 'pending', 422, 'هذه الحوالة تمت مراجعتها مسبقاً.');
        $data = $request->validate(['customer_id' => 'required|exists:customers,id']);

        DB::transaction(function () use ($bankTransfer, $data) {
            $payment = Payment::create([
                'customer_id' => $data['customer_id'],
                'paid_at' => ($bankTransfer->transferred_at ?: now())->toDateString(),
                'amount' => $bankTransfer->amount,
                'method' => 'تحويل بنكي',
                'note' => trim('حوالة'.($bankTransfer->bank ? ' من '.$bankTransfer->bank : '').($bankTransfer->reference ? ' — المرجع '.$bankTransfer->reference : '').($bankTransfer->sender_name ? ' — '.$bankTransfer->sender_name : '')),
            ]);
            $bankTransfer->update(['status' => 'approved', 'customer_id' => $data['customer_id'], 'payment_id' => $payment->id, 'reviewed_by' => auth()->id(), 'reviewed_at' => now()]);
        });

        return back()->with('ok', 'تم اعتماد الحوالة وتسجيلها كدفعة للعميل.');
    }

    public function reject(Request $request, BankTransfer $bankTransfer)
    {
        abort_if($bankTransfer->status !== 'pending', 422, 'هذه الحوالة تمت مراجعتها مسبقاً.');
        $reason = $request->validate(['rejection_reason' => 'nullable|string|max:255'])['rejection_reason'] ?? null;
        $bankTransfer->update(['status' => 'rejected', 'rejection_reason' => $reason, 'reviewed_by' => auth()->id(), 'reviewed_at' => now()]);
        return back()->with('ok', 'تم رفض الحوالة، ولم تُسجّل أي دفعة.');
    }
}
