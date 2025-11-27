import { NextRequest, NextResponse } from 'next/server';
import { render } from '@react-email/render';
import { OtpVerificationEmail } from '@/emails/otp-verification';
import { PasswordResetEmail } from '@/emails/password-reset';
import { WelcomeCustomerEmail } from '@/emails/welcome-customer';
import { WelcomeVendorEmail } from '@/emails/welcome-vendor';
import { VendorApprovedEmail } from '@/emails/vendor-approved';

const EMAIL_API_SECRET = process.env.MMD_EMAIL_API_SECRET || '';

export async function POST(request: NextRequest) {
  try {
    // Verify API key
    const apiKey = request.headers.get('x-email-api-key') || request.headers.get('x-api-key');
    
    if (!apiKey || apiKey !== EMAIL_API_SECRET) {
      return NextResponse.json(
        { success: false, message: 'Unauthorized' },
        { status: 401 }
      );
    }

    const body = await request.json();
    const { type, data } = body;

    if (!type) {
      return NextResponse.json(
        { success: false, message: 'Email type is required' },
        { status: 400 }
      );
    }

    let html = '';
    let subject = '';

    // Render the appropriate email template
    switch (type) {
      case 'otp_verification':
        html = await render(
          OtpVerificationEmail({
            otp: data.otp,
            userName: data.userName,
            expiryMinutes: data.expiryMinutes || 15,
          })
        );
        subject = 'Your Verification Code - MyMedDevices';
        break;

      case 'password_reset':
        html = await render(
          PasswordResetEmail({
            resetUrl: data.resetUrl,
            userName: data.userName,
            expiryHours: data.expiryHours || 1,
          })
        );
        subject = 'Reset Your Password - MyMedDevices';
        break;

      case 'welcome_customer':
        html = await render(
          WelcomeCustomerEmail({
            userName: data.userName,
            dashboardUrl: data.dashboardUrl,
          })
        );
        subject = `Welcome to ${process.env.NEXT_PUBLIC_COMPANY_NAME || 'MyMedDevices'}!`;
        break;

      case 'welcome_vendor':
        html = await render(
          WelcomeVendorEmail({
            userName: data.userName,
            companyName: data.companyName,
          })
        );
        subject = 'Vendor Application Received - MyMedDevices';
        break;

      case 'vendor_approved':
        html = await render(
          VendorApprovedEmail({
            userName: data.userName,
            companyName: data.companyName,
            dashboardUrl: data.dashboardUrl,
          })
        );
        subject = 'Vendor Application Approved! 🎉';
        break;

      default:
        return NextResponse.json(
          { success: false, message: `Unknown email type: ${type}` },
          { status: 400 }
        );
    }

    return NextResponse.json({
      success: true,
      html,
      subject,
    });

  } catch (error) {
    console.error('Email render error:', error);
    return NextResponse.json(
      { success: false, message: 'Failed to render email template' },
      { status: 500 }
    );
  }
}
