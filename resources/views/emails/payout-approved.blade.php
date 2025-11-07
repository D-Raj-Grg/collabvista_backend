@extends('emails.layout')

@section("title", "Payout Request Approved - {{ config('app.name') }}")

@section('preview-text')
Great news! Your payout request of NPR {{ number_format($payoutRequest->amount, 2) }} has been approved.
@endsection

@section('main-content')
    <table role="presentation" class="table-content" cellspacing="0" width="600" cellpadding="0" border="0" align="center">
        <tr>
            <td height="48" style="height: 48px; line-height: 48px;"></td>
        </tr>

        <!-- Header -->
        <tr>
            <td style="padding: 0px 48px;" align="center">
                <div style="font-size: 48px; margin-bottom: 16px;">✅</div>
                <h1 style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #000000; font-size: 32px; font-weight: 700; line-height: 1.2; margin: 0 0 16px 0; text-align: center;">
                    Payout Request Approved!
                </h1>
                <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #6B7280; font-size: 18px; line-height: 1.6; margin: 0; text-align: center; font-weight: 400;">
                    Your payment is being processed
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
                    Excellent news! Your payout request has been approved and we're processing the payment to your account. You should receive the funds shortly.
                </p>
            </td>
        </tr>

        <!-- Payout Details -->
        <tr>
            <td style="padding: 0px 48px;">
                <table cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr>
                        <td style="padding: 24px; background-color: #ECFDF5; border-radius: 12px; border-left: 4px solid #10B981;">
                            <h3 style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #000000; font-size: 18px; font-weight: 600; margin: 0 0 16px 0;">
                                Payout Details
                            </h3>
                            <table cellspacing="0" cellpadding="0" border="0" width="100%">
                                <tr>
                                    <td style="padding: 8px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; font-size: 15px; color: #6B7280; font-weight: 500;">
                                        Amount:
                                    </td>
                                    <td style="padding: 8px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; font-size: 15px; color: #10B981; font-weight: 700; text-align: right;">
                                        NPR {{ number_format($payoutRequest->amount, 2) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 8px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; font-size: 15px; color: #6B7280; font-weight: 500;">
                                        Payout Method:
                                    </td>
                                    <td style="padding: 8px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; font-size: 15px; color: #111827; font-weight: 600; text-align: right;">
                                        {{ ucfirst($payoutRequest->method) }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 8px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; font-size: 15px; color: #6B7280; font-weight: 500;">
                                        Estimated Time:
                                    </td>
                                    <td style="padding: 8px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; font-size: 15px; color: #111827; font-weight: 600; text-align: right;">
                                        3-5 Business Days
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 8px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; font-size: 15px; color: #6B7280; font-weight: 500;">
                                        Request ID:
                                    </td>
                                    <td style="padding: 8px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; font-size: 15px; color: #6B7280; font-weight: 600; text-align: right;">
                                        #{{ $payoutRequest->id }}
                                    </td>
                                </tr>
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td height="32" style="height: 32px; line-height: 32px;"></td>
        </tr>

        <!-- Timeline Info -->
        <tr>
            <td style="padding: 0px 48px;">
                <table cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr>
                        <td style="padding: 20px; background-color: #F0F9FF; border-radius: 12px; border-left: 4px solid #3B82F6;">
                            <h3 style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #000000; font-size: 16px; font-weight: 600; margin: 0 0 12px 0;">
                                ⏰ What Happens Next?
                            </h3>
                            <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #374151; font-size: 14px; line-height: 1.6; margin: 0;">
                                We're processing your payment through {{ ucfirst($payoutRequest->method) }}. You'll receive a confirmation email once the transfer is complete. Funds typically arrive within 3-5 business days.
                            </p>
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
                                View Details
                            </a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td height="40" style="height: 40px; line-height: 40px;"></td>
        </tr>

        <!-- Closing -->
        <tr>
            <td style="padding: 0px 48px;" align="left">
                <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #374151; font-size: 16px; line-height: 1.6; margin: 0; font-weight: 400;">
                    Thank you for your patience!<br>
                    <span style="font-weight: 600; color: #000000;">The {{ config('app.name') }} Team</span>
                </p>
            </td>
        </tr>

        <tr>
            <td height="48" style="height: 48px; line-height: 48px;"></td>
        </tr>
    </table>
@endsection
