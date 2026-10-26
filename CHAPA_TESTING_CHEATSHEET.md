# 🚀 Chapa Testing - Quick Cheat Sheet

## 1️⃣ Try the Demo (No Account Needed)
**[https://chapa.co/demo](https://chapa.co/demo)** - See Chapa checkout in action!

---

## 2️⃣ Get Test Keys (2 minutes)

```bash
# 1. Sign up (free)
https://dashboard.chapa.co/register

# 2. Go to Settings → API Keys
# 3. Toggle to "Test Mode" (top right)
# 4. Copy keys that look like:
CHAPUBK_TEST-xxxxxxxxx  (Public Key)
CHASECK_TEST-xxxxxxxxx  (Secret Key)
```

---

## 3️⃣ Add to Your Project

**Update `.env`:**
```env
CHAPA_SECRET_KEY=CHASECK_TEST-paste-here
CHAPA_PUBLIC_KEY=CHAPUBK_TEST-paste-here
CHAPA_WEBHOOK_SECRET=your-webhook-secret
```

---

## 4️⃣ Test Cards & Numbers

### ✅ Success
```
Card: 5200000000001096
CVV: 123
Expiry: 12/25

TeleBirr: +251900000001
M-Pesa: +251911000001
CBE Birr: +251920000001
```

### ❌ Failure (for testing errors)
```
Card: 4000000000000002
TeleBirr: +251900000002
```

---

## 5️⃣ Test Payment Flow

```bash
# 1. Start app
php artisan serve

# 2. Visit
http://localhost:8000/employer/subscriptions

# 3. Choose any plan → TeleBirr

# 4. Click "Pay Now"

# 5. Use test number: +251900000001

# 6. ✅ Payment succeeds!

# 7. Subscription activated automatically
```

---

## 6️⃣ Test Webhooks Locally

```bash
# Install ngrok
https://ngrok.com/download

# Expose your app
ngrok http 8000

# Copy URL (e.g., https://abc123.ngrok.io)
# Add to Chapa Dashboard → Webhooks:
https://abc123.ngrok.io/chapa/callback

# Now make a payment - webhook will work!
```

---

## 7️⃣ Check Logs

```bash
# Watch Laravel logs
tail -f storage/logs/laravel.log | grep -i chapa

# Check payments in DB
php artisan tinker
>>> SubscriptionPayment::latest()->first()
```

---

## 8️⃣ Verify It's Working

```bash
php artisan tinker

# Test Chapa connection
$chapa = app(\App\Services\ChapaService::class);
$chapa->getBanks();

# If you see list of banks → It works! ✅
```

---

## 🎯 Quick Reference

| What | Test Mode | Live Mode |
|------|-----------|-----------|
| **Money** | Fake | Real |
| **Cards** | Test cards only | Real cards |
| **Keys** | `_TEST-` in name | No `_TEST` |
| **Webhooks** | ✅ Work | ✅ Work |
| **Dashboard** | ✅ Shows tests | Shows real |

---

## 🐛 Common Issues

**"Invalid API key"**
→ Using test keys? Check you're in test mode

**"Webhook not received"**
→ Use ngrok to expose localhost

**"Payment fails"**
→ Check you're using test numbers from dashboard

---

## 🚀 Go Live Checklist

- [ ] All tests passing
- [ ] Webhooks working
- [ ] Error handling tested
- [ ] Get LIVE keys from dashboard
- [ ] Update `.env` with live keys
- [ ] Update webhook URL in dashboard
- [ ] Test with small real payment (10 ETB)
- [ ] 🎉 Go fully live!

---

## 📞 Need Help?

- **Chapa Docs**: https://developer.chapa.co
- **Support**: support@chapa.co
- **Dashboard**: https://dashboard.chapa.co

---

## ✨ You're All Set!

1. Sign up → Get test keys → Add to `.env` → Test payment → It works! 🎉

**That's it!** The code is already written for you. Just add keys and start testing! 💳🇪🇹
