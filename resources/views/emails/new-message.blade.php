@extends('emails.layout')

@section("title", "New Message from {{ $message->sender->name }} - {{ config('app.name') }}")

@section('preview-text')
{{ $message->sender->name }}: {{ Str::limit($message->content, 100) }}
@endsection

@section('main-content')
    <table role="presentation" class="table-content" cellspacing="0" width="600" cellpadding="0" border="0" align="center">
        <tr>
            <td height="48" style="height: 48px; line-height: 48px;"></td>
        </tr>

        <!-- Header -->
        <tr>
            <td style="padding: 0px 48px;" align="center">
                <div style="font-size: 48px; margin-bottom: 16px;">💬</div>
                <h1 style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #000000; font-size: 32px; font-weight: 700; line-height: 1.2; margin: 0 0 16px 0; text-align: center;">
                    New Message
                </h1>
                <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #6B7280; font-size: 18px; line-height: 1.6; margin: 0; text-align: center; font-weight: 400;">
                    From {{ $message->sender->name }}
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
                    Hi {{ $message->recipient->name }},
                </p>
                <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #374151; font-size: 16px; line-height: 1.6; margin: 0 0 32px 0; font-weight: 400;">
                    You have a new message from <strong style="color: #6366f1;">{{ $message->sender->name }}</strong> ({{ $message->sender->display_username }}).
                </p>
            </td>
        </tr>

        <!-- Message Preview -->
        <tr>
            <td style="padding: 0px 48px;">
                <table cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr>
                        <td style="padding: 24px; background-color: #F9FAFB; border-radius: 12px; border-left: 4px solid #6366f1;">
                            <table cellspacing="0" cellpadding="0" border="0" width="100%">
                                <tr>
                                    <td style="padding-bottom: 12px;">
                                        <table cellspacing="0" cellpadding="0" border="0">
                                            <tr>
                                                <td style="padding-right: 12px; vertical-align: middle;">
                                                    <div style="width: 40px; height: 40px; border-radius: 50%; background-color: #6366f1; display: flex; align-items: center; justify-content: center; color: #FFFFFF; font-size: 18px; font-weight: 700; font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif;">
                                                        {{ strtoupper(substr($message->sender->name, 0, 1)) }}
                                                    </div>
                                                </td>
                                                <td style="vertical-align: middle;">
                                                    <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #111827; font-size: 16px; font-weight: 600; margin: 0; line-height: 1.2;">
                                                        {{ $message->sender->name }}
                                                    </p>
                                                    <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #6B7280; font-size: 13px; margin: 4px 0 0 0; line-height: 1.2;">
                                                        {{ $message->created_at->format('M d, Y h:i A') }}
                                                    </p>
                                                </td>
                                            </tr>
                                        </table>
                                    </td>
                                </tr>
                                <tr>
                                    <td style="padding-top: 16px; border-top: 1px solid #E5E7EB;">
                                        <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #374151; font-size: 15px; line-height: 1.6; margin: 0; white-space: pre-wrap; word-wrap: break-word;">{{ Str::limit($message->content, 150) }}</p>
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

        <!-- Context Info (if related to collaboration) -->
        @if($collaboration ?? false)
        <tr>
            <td style="padding: 0px 48px;">
                <table cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr>
                        <td style="padding: 16px 20px; background-color: #F0F9FF; border-radius: 12px; border-left: 4px solid #3B82F6;">
                            <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #374151; font-size: 14px; line-height: 1.6; margin: 0; font-weight: 500;">
                                <strong>💼 About:</strong> {{ $collaboration->campaign->title }} - {{ $collaboration->service->title }}
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td height="32" style="height: 32px; line-height: 32px;"></td>
        </tr>
        @endif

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
                                Reply
                            </a>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td height="40" style="height: 40px; line-height: 40px;"></td>
        </tr>

        <!-- Notification Settings -->
        <tr>
            <td style="padding: 0px 48px;">
                <table cellspacing="0" cellpadding="0" border="0" width="100%">
                    <tr>
                        <td style="padding: 16px 20px; background-color: #FEF3C7; border-radius: 12px; border-left: 4px solid #F59E0B;">
                            <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #92400E; font-size: 13px; line-height: 1.6; margin: 0; font-weight: 500;">
                                <strong>📧 Tip:</strong> You can adjust your email notification preferences in your account settings to control when you receive message alerts.
                            </p>
                        </td>
                    </tr>
                </table>
            </td>
        </tr>

        <tr>
            <td height="32" style="height: 32px; line-height: 32px;"></td>
        </tr>

        <!-- Closing -->
        <tr>
            <td style="padding: 0px 48px;" align="left">
                <p style="font-family: -apple-system, BlinkMacSystemFont, 'Segoe UI', 'Roboto', 'Helvetica Neue', Arial, sans-serif; color: #374151; font-size: 16px; line-height: 1.6; margin: 0; font-weight: 400;">
                    Happy collaborating!<br>
                    <span style="font-weight: 600; color: #000000;">The {{ config('app.name') }} Team</span>
                </p>
            </td>
        </tr>

        <tr>
            <td height="48" style="height: 48px; line-height: 48px;"></td>
        </tr>
    </table>
@endsection
