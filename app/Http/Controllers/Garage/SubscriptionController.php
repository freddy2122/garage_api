<?php

namespace App\Http\Controllers\Garage;

use App\Http\Controllers\Controller;
use App\Models\Garage;
use App\Models\Payment;
use FedaPay\FedaPay;
use FedaPay\Transaction;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

class SubscriptionController extends Controller
{
    // Montants des abonnements en FCFA par type
    const SUBSCRIPTION_PRICES = [
        'garage' => [
            'standard' => 15000,
            'premium' => 30000,
        ],
        'moto' => [
            'standard' => 10000,
            'premium' => 20000,
        ],
        'vulcanisateur' => [
            'standard' => 10000,
            'premium' => 20000,
        ],
    ];

    /**
     * Obtenir les informations sur les abonnements disponibles
     */
    public function plans(Request $request)
    {
        $garage = $request->user()->garage;
        $type = $garage->type ?? 'garage';
        
        $prices = self::SUBSCRIPTION_PRICES[$type] ?? self::SUBSCRIPTION_PRICES['garage'];
        
        return response()->json([
            'type' => $type,
            'plans' => [
                'standard' => [
                    'name' => 'Standard',
                    'price' => $prices['standard'],
                    'price_formatted' => number_format($prices['standard'], 0, ',', ' ') . ' FCFA',
                    'period' => 'mois',
                ],
                'premium' => [
                    'name' => 'Premium',
                    'price' => $prices['premium'],
                    'price_formatted' => number_format($prices['premium'], 0, ',', ' ') . ' FCFA',
                    'period' => 'mois',
                ],
            ],
        ]);
    }

    /**
     * Obtenir le statut de l'abonnement actuel du garage
     */
    public function status(Request $request)
    {
        $garage = $request->user()->garage;

        return response()->json([
            'subscription_tier' => $garage->subscription_tier,
            'subscription_status' => $garage->subscription_status,
            'subscription_start_date' => $garage->subscription_start_date,
            'subscription_end_date' => $garage->subscription_end_date,
            'is_active' => $this->isSubscriptionActive($garage),
        ]);
    }

    /**
     * Initier un paiement d'abonnement
     */
    public function initiatePayment(Request $request)
    {
        $validated = $request->validate([
            'subscription_tier' => ['required', 'in:standard,premium'],
        ]);

        $garage = $request->user()->garage;

        // Vérifier que le garage est approuvé
        if ($garage->status !== 'approved') {
            $statusMessage = match($garage->status) {
                'pending' => 'Votre compte garage est en attente de validation. Veuillez attendre l\'approbation de l\'administrateur.',
                'rejected' => 'Votre compte garage a été rejeté. Veuillez contacter l\'administrateur.',
                default => 'Votre compte garage doit être approuvé avant de souscrire à un abonnement.',
            };
            
            return response()->json([
                'message' => $statusMessage,
            ], 403);
        }

        $tier = $validated['subscription_tier'];
        $type = $garage->type ?? 'garage';
        $prices = self::SUBSCRIPTION_PRICES[$type] ?? self::SUBSCRIPTION_PRICES['garage'];
        $amount = $prices[$tier];

        // Initialiser FedaPay
        // Utiliser FEDAPAY_SECRET_KEY pour les opérations serveur, sinon FEDAPAY_API_KEY en fallback
        $apiKey = env('FEDAPAY_SECRET_KEY') ?: env('FEDAPAY_API_KEY');
        $environment = env('FEDAPAY_ENVIRONMENT', 'sandbox'); // 'sandbox' or 'live'

        if (!$apiKey) {
            Log::error('FedaPay API key not configured. Please set FEDAPAY_SECRET_KEY or FEDAPAY_API_KEY in .env');
            return response()->json([
                'message' => 'Configuration de paiement manquante. Veuillez contacter le support.',
            ], 500);
        }

        try {
            FedaPay::setApiKey($apiKey);
            FedaPay::setEnvironment($environment);

            // Créer une transaction FedaPay
            // Note: FedaPay nécessite le paramètre currency avec le code ISO de la devise
            $transaction = Transaction::create([
                'description' => "Abonnement {$tier} - {$garage->raison_sociale}",
                'amount' => $amount,
                'currency' => [
                    'iso' => 'XOF', // Franc CFA pour l'Afrique de l'Ouest (Bénin, Togo, Côte d'Ivoire, etc.)
                ],
                'callback_url' => url('/api/payment/webhook'),
                'customer' => [
                    'firstname' => $garage->raison_sociale,
                    'lastname' => '',
                    'email' => $garage->email,
                    'phone_number' => [
                        'number' => $this->formatPhoneNumber($garage->telephone),
                        'country' => $this->getCountryCode($garage->pays),
                    ],
                ],
            ]);

            // Créer un enregistrement de paiement dans la base de données
            $payment = Payment::create([
                'garage_id' => $garage->id,
                'subscription_tier' => $tier,
                'amount' => $amount,
                'status' => Payment::STATUS_PENDING,
                'fedapay_transaction_id' => $transaction->id ?? null,
                'fedapay_payment_token' => $transaction->token ?? null,
                'fedapay_response' => $transaction->__toArray(true) ?? [],
            ]);

            // Générer le token de paiement pour obtenir l'URL de redirection
            $tokenData = $transaction->generateToken();
            
            // Obtenir l'URL de paiement
            $paymentUrl = $tokenData->url ?? $tokenData->redirect_url ?? null;
            
            // Mettre à jour le token dans la base de données si disponible
            if (isset($tokenData->token)) {
                $payment->update([
                    'fedapay_payment_token' => $tokenData->token,
                ]);
            }

            if (!$paymentUrl) {
                Log::error('FedaPay payment URL not found', [
                    'transaction_id' => $transaction->id,
                    'token_data' => $tokenData->__toArray(true) ?? [],
                ]);
                return response()->json([
                    'message' => 'Erreur lors de la génération de l\'URL de paiement. Veuillez réessayer.',
                ], 500);
            }

            return response()->json([
                'message' => 'Paiement initié avec succès',
                'payment_id' => $payment->id,
                'transaction_token' => $tokenData->token ?? $transaction->token ?? null,
                'payment_url' => $paymentUrl,
            ]);
        } catch (\Exception $e) {
            Log::error('FedaPay transaction creation failed', [
                'error' => $e->getMessage(),
                'garage_id' => $garage->id,
            ]);

            return response()->json([
                'message' => 'Erreur lors de l\'initiation du paiement. Veuillez réessayer.',
                'error' => config('app.debug') ? $e->getMessage() : null,
            ], 500);
        }
    }

    /**
     * Vérifier si l'abonnement est actif
     */
    private function isSubscriptionActive(Garage $garage): bool
    {
        if (!$garage->subscription_tier || !$garage->subscription_status) {
            return false;
        }

        if ($garage->subscription_status !== 'active') {
            return false;
        }

        if ($garage->subscription_end_date && $garage->subscription_end_date->isPast()) {
            return false;
        }

        return true;
    }

    /**
     * Formater le numéro de téléphone pour FedaPay
     */
    private function formatPhoneNumber(string $phone): string
    {
        // Supprimer tous les espaces et caractères non numériques sauf +
        $phone = preg_replace('/[^\d+]/', '', $phone);
        
        // Si le numéro ne commence pas par +, ajouter le code pays par défaut
        if (!str_starts_with($phone, '+')) {
            // Si le numéro commence par 0, le remplacer par +229 (Bénin par défaut)
            if (str_starts_with($phone, '0')) {
                $phone = '+229' . substr($phone, 1);
            } else {
                // Sinon, ajouter +229 par défaut
                $phone = '+229' . $phone;
            }
        }
        
        return $phone;
    }

    /**
     * Obtenir le code pays ISO pour FedaPay
     */
    private function getCountryCode(string $pays): string
    {
        $countryMap = [
            'Bénin' => 'bj',
            'benin' => 'bj',
            'Togo' => 'tg',
            'togo' => 'tg',
            'Côte d\'Ivoire' => 'ci',
            'côte d\'ivoire' => 'ci',
            'cote d\'ivoire' => 'ci',
            'Sénégal' => 'sn',
            'senegal' => 'sn',
            'Burkina Faso' => 'bf',
            'burkina faso' => 'bf',
        ];

        return $countryMap[strtolower($pays)] ?? 'bj'; // Bénin par défaut
    }
}
