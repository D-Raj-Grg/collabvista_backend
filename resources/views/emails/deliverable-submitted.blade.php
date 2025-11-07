@extends('emails.layout')

@section("title", "Deliverable Submitted for Review - {{ config('app.name') }}")

@section('preview-text')
{{ $collaboration->creator->name }} has submitted their deliverable for your review.
@endsection

@section('main-content')
    <table role="presentation" class="table-content" cellspacing="0" width="600" cellpadding="0" border="0" align="center">
        <tr>
            <td height="48" style="height: 48px; line-height: 48px;"></td>
        </tr>

        <!-- Header -->
        <tr>
            <td style="padding: 0px 48px;" align="center">
                <div style="font-size: 48px; margin-bottom: 16px;">📦</div>
                <h1 style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #000000; font-size: 32px; font-weight: 700; line-height: 1.2; margin: 0 0 16px 0; text-align: center;">
                    Deliverable Submitted
                </h1>
                <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #6B7280; font-size: 18px; line-height: 1.6; margin: 0; text-align: center; font-weight: 400;">
                    Ready for your review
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
                    Hi {{ $collaboration->brand->name }},
                </p>
                <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #374151; font-size: 16px; line-height: 1.6; margin: 0 0 32px 0; font-weight: 400;">
                    <strong style="color: #6366f1;">{{ $collaboration->creator->name }}</strong> has submitted their deliverable for <strong>{{ $collaboration->service->title }}</strong>. Please review it and provide your feedback.
                </p>
            </td>
        </tr>

        <!-- Submission Details -->
        <tr>
            <td style="padding: 0px 48px;">
                <table cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr>
                        <td style="padding: 24px; background-color: #F9FAFB; border-radius: 12px; border-left: 4px solid #6366f1;">
                            <h3 style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #000000; font-size: 18px; font-weight: 600; margin: 0 0 16px 0;">
                                Submission Details
                            </h3>
                            <table cellspacing="0" cellpadding="0" border="0" width="100%">
                                <tr>
                                    <td style="padding: 8px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; font-size: 15px; color: #6B7280; font-weight: 500;">
                                        Creator:
                                    </td>
                                    <td style="padding: 8px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; font-size: 15px; color: #111827; font-weight: 600; text-align: right;">
                                        {{ $collaboration->creator->name }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 8px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; font-size: 15px; color: #6B7280; font-weight: 500;">
                                        Service:
                                    </td>
                                    <td style="padding: 8px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; font-size: 15px; color: #111827; font-weight: 600; text-align: right;">
                                        {{ $collaboration->service->title }}
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding: 8px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; font-size: 15px; color: #6B7280; font-weight: 500;">
                                        Submitted On:
                                    </td>
                                    <td style="padding: 8px 0; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; font-size: 15px; color: #111827; font-weight: 600; text-align: right;">
                                        {{ now()->format('M d, Y') }}
                                    </td>
                                </tr>
                                @if($collaboration->deliverable_url)
                                <tr>
                                    <td colspan="2" style="padding: 16px 0 0 0;">
                                        <a href="{{ $collaboration->deliverable_url }}"
                                           style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #6366f1; text-decoration: none; font-weight: 600; font-size: 14px;"
                                           target="_blank">
                                            View Deliverable →
                                        </a>
                                    </td>
                                </tr>
                                @endif
                            </table>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td height="32" style="height: 32px; line-height: 32px;"></td>
        </tr>

        <!-- Action Required Notice -->
        <tr>
            <td style="padding: 0px 48px;">
                <table cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr>
                        <td style="padding: 20px; background-color: #FEF3C7; border-radius: 12px; border-left: 4px solid #F59E0B;">
                            <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #92400E; font-size: 14px; line-height: 1.6; margin: 0; font-weight: 500;">
                                <strong>⚡ Action Required:</strong> Please review the deliverable within 3 days. Approving it will release the payment to the creator. If revisions are needed, you can request changes.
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
                                Review Deliverable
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
                    Thank you for your prompt attention!<br>
                    <span style="font-weight: 600; color: #000000;">The {{ config('app.name') }} Team</span>
                </p>
            </td>
        </tr>

        <tr>
            <td height="48" style="height: 48px; line-height: 48px;"></td>
        </tr>
    </table>
@endsection
