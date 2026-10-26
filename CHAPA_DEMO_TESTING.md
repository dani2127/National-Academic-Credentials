# 🧪 Chapa Demo & Testing Guide

Yes! Chapa has a **complete demo/test environment** where you can test all payment methods without using real money.

---

## 🎮 Live Demo

Chapa provides a **public demo checkout** you can try right now:

🔗 **[https://chapa.co/demo](https://chapa.co/demo)**

- No account required
- No real money involved
- Test all payment methods
- See how checkout looks and works

---

## 🔑 Test Mode vs Live Mode

### Test Mode ✅
- ❌ **No real money** is used
- ✅ Use test cards and phone numbers
- ✅ All API features work the same
- ✅ Email notifications sent
- ✅ Webhooks triggered
- ✅ Perfect for development

### Live Mode 💰
- ✅ Real money transactions
- ✅ Real customer payments
- ✅ Production environment
- ⚠️ Use only after testing

---

## 🎫 Getting Test API Keys

### 1. Sign Up (Free)
Go to [https://dashboard.chapa.co/register](https://dashboard.chapa.co/register)

### 2. Access Test Keys
1. Log in to Chapa Dashboard
2. Click on your profile icon (top right)
3. Go to **Settings → API Keys**
4. Toggle to **Test Mode**
5. Copy your test keys

### Test Keys Format
```
CHAPUBK_TEST-xxxxxxxxxxxxxxxxxxxxxxxxx  (Public Key)
CHASECK_TEST-xxxxxxxxxxxxxxxxxxxxxxxxx  (Secret Key)
```

**Important**: Test keys always have `_TEST-` in them!

---

## 💳 Test Cards for Card Payments

### Success Test Card
```
Card Number: 5200000000001096
CVV: 123
Expiry: Any future date (e.g., 12/25)
Name: Any name

Result: ✅ Payment succeeds
```

### Failed Test Card
```
Card Number: 4000000000000002
CVV: 123
Expiry: Any future date
Name: Any name

Result: ❌ Payment fails (for testing error handling)
```

### Insufficient Funds Test Card
```
Card Number: 4000000000000341
CVV: 123
Expiry: Any future date
Name: Any name

Result: ❌ Insufficient funds error
```

---

## 📱 Test Phone Numbers for Mobile Money

### TeleBirr Test Numbers
```
Phone: +251900000001 (Success)
Phone: +251900000002 (Failed)
Phone: +251900000003 (Insufficient balance)
```

### M-Pesa Test Numbers
```
Phone: +251911000001 (Success)
Phone: +251911000002 (Failed)
```

### CBE Birr Test Numbers
```
Phone: +251920000001 (Success)
Phone: +251920000002 (Failed)
```

**Note**: Test numbers are provided in your Chapa dashboard after signup. The format above is typical but verify in your dashboard.

---

## 🧪 Testing Your Integration

### Step 1: Use Test Keys in `.env`
```env
CHAPA_SECRET_KEY=CHASECK_TEST-your-test-key-here
CHAPA_PUBLIC_KEY=CHAPUBK_TEST-your-test-key-here
CHAPA_WEBHOOK_SECRET=your-webhook-test-secret
```

### Step 2: Test Payment Flow
```php
// Your code automatically uses test mode when test keys are set

// 1. Create a subscription
Visit: http://localhost:8000/employer/subscriptions

// 2. Choose a plan (e.g., Premium - 1,500 ETB)

// 3. Select payment method: TeleBirr

// 4. Click "Pay Now"

// 5. You'll see Chapa's test checkout

// 6. Use test phone number: +251900000001

// 7. Approve the USSD prompt (simulated)

// 8. Payment succeeds! ✅

// 9. You're redirected back to NACVS

// 10. Subscription is activated!
```

### Step 3: Test Different Scenarios

#### Scenario 1: Successful Card Payment
```
1. Choose "Card Payment" (if supported)
2. Enter: 5200000000001096
3. CVV: 123, Expiry: 12/25
4. Submit
5. ✅ Payment succeeds
6. Subscription activated
```

#### Scenario 2: Failed Payment
```
1. Choose TeleBirr
2. Enter test number: +251900000002
3. Payment fails ❌
4. User sees error message
5. Can try again
```

#### Scenario 3: Webhook Testing
```
1. Make a test payment
2. Check your Laravel logs
3. You should see webhook received
4. Payment status updated automatically
```

---

## 🔍 Monitoring Test Payments

### In Chapa Dashboard
1. Log in to [https://dashboard.chapa.co](https://dashboard.chapa.co)
2. Make sure you're in **Test Mode** (toggle top right)
3. Go to **Transactions**
4. See all your test payments
5. View details, status, webhooks sent

### In Your NACVS System
```php
// Check payment logs
tail -f storage/logs/laravel.log | grep -i chapa

// View in database
php artisan tinker
>>> SubscriptionPayment::latest()->get()

// Check webhook logs
>>> Activity::where('description', 'like', '%payment%')->get()
```

---

## 📊 Test Webhooks Locally

### Option 1: Use ngrok (Recommended)
```bash
# Install ngrok
# Download from https://ngrok.com

# Start your Laravel app
php artisan serve

# In another terminal, expose to internet
ngrok http 8000

# Copy the ngrok URL (e.g., https://abc123.ngrok.io)
# Add to Chapa Dashboard → Webhooks:
https://abc123.ngrok.io/chapa/callback

# Make a test payment
# Chapa will send webhook to ngrok → your local app
```

### Option 2: Use expose (Alternative)
```bash
# Install expose
composer global require beyondcode/expose

# Expose your app
expose share http://localhost:8000

# Use the provided URL in Chapa dashboard
```

### Option 3: Test Webhook Manually
```bash
# Simulate a webhook locally
curl -X POST http://localhost:8000/chapa/callback \
  -H "Content-Type: application/json" \
  -H "x-chapa-signature: test-signature" \
  -d '{
    "tx_ref": "NACVS-123-1234567890",
    "status": "success",
    "amount": 1500,
    "currency": "ETB"
  }'
```

---

## ✅ Testing Checklist

### Basic Flow
- [ ] Test subscription creation
- [ ] Test payment initialization
- [ ] Test redirect to Chapa
- [ ] Test successful payment
- [ ] Test failed payment
- [ ] Test user return to site
- [ ] Test webhook received
- [ ] Test subscription activation

### Payment Methods
- [ ] Test TeleBirr payment
- [ ] Test CBE Birr payment
- [ ] Test M-Pesa payment
- [ ] Test bank transfer (manual)
- [ ] Test card payment

### Error Handling
- [ ] Test insufficient funds
- [ ] Test network error
- [ ] Test invalid card
- [ ] Test expired card
- [ ] Test webhook validation failure

### Edge Cases
- [ ] Test double payment attempt
- [ ] Test payment after timeout
- [ ] Test webhook replay attack
- [ ] Test concurrent payments

---

## 🐛 Debugging Tips

### 1. Check Laravel Logs
```bash
tail -f storage/logs/laravel.log
```

### 2. Enable Query Logging
```php
// In your test route
DB::enableQueryLog();
// ... your code ...
dd(DB::getQueryLog());
```

### 3. Check Chapa Response
```php
// In ChapaService
Log::info('Chapa Response:', $response->json());
```

### 4. Verify Webhook Signature
```php
// Add to ChapaController
Log::info('Webhook signature:', [
    'received' => $request->header('x-chapa-signature'),
    'expected' => hash_hmac('sha256', $request->getContent(), $webhookSecret)
]);
```

### 5. Test API Connection
```bash
php artisan tinker

$chapa = app(\App\Services\ChapaService::class);
$chapa->getBanks();
```

---

## 🎓 Chapa Test Environment Features

### What Works in Test Mode
✅ All payment methods (TeleBirr, M-Pesa, CBE Birr, Cards)
✅ Webhooks (sent to your callback URL)
✅ Email notifications
✅ Dashboard transaction history
✅ Payment status updates
✅ Refunds (test mode)
✅ Subaccounts
✅ Bank transfers
✅ API rate limits (same as production)

### What's Different
❌ No real money moves
❌ Test cards only (real cards rejected)
❌ Test phone numbers only
❌ Can't withdraw funds (obviously)
✅ All other behavior identical to production

---

## 🚀 Going from Test to Live

### When You're Ready
1. ✅ All tests passing
2. ✅ Webhooks working
3. ✅ Error handling tested
4. ✅ UI/UX finalized
5. ✅ Security reviewed

### Switch to Live Mode
```env
# Change in .env from TEST to LIVE keys
CHAPA_SECRET_KEY=CHASECK-your-live-key-here
CHAPA_PUBLIC_KEY=CHAPUBK-your-live-key-here
CHAPA_WEBHOOK_SECRET=your-live-webhook-secret
```

### Update Webhook URL
In Chapa Dashboard:
```
Old (test): https://test.yourdomain.com/chapa/callback
New (live): https://yourdomain.com/chapa/callback
```

### Make a Small Real Payment
- Test with 10-50 ETB first
- Verify everything works
- Then go fully live!

---

## 📞 Getting Help

### Chapa Support
- **Dashboard**: [https://dashboard.chapa.co](https://dashboard.chapa.co)
- **Docs**: [https://developer.chapa.co](https://developer.chapa.co)
- **Email**: support@chapa.co
- **Slack**: Join their Slack community

### Common Issues & Solutions

**Issue**: "Invalid API key"
**Solution**: Check you're using test keys in test mode

**Issue**: "Webhook not received"
**Solution**: Use ngrok to expose localhost, verify webhook URL in dashboard

**Issue**: "Payment fails immediately"
**Solution**: Check you're using test phone numbers/cards from your dashboard

**Issue**: "Signature validation fails"
**Solution**: Ensure webhook secret matches dashboard, check HTTPS

---

## 🎯 Quick Test Script

Run this to verify Chapa is working:

```bash
# Start your app
php artisan serve

# In another terminal, run this test
php artisan tinker

# Test ChapaService
$chapa = app(\App\Services\ChapaService::class);

# Check if configured
$chapa->isConfigured(); // Should return true

# Get banks list
$banks = $chapa->getBanks();
dd($banks);

# If banks are returned, Chapa is working! ✅
```

---

## 🎉 Summary

**Chapa's test mode gives you:**
- ✅ Free unlimited testing
- ✅ Test cards and phone numbers
- ✅ Real webhook behavior
- ✅ Full API access
- ✅ Dashboard to monitor tests
- ✅ No account verification needed for testing

**Just sign up, get test keys, and start testing!** 🚀

The integration code is already written - you just need to add test keys and start playing with it!

---

## 🔗 Useful Links

- **Live Demo**: [https://chapa.co/demo](https://chapa.co/demo)
- **Sign Up**: [https://dashboard.chapa.co/register](https://dashboard.chapa.co/register)
- **Documentation**: [https://developer.chapa.co](https://developer.chapa.co)
- **Test Mode Guide**: [https://developer.chapa.co/docs/test-mode-vs-live-mode/](https://developer.chapa.co/docs/test-mode-vs-live-mode/)

---

**Ready to test?** Just sign up at Chapa, grab your test keys, add them to `.env`, and start testing payments! 🎮
