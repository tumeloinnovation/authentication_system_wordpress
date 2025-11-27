import { Heading, Text } from '@react-email/components';
import { EmailLayout } from './_components/email-layout';
import { EmailCodeBox } from './_components/email-code-box';
import { EmailSection } from './_components/email-section';
import { colors, fonts, fontSize } from './_components/email-styles';

interface OtpVerificationEmailProps {
  otp: string;
  userName?: string;
  expiryMinutes?: number;
}

export function OtpVerificationEmail({
  otp = '123456',
  userName = 'there',
  expiryMinutes = 15,
}: OtpVerificationEmailProps) {
  return (
    <EmailLayout preview={`Your verification code is ${otp}`}>
      <EmailSection>
        <Heading style={heading}>Verify Your Email</Heading>
        <Text style={text}>Hi {userName},</Text>
        <Text style={text}>
          Thank you for signing up with MyMedDevices! Please use the verification code below to complete your registration:
        </Text>
      </EmailSection>

      <EmailCodeBox code={otp} />

      <EmailSection>
        <Text style={text}>
          This code will expire in <strong>{expiryMinutes} minutes</strong>.
        </Text>
        <Text style={warningText}>
          If you didn't request this code, please ignore this email or contact our support team if you have concerns.
        </Text>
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

export default OtpVerificationEmail;
