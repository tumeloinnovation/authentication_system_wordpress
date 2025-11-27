import { Heading, Text } from '@react-email/components';
import { EmailLayout } from './_components/email-layout';
import { EmailButton } from './_components/email-button';
import { EmailSection } from './_components/email-section';
import { colors, fonts, fontSize } from './_components/email-styles';

interface PasswordResetEmailProps {
  resetUrl: string;
  userName?: string;
  expiryHours?: number;
}

export function PasswordResetEmail({
  resetUrl = 'https://mymeddevices.com/reset-password?token=abc123',
  userName = 'there',
  expiryHours = 1,
}: PasswordResetEmailProps) {
  return (
    <EmailLayout preview="Reset your MyMedDevices password">
      <EmailSection>
        <Heading style={heading}>Reset Your Password</Heading>
        <Text style={text}>Hi {userName},</Text>
        <Text style={text}>
          We received a request to reset your password for your MyMedDevices account. Click the button below to create a new password:
        </Text>
      </EmailSection>

      <div style={buttonContainer}>
        <EmailButton href={resetUrl}>Reset Password</EmailButton>
      </div>

      <EmailSection>
        <Text style={text}>
          This link will expire in <strong>{expiryHours} hour{expiryHours !== 1 ? 's' : ''}</strong> for security reasons.
        </Text>
        <Text style={warningText}>
          If you didn't request a password reset, please ignore this email or contact our support team immediately if you have concerns about your account security.
        </Text>
        <Text style={linkText}>
          If the button doesn't work, copy and paste this link into your browser:
        </Text>
        <Text style={urlText}>{resetUrl}</Text>
      </EmailSection>
    </EmailLayout>
  );
}

const heading = {
  fontSize: fontSize['3xl'],
  fontWeight: '700',
  color: colors.text,
  margin: '0 0 24px 0',
  fontFamily: fonts.sans,
  lineHeight: '1.2',
};

const text = {
  fontSize: fontSize.base,
  lineHeight: '26px',
  color: colors.text,
  margin: '0 0 16px 0',
  fontFamily: fonts.sans,
};

const buttonContainer = {
  textAlign: 'center' as const,
  margin: '32px 0',
};

const warningText = {
  ...text,
  fontSize: fontSize.sm,
  color: colors.textLight,
  marginTop: '24px',
  padding: '16px',
  backgroundColor: '#FEF3C7',
  borderRadius: '8px',
  borderLeft: `4px solid ${colors.warning}`,
};

const linkText = {
  ...text,
  fontSize: fontSize.sm,
  marginTop: '24px',
  marginBottom: '8px',
  color: colors.textLight,
};

const urlText = {
  fontSize: fontSize.xs,
  color: colors.primary,
  wordBreak: 'break-all' as const,
  fontFamily: fonts.mono,
  padding: '12px',
  backgroundColor: colors.background,
  borderRadius: '6px',
  border: `1px solid ${colors.border}`,
};

export default PasswordResetEmail;
