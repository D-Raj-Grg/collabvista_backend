@component('mail::message')
# Dispute Resolved

Hello {{ $recipient->name }},

We're writing to inform you that the dispute for your collaboration has been resolved by our admin team.

## Collaboration Details
- **Project**: {{ $collaboration->campaign->title ?? 'Direct Service' }}
- **Escrow Amount**: NPR {{ number_format($collaboration->agreed_price, 2) }}
- **Resolution Type**: {{ str_replace('_', ' ', $resolutionType) }}

## Resolution Decision

@if ($resolutionType === 'CREATOR_WIN')
The admin has decided in favor of the creator. The full escrow amount will be released to the creator's wallet.
@elseif ($resolutionType === 'BRAND_WIN')
The admin has decided in favor of the brand. The full escrow amount will be refunded to the brand's wallet.
@elseif ($resolutionType === 'SPLIT')
The admin has decided on a split payment:
- **Creator receives**: {{ $creatorPercentage }}% (NPR {{ number_format($collaboration->creator_payout, 2) }})
- **Brand receives**: {{ $brandPercentage }}% (NPR {{ number_format($collaboration->brand_refund, 2) }})
@endif

## Your Payout
@if ($recipientType === 'creator')
You will receive **NPR {{ number_format($payoutAmount, 2) }}** in your wallet.
@else
You will receive a refund of **NPR {{ number_format($payoutAmount, 2) }}** in your wallet.
@endif

## Admin's Explanation
{{ $adminNotes }}

---

The funds have been automatically credited to your wallet and are now available for withdrawal or use on the platform.

@if ($recipientType === 'creator')
@component('mail::button', ['url' => config('app.frontend_url') . '/wallet'])
View Wallet
@endcomponent
@else
@component('mail::button', ['url' => config('app.frontend_url') . '/wallet'])
View Wallet
@endcomponent
@endif

If you have any questions about this resolution, please contact our support team.

Thank you for your patience,<br>
{{ config('app.name') }} Team
@endcomponent
