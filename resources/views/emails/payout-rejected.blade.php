@extends('emails.layout')

@section("title", "Payout Request Rejected - {{ config('app.name') }}")

@section('preview-text')
Your payout request has been rejected. The amount has been refunded to your wallet.
@endsection

@section('main-content')
    <table role="presentation" class="table-content" cellspacing="0" width="600" cellpadding="0" border="0" align="center">
        <tr>
            <td height="48" style="height: 48px; line-height: 48px;"></td>
        </tr>

        <!-- Header -->
        <tr>
            <td style="padding: 0px 48px;" align="center">
                <div style="font-size: 48px; margin-bottom: 16px;">❌</div>
                <h1 style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #000000; font-size: 32px; font-weight: 700; line-height: 1.2; margin: 0 0 16px 0; text-align: center;">
                    Payout Request Rejected
                </h1>
                <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #6B7280; font-size: 18px; line-height: 1.6; margin: 0; text-align: center; font-weight: 400;">
                    We were unable to process your request
                </p>
            </td>
        </tr>

        <tr>
            <td height="40" style="height: 40px; line-height: 40px;"></td>
        </tr>

        <!-- Main Content -->
        <tr>
            <td style="padding: 0px 48px;" align="left">
                <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #374151; font-size: 16px; line-height: 1.6; margin: 0 0 24px 0; font-weight: 400;">
                    Hi {{ $payoutRequest->user->name }},
                </p>
                <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #374151; font-size: 16px; line-height: 1.6; margin: 0 0 32px 0; font-weight: 400;">
                    Unfortunately, we were unable to process your payout request of <strong>NPR {{ number_format($payoutRequest->amount, 2) }}</strong>. The amount has been refunded to your wallet balance.
                </p>
            </td>
        </tr>

        <!-- Rejection Reason -->
        <tr>
            <td style="padding: 0px 48px;">
                <table cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr>
                        <td style="padding: 24px; background-color: #FEE2E2; border-radius: 12px; border-left: 4px solid #EF4444;">
                            <h3 style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #000000; font-size: 18px; font-weight: 600; margin: 0 0 16px 0;">
                                Reason for Rejection
                            </h3>
                            <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #374151; font-size: 15px; line-height: 1.6; margin: 0;">
                                {{ $rejectionReason }}
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td height="32" style="height: 32px; line-height: 32px;"></td>
        </tr>

        <!-- Refund Info -->
        <tr>
            <td style="padding: 0px 48px;">
                <table cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr>
                        <td style="padding: 20px; background-color: #F0F9FF; border-radius: 12px; border-left: 4px solid #3B82F6;">
                            <h3 style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #000000; font-size: 16px; font-weight: 600; margin: 0 0 12px 0;">
                                💰 Your Funds Are Safe
                            </h3>
                            <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #374151; font-size: 14px; line-height: 1.6; margin: 0;">
                                The requested amount of <strong>NPR {{ number_format($payoutRequest->amount, 2) }}</strong> has been returned to your {{ config('app.name') }} wallet. You can submit a new payout request after addressing the issue mentioned above.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td height="32" style="height: 32px; line-height: 32px;"></td>
        </tr>

        <!-- Next Steps -->
        <tr>
            <td style="padding: 0px 48px;">
                <table cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr>
                        <td style="padding: 20px; background-color: #FEF3C7; border-radius: 12px; border-left: 4px solid #F59E0B;">
                            <h3 style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #000000; font-size: 16px; font-weight: 600; margin: 0 0 12px 0;">
                                What to Do Next
                            </h3>
                            <ul style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #374151; font-size: 14px; line-height: 1.6; margin: 0; padding-left: 20px;">
                                <li style="margin-bottom: 8px;">Review the rejection reason above</li>
                                <li style="margin-bottom: 8px;">Update your payout information if needed</li>
                                <li style="margin-bottom: 8px;">Contact support if you need clarification</li>
                                <li style="margin-bottom: 0;">Submit a new payout request once ready</li>
                            </ul>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td height="32" style="height: 32px; line-height: 32px;"></td>
        </tr>

        <!-- CTA Button -->
        <tr>
            <td style="padding: 0px 48px;" align="center">
                <table cellspacing="0" cellpadding="0" border="0">
                    <tr>
                        <td>
                            <a href="{{ $actionUrl }}"
                               style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif;
                                      background-color: #6366f1;
                                      border-radius: 16px;
                                      color: #FFFFFF;
                                      display: inline-block;
                                      font-size: 16px;
                                      font-weight: 600;
                                      text-decoration: none;
                                      line-height: 1.2;
                                      padding: 16px 32px;
                                      text-align: center;
                                      min-width: 200px;
                                      transition: all 0.2s ease;"
                               target="_blank">
                                View Wallet
                            </a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td height="40" style="height: 40px; line-height: 40px;"></td>
        </tr>

        <!-- Support Info -->
        <tr>
            <td style="padding: 0px 48px;" align="left">
                <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #374151; font-size: 16px; line-height: 1.6; margin: 0; font-weight: 400;">
                    If you have any questions or believe this was an error, please don't hesitate to contact our support team at <a href="mailto:support@collabvista.com" style="color: #6366f1; text-decoration: none; font-weight: 600;">support@collabvista.com</a>.<br><br>
                    <span style="font-weight: 600; color: #000000;">The {{ config('app.name') }} Team</span>
                </p>
            </td>
        </tr>

        <tr>
            <td height="48" style="height: 48px; line-height: 48px;"></td>
        </tr>
    </table>
@endsection
