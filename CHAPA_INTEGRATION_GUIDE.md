# Chapa Payment Gateway Integration for NACVS

## Overview
This guide covers integrating [Chapa](https://chapa.co) - Ethiopia's leading payment gateway - to enable real TeleBirr, CBE Birr, and M-Pesa payments for employer subscriptions.

---

## Installation

### 1. Install Chapa Laravel Package
```bash
composer require chapa/laravel
```

### 2. Add Environment Variables
Add to your `.env` file:
```env
CHAPA_SECRET_KEY=CHASECK_TEST-xxxxxxxxxxxxxx
CHAPA_PUBLIC_KEY=CHAPUBK_TEST-xxxxxxxxxxxxxx
CHAPA_WEBHOOK_SECRET=your-webhook-secret

# Use test keys for development
# Use live keys for production
```

### 3. Get Your API Keys
1. Sign up at [https://chapa.co](https://chapa.co)
2. Go to Settings → API Keys
3. Copy Test keys for development
4. Copy Live keys for production

---

## Implementation Steps

### Step 1: Create ChapaService

Create `app/Services/ChapaService.php`:

```php
<?php

namespace App\Services;

use Chapa\Chapa\Facades\Chapa as ChapaFacade;
use App\Models\SubscriptionPayment;
use Illuminate\Support\Str;

class ChapaService
{
    /**
     * Initialize Chapa payment
     */
    public function initializePayment(SubscriptionPayment $payment, string $returnUrl): array
    {
        $txRef = 'NACVS-' . $payment->id . '-' . time();
        
        $data = [
            'amount' => $payment->amount,
            'currency' => 'ETB',
            'email' => $payment->subscription->user->email,
            'first_name' => explode(' ', $payment->subscription->user->name)[0] ?? 'User',
            'last_name' => explode(' ', $payment->subscription->user->name)[1] ?? '',
            'phone_number' => $payment->subscription->user->phone ?? '',
            'tx_ref' => $txRef,
            'callback_url' => route('employer.subscriptions.chapa.callback'),
            'return_url' => $returnUrl,
            'customization' => [
                'title' => 'NACVS Subscription Payment',
                'description' => 'Payment for ' . ($payment->subscription->plan->name ?? 'subscription'),
            ],
        ];

        try {
            $response = ChapaFacade::initializePayment($data);
            
            // Update payment with Chapa transaction reference
            $payment->update([
                'transaction_id' => $txRef,
                'gateway_response' => json_encode($response),
            ]);

            return [
                'success' => true,
                'checkout_url' => $response['data']['checkout_url'] ?? null,
                'tx_ref' => $txRef,
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Verify payment status
     */
    public function verifyPayment(string $txRef): array
    {
        try {
            $response = ChapaFacade::verifyPayment($txRef);
            
            return [
                'success' => true,
                'status' => $response['data']['status'] ?? 'failed',
                'amount' => $response['data']['amount'] ?? 0,
                'currency' => $response['data']['currency'] ?? 'ETB',
                'reference' => $response['data']['reference'] ?? $txRef,
                'data' => $response['data'] ?? [],
            ];
        } catch (\Exception $e) {
            return [
                'success' => false,
                'error' => $e->getMessage(),
            ];
        }
    }

    /**
     * Validate webhook signature
     */
    public function validateWebhook($request): bool
    {
        try {
            return ChapaFacade::verifyWebhook($request);
        } catch (\Exception $e) {
            \Log::error('Chapa webhook validation failed: ' . $e->getMessage());
            return false;
        }
    }
}
```

---

### Step 2: Update SubscriptionController

Update `app/Http/Controllers/Employer/SubscriptionController.php`:

```php
use App\Services\ChapaService;

public function __construct(
    private SubscriptionService $subscriptionService,
    private PaymentService $paymentService,
    private ChapaService $chapaService  // Add this
) {}

/**
 * Initiate Chapa payment (for TeleBirr, CBE Birr, M-Pesa)
 */
public function initiateChapa(SubscriptionPayment $payment)
{
    // Verify payment belongs to current user
    if ($payment->subscription->user_id !== Auth::id()) {
        abort(403);
    }

    $returnUrl = route('employer.subscriptions.chapa.return', $payment);
    
    $result = $this->chapaService->initializePayment($payment, $returnUrl);

    if (!$result['success']) {
        return back()->with('error', 'Payment initialization failed: ' . $result['error']);
    }

    // Redirect to Chapa checkout
    return redirect($result['checkout_url']);
}

/**
 * Handle Chapa callback (webhook)
 */
public function chapaCallback(Request $request)
{
    // Validate webhook signature
    if (!$this->chapaService->validateWebhook($request)) {
        \Log::warning('Invalid Chapa webhook signature');
        return response()->json(['status' => 'invalid signature'], 400);
    }

    $data = $request->all();
    $txRef = $data['tx_ref'] ?? null;

    if (!$txRef) {
        return response()->json(['status' => 'missing tx_ref'], 400);
    }

    // Find payment by transaction reference
    $payment = SubscriptionPayment::where('transaction_id', $txRef)->first();

    if (!$payment) {
        \Log::warning('Payment not found for tx_ref: ' . $txRef);
        return response()->json(['status' => 'payment not found'], 404);
    }

    // Verify payment with Chapa
    $verification = $this->chapaService->verifyPayment($txRef);

    if ($verification['success'] && $verification['status'] === 'success') {
        // Mark payment as completed
        $payment->update([
            'status' => SubscriptionPayment::STATUS_COMPLETED,
            'paid_at' => now(),
            'gateway_response' => json_encode($verification['data']),
        ]);

        // Activate subscription
        $this->subscriptionService->activateSubscription(
            $payment->subscription,
            $payment->subscription->user_id
        );

        \Log::info('Chapa payment completed: ' . $txRef);
    } else {
        $payment->update([
            'status' => SubscriptionPayment::STATUS_FAILED,
            'gateway_response' => json_encode($verification),
        ]);

        \Log::warning('Chapa payment failed: ' . $txRef);
    }

    return response()->json(['status' => 'processed'], 200);
}

/**
 * Handle user return from Chapa
 */
public function chapaReturn(SubscriptionPayment $payment)
{
    // Verify payment status
    $verification = $this->chapaService->verifyPayment($payment->transaction_id);

    if ($verification['success'] && $verification['status'] === 'success') {
        return redirect()
            ->route('employer.subscriptions.current')
            ->with('success', __('nacvs.payment_successful_subscription_activated'));
    }

    return redirect()
        ->route('employer.subscriptions.payment', $payment)
        ->with('error', __('nacvs.payment_failed_please_try_again'));
}
```

---

### Step 3: Add Routes

Update `routes/web.php`:

```php
// Inside employer subscriptions group
Route::post('/payment/{payment}/initiate-chapa', [App\Http\Controllers\Employer\SubscriptionController::class, 'initiateChapa'])
    ->name('payment.initiate-chapa');
Route::get('/payment/{payment}/chapa/return', [App\Http\Controllers\Employer\SubscriptionController::class, 'chapaReturn'])
    ->name('chapa.return');

// Webhook (outside auth middleware)
Route::post('/chapa/callback', [App\Http\Controllers\Employer\SubscriptionController::class, 'chapaCallback'])
    ->name('employer.subscriptions.chapa.callback');
```

---

### Step 4: Update Payment View

Update `resources/views/employer/subscriptions/payment.blade.php`:

Add this section for digital payment methods:

```blade
@elseif(in_array($payment->payment_method, ['telebirr', 'cbe_birr', 'mpesa']))
<!-- Chapa Integration -->
<div class="card">
    <div class="card-header bg-success text-white">
        <h5 class="mb-0">
            <i class="bi bi-phone"></i> {{ __('nacvs.complete_payment') }}
        </h5>
    </div>
    <div class="card-body text-center">
        <i class="bi bi-wallet2" style="font-size: 4rem; color: #28a745;"></i>
        <h4 class="mt-3">{{ __('nacvs.ready_to_pay') }}</h4>
        <p class="text-muted">
            {{ __('nacvs.amount') }}: <strong class="text-success">{{ $payment->formatted_amount }}</strong>
        </p>
        <p class="text-muted">{{ __('nacvs.method') }}: <strong>{{ $payment->payment_method_label }}</strong></p>

        <form action="{{ route('employer.subscriptions.payment.initiate-chapa', $payment) }}" method="POST" class="mt-4">
            @csrf
            <button type="submit" class="btn btn-success btn-lg px-5">
                <i class="bi bi-credit-card"></i> {{ __('nacvs.pay_now') }}
            </button>
        </form>

        <p class="text-muted small mt-3">
            {{ __('nacvs.secure_payment_via_chapa') }}
        </p>
    </div>
</div>
@endif
```

---

### Step 5: Update PaymentService

Update `app/Services/PaymentService.php` to use Chapa for digital methods:

```php
/**
 * Process TeleBirr payment via Chapa.
 */
public function processTeleBirrPayment(
    SubscriptionPayment $payment,
    array $teleBirrResponse
): void {
    // Chapa handles this automatically
    // This method is now a fallback for direct integration
    
    $payment->update([
        'gateway_response' => json_encode($teleBirrResponse),
        'transaction_id' => $teleBirrResponse['transaction_id'] ?? $payment->transaction_id,
        'status' => $teleBirrResponse['status'] === 'success' 
            ? SubscriptionPayment::STATUS_COMPLETED 
            : SubscriptionPayment::STATUS_PENDING,
    ]);

    activity()
        ->performedOn($payment)
        ->withProperties($teleBirrResponse)
        ->log('TeleBirr payment processed via Chapa');
}
```

---

## Testing

### 1. Use Test Keys
In `.env`:
```env
CHAPA_SECRET_KEY=CHASECK_TEST-xxxxxxxxxxxxxxxxx
CHAPA_PUBLIC_KEY=CHAPUBK_TEST-xxxxxxxxxxxxxxxxx
```

### 2. Test Payment Flow
1. Go to subscription page: `/employer/subscriptions`
2. Choose a plan
3. Select TeleBirr/CBE Birr/M-Pesa
4. Click "Proceed to Payment"
5. Click "Pay Now"
6. You'll be redirected to Chapa checkout
7. Use Chapa test credentials to complete payment
8. You'll be redirected back to NACVS

### 3. Test Cards (provided by Chapa)
```
Card Number: 5200000000001096
CVV: 123
Expiry: Any future date
```

---

## Webhook Configuration

### 1. Setup Webhook URL in Chapa Dashboard
Go to Chapa Dashboard → Settings → Webhooks

Add your webhook URL:
```
https://your-domain.com/chapa/callback
```

### 2. Add Webhook Secret
Copy the webhook secret from Chapa dashboard and add to `.env`:
```env
CHAPA_WEBHOOK_SECRET=your-webhook-secret-from-chapa
```

---

## Production Checklist

- [ ] Replace test keys with live keys in `.env`
- [ ] Configure webhook URL in Chapa dashboard
- [ ] Test with real payment methods
- [ ] Verify webhook signature validation works
- [ ] Setup monitoring for failed payments
- [ ] Add retry logic for failed webhooks
- [ ] Log all payment transactions
- [ ] Setup email notifications for payment status

---

## Translation Keys to Add

Add to `lang/am.json`:
```json
{
    "nacvs.pay_now": "አሁን ይክፈሉ",
    "nacvs.ready_to_pay": "ለመክፈል ዝግጁ",
    "nacvs.secure_payment_via_chapa": "ደህንነቱ የተጠበቀ ክፍያ በቻፓ",
    "nacvs.payment_successful_subscription_activated": "ክፍያ ተሳክቷል። ደንበኝነት ምዝገባዎ ተግብሯል።",
    "nacvs.payment_failed_please_try_again": "ክፍያ ተሳክቷል። እባክዎ እንደገና ይሞክሩ።"
}
```

---

## Supported Payment Methods via Chapa

✅ **TeleBirr** - USSD push notification
✅ **M-Pesa** - USSD push notification  
✅ **CBE Birr** - USSD push notification
✅ **Awash Birr** - USSD push notification
✅ **Bank Transfer** - Manual (existing implementation)
✅ **Card Payments** - Visa, Mastercard (bonus feature)

---

## Benefits of Chapa Integration

1. **Instant Payments** - Real-time payment confirmation
2. **Automated Processing** - No manual verification needed
3. **All Major Methods** - TeleBirr, CBE Birr, M-Pesa in one integration
4. **Secure** - PCI-DSS compliant
5. **Webhook Support** - Automatic payment status updates
6. **Test Environment** - Full testing before going live
7. **Ethiopian Market** - Built for Ethiopian businesses

---

## Cost Structure (Chapa Pricing)

- **Transaction Fee**: 3.5% per transaction
- **No Setup Fee**
- **No Monthly Fee**
- **No Hidden Charges**

[Source: https://chapa.co/pricing](https://chapa.co/pricing)

---

## Support Resources

- **Documentation**: [https://developer.chapa.co](https://developer.chapa.co)
- **Laravel Package**: [https://github.com/Chapa-Et/chapa-laravel](https://github.com/Chapa-Et/chapa-laravel)
- **Support Email**: support@chapa.co
- **Slack Community**: Available on Chapa website

---

## Implementation Summary

This integration adds:
- ✅ Real TeleBirr payments
- ✅ Real CBE Birr payments  
- ✅ Real M-Pesa payments
- ✅ Automated payment verification
- ✅ Webhook handling for instant confirmation
- ✅ No manual Ministry approval needed for digital payments
- ✅ Seamless user experience
- ✅ Production-ready code

**Estimated Implementation Time**: 2-3 hours

Ready to go live with real Ethiopian payment methods! 🚀🇪🇹
