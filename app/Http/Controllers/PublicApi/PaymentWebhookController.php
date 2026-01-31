<?php

namespace App\Http\Controllers\PublicApi;

use App\Http\Controllers\Controller;
use App\Models\Garage;
use App\Models\Payment;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;

class PaymentWebhookController extends Controller
{
    /**
     * Gérer le webhook de FedaPay
     * Cette route doit être accessible publiquement (sans authentification)
     */
    public function handle(Request $request)
    {
        try {
            $data = $request->all();

            Log::info('FedaPay webhook received', $data);

            // Vérifier la signature du webhook (si FedaPay le fournit)
            // $signature = $request->header('X-FedaPay-Signature');
            // if (!$this->verifySignature($data, $signature)) {
            //     return response()->json(['error' => 'Invalid signature'], 401);
            // }

            // Récupérer l'ID de transaction depuis le webhook
            // FedaPay peut envoyer les données dans différents formats
            $paymentIntent = $data['v1/payment_intent'] ?? null;
            $transactionId = null;
            $status = 'pending';

            if ($paymentIntent) {
                // Format avec payment_intent
                $intentableId = $paymentIntent['intentable_id'] ?? null;
                $status = $paymentIntent['status'] ?? 'pending';
                $transactionId = $intentableId;
            } else {
                // Format direct avec transaction
                $transactionId = $data['transaction']['id'] ?? $data['id'] ?? null;
                $status = $data['transaction']['status'] ?? $data['status'] ?? 'pending';
            }

            if (!$transactionId) {
                Log::warning('FedaPay webhook missing transaction ID', $data);
                return response()->json(['error' => 'Transaction ID missing'], 400);
            }

            // Trouver le paiement correspondant
            $payment = Payment::where('fedapay_transaction_id', $transactionId)->first();

            if (!$payment) {
                Log::warning('Payment not found for transaction', ['transaction_id' => $transactionId]);
                return response()->json(['error' => 'Payment not found'], 404);
            }

            // Mettre à jour le statut du paiement
            $payment->update([
                'status' => $this->mapFedaPayStatus($status),
                'fedapay_response' => array_merge($payment->fedapay_response ?? [], $data),
            ]);

            // Si le paiement est réussi, activer l'abonnement
            if ($payment->status === Payment::STATUS_COMPLETED) {
                $this->activateSubscription($payment);
            }

            return response()->json(['success' => true]);
        } catch (\Exception $e) {
            Log::error('FedaPay webhook error', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString(),
            ]);

            return response()->json(['error' => 'Webhook processing failed'], 500);
        }
    }

    /**
     * Mapper le statut FedaPay vers notre statut interne
     */
    private function mapFedaPayStatus(string $fedaPayStatus): string
    {
        $statusMap = [
            'approved' => Payment::STATUS_COMPLETED,
            'completed' => Payment::STATUS_COMPLETED,
            'pending' => Payment::STATUS_PENDING,
            'failed' => Payment::STATUS_FAILED,
            'declined' => Payment::STATUS_FAILED, // Transaction refusée
            'cancelled' => Payment::STATUS_CANCELLED,
            'canceled' => Payment::STATUS_CANCELLED,
        ];

        return $statusMap[strtolower($fedaPayStatus)] ?? Payment::STATUS_PENDING;
    }

    /**
     * Activer l'abonnement après un paiement réussi
     */
    private function activateSubscription(Payment $payment)
    {
        $garage = $payment->garage;

        // Calculer les dates d'abonnement (1 mois à partir de maintenant)
        $startDate = Carbon::now();
        $endDate = Carbon::now()->addMonth();

        // Si le garage a déjà un abonnement actif, prolonger à partir de la date de fin
        if ($garage->subscription_status === 'active' && $garage->subscription_end_date) {
            $startDate = $garage->subscription_end_date;
            $endDate = $garage->subscription_end_date->copy()->addMonth();
        }

        // Mettre à jour le garage
        $garage->update([
            'subscription_tier' => $payment->subscription_tier,
            'subscription_status' => 'active',
            'subscription_start_date' => $startDate,
            'subscription_end_date' => $endDate,
        ]);

        // Mettre à jour le paiement avec les dates
        $payment->update([
            'subscription_start_date' => $startDate,
            'subscription_end_date' => $endDate,
        ]);

        Log::info('Subscription activated', [
            'garage_id' => $garage->id,
            'payment_id' => $payment->id,
            'tier' => $payment->subscription_tier,
        ]);
    }

    /**
     * Vérifier la signature du webhook (à implémenter selon la documentation FedaPay)
     */
    private function verifySignature(array $data, ?string $signature): bool
    {
        // TODO: Implémenter la vérification de signature selon la documentation FedaPay
        // Pour l'instant, on retourne true (à sécuriser en production)
        return true;
    }
}
