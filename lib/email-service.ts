import { render } from '@react-email/render';
import { OtpVerificationEmail } from '@/emails/otp-verification';
import { PasswordResetEmail } from '@/emails/password-reset';
import { WelcomeCustomerEmail } from '@/emails/welcome-customer';
import { WelcomeVendorEmail } from '@/emails/welcome-vendor';
import { VendorApprovedEmail } from '@/emails/vendor-approved';

const EMAIL_API_URL = process.env.MMD_EMAIL_API_URL || 'http://localhost:8000/wp-json/mmd-email/v1';
const EMAIL_API_SECRET = process.env.MMD_EMAIL_API_SECRET || '';

export interface SendEmailResponse {
  success: boolean;
  message: string;
  email_id?: string;
}

/**
 * Send email via WordPress Email Service Plugin
 */
async function sendEmail(
  type: string,
  to: string,
  subject: string,
  html: string,
  data: Record<string, string | number | boolean>
): Promise<SendEmailResponse> {
  try {
    const response = await fetch(`${EMAIL_API_URL}/send`, {
      method: 'POST',
      headers: {
        'Content-Type': 'application/json',
        'X-Email-API-Key': EMAIL_API_SECRET,
      },
      body: JSON.stringify({
        type,
        to,
        subject,
        html,
        data,
      }),
    });

    if (!response.ok) {
      const error = await response.json();
      throw new Error(error.message || 'Failed to send email');
    }

    return await response.json();
  } catch (error) {
    console.error('Email service error:', error);
    throw error;
  }
}

/**
 * Send OTP verification email
 */
export async function sendOtpEmail(
  email: string,
  otp: string,
  userName?: string
): Promise<SendEmailResponse> {
  const html = await render(
    OtpVerificationEmail({ otp, userName, expiryMinutes: 15 })
  );

  return sendEmail(
    'otp_verification',
    email,
    'Your Verification Code - MyMedDevices',
    html,
    { otp, userName: userName || '' }
  );
}

/**
 * Send password reset email
 */
export async function sendPasswordResetEmail(
  email: string,
  resetUrl: string,
  userName?: string
): Promise<SendEmailResponse> {
  const html = await render(
    PasswordResetEmail({ resetUrl, userName, expiryHours: 1 })
  );

  return sendEmail(
    'password_reset',
    email,
    'Reset Your Password - MyMedDevices',
    html,
    { userName: userName || '' }
  );
}

/**
 * Send welcome email to customer
 */
export async function sendWelcomeCustomerEmail(
  email: string,
  userName: string,
  dashboardUrl?: string
): Promise<SendEmailResponse> {
  const html = await render(
    WelcomeCustomerEmail({ userName, dashboardUrl })
  );

  return sendEmail(
    'welcome_customer',
    email,
    `Welcome to ${process.env.NEXT_PUBLIC_COMPANY_NAME || 'MyMedDevices'}!`,
    html,
    { userName }
  );
}

/**
 * Send welcome email to vendor (pending approval)
 */
export async function sendWelcomeVendorEmail(
  email: string,
  userName: string,
  companyName: string
): Promise<SendEmailResponse> {
  const html = await render(
    WelcomeVendorEmail({ userName, companyName })
  );

  return sendEmail(
    'welcome_vendor',
    email,
    'Vendor Application Received - MyMedDevices',
    html,
    { userName, companyName }
  );
}

/**
 * Send vendor approved email
 */
export async function sendVendorApprovedEmail(
  email: string,
  userName: string,
  companyName: string,
  dashboardUrl?: string
): Promise<SendEmailResponse> {
  const html = await render(
    VendorApprovedEmail({ userName, companyName, dashboardUrl })
  );

  return sendEmail(
    'vendor_approved',
    email,
    'Congratulations! Your Vendor Account is Approved - MyMedDevices',
    html,
    { userName, companyName }
  );
}

/**
 * Preview email in development (returns HTML)
 * Note: render() is synchronous in React Email
 */
export async function previewOtpEmail(otp: string, userName?: string): Promise<string> {
  return await render(OtpVerificationEmail({ otp, userName }));
}

export async function previewPasswordResetEmail(resetUrl: string, userName?: string): Promise<string> {
  return await render(PasswordResetEmail({ resetUrl, userName }));
}

export async function previewWelcomeCustomerEmail(userName: string, dashboardUrl?: string): Promise<string> {
  return await render(WelcomeCustomerEmail({ userName, dashboardUrl }));
}

export async function previewWelcomeVendorEmail(userName: string, companyName: string): Promise<string> {
  return await render(WelcomeVendorEmail({ userName, companyName }));
}

export async function previewVendorApprovedEmail(userName: string, companyName: string, dashboardUrl?: string): Promise<string> {
  return await render(VendorApprovedEmail({ userName, companyName, dashboardUrl }));
}
