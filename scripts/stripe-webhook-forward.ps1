# Forward Stripe test webhooks to the local backend (requires Stripe CLI: https://stripe.com/docs/stripe-cli)
param(
    [string]$BackendUrl = 'http://127.0.0.1:8000'
)

$target = "$BackendUrl/api/webhooks/stripe"
Write-Host "Forwarding Stripe events to $target"
Write-Host "Copy the webhook signing secret (whsec_...) into backend/.env.local as STRIPE_WEBHOOK_SECRET"
stripe listen --forward-to $target