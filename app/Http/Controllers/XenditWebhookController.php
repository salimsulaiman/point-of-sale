<?php

namespace App\Http\Controllers;

use App\Models\Order;
use App\Models\Table;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class XenditWebhookController extends Controller
{
    /**
     * Handle Xendit callback notifications.
     */
    public function handleCallback(Request $request)
    {
        Log::info('Xendit callback received', [
            'headers' => $request->headers->all(),
            'body' => $request->all()
        ]);

        $callbackToken = $request->header('x-callback-token');
        $configuredToken = config('services.xendit.webhook_token');

        // Only enforce token verification if one is configured
        if (!empty($configuredToken) && $callbackToken !== $configuredToken) {
            Log::warning('Xendit webhook unauthorized token mismatch', [
                'received' => $callbackToken
            ]);
            return response()->json([
                'message' => 'Unauthorized callback token'
            ], 401);
        }

        $body = $request->all();
        $referenceId = null;
        $status = null;

        // Xendit QRIS payment callback payload resolution
        if (isset($body['event']) && $body['event'] === 'qr.payment') {
            $referenceId = $body['data']['qr_code']['reference_id'] ?? null;
            $status = $body['data']['status'] ?? null;
        } else {
            // Fallback for invoices or direct payloads
            $referenceId = $body['reference_id'] ?? $body['external_id'] ?? null;
            $status = $body['status'] ?? null;
        }

        if (!$referenceId) {
            Log::error('Xendit webhook: reference_id could not be determined', $body);
            return response()->json([
                'message' => 'Reference ID not found in payload.'
            ], 400);
        }

        // We check for successful payment status: 'COMPLETED' or 'PAID' or 'SUCCESS'
        $isPaid = in_array(strtoupper($status), ['COMPLETED', 'PAID', 'SUCCESSFUL', 'SUCCESS']);

        if (!$isPaid) {
            Log::info("Xendit webhook: status is '{$status}', not updating order.");
            return response()->json([
                'message' => 'Callback processed without status update.'
            ]);
        }

        $order = Order::where('order_reference', $referenceId)->first();

        if (!$order) {
            Log::error("Xendit webhook: Order not found with reference '{$referenceId}'");
            return response()->json([
                'message' => 'Order not found.'
            ], 404);
        }

        if ($order->payment_status === 'paid') {
            Log::info("Xendit webhook: Order '{$referenceId}' is already marked as paid.");
            return response()->json([
                'message' => 'Order already processed.'
            ]);
        }

        // Update order status
        $order->update([
            'payment_status' => 'paid'
        ]);

        Log::info("Xendit webhook: Order '{$referenceId}' successfully paid via QRIS.");

        // Occupy table if it's a dine-in order
        if ($order->order_type === 'dine_in' && !empty($order->table_id)) {
            Table::where('id', $order->table_id)->update(['status' => 'occupied']);
            Log::info("Xendit webhook: Table ID {$order->table_id} status updated to occupied.");
        }

        return response()->json([
            'message' => 'Callback processed successfully.'
        ]);
    }
}
