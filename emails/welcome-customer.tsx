import { Heading, Text } from '@react-email/components';
import { EmailLayout } from './_components/email-layout';
import { EmailButton } from './_components/email-button';
import { EmailSection } from './_components/email-section';
import { colors, fonts, fontSize } from './_components/email-styles';

interface WelcomeCustomerEmailProps {
  userName: string;
  dashboardUrl?: string;
}

export function WelcomeCustomerEmail({
  userName = 'John',
  dashboardUrl = 'https://mymeddevices.com/dashboard',
}: WelcomeCustomerEmailProps) {
  const companyName = process.env.NEXT_PUBLIC_COMPANY_NAME || 'MyMedDevices';
  
  return (
    <EmailLayout preview={`Welcome to ${companyName}! 🎉`}>
      <EmailSection>
        <Heading style={heading}>Welcome to MyMedDevices! 🎉</Heading>
        <Text style={text}>Hi {userName},</Text>
        <Text style={text}>
          Thank you for joining MyMedDevices! Your account has been successfully created and you're all set to explore our platform for medical devices and healthcare solutions.
        </Text>
      </EmailSection>

      <EmailSection>
        <Heading style={subheading}>What You Can Do Now:</Heading>
        <Text style={listItem}>
          <span style={bullet}>✓</span> Browse our comprehensive catalog of medical devices
        </Text>
        <Text style={listItem}>
          <span style={bullet}>✓</span> Connect with verified and trusted vendors
        </Text>
        <Text style={listItem}>
          <span style={bullet}>✓</span> Manage your orders and track deliveries
        </Text>
        <Text style={listItem}>
          <span style={bullet}>✓</span> Update your profile and preferences
        </Text>
      </EmailSection>

      <div style={buttonContainer}>
        <EmailButton href={dashboardUrl}>Go to Dashboard</EmailButton>
      </div>

      <EmailSection>
        <Text style={helpText}>
          Need help getting started? Visit our Help Center or contact our support team at any time.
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

const subheading = {
  fontSize: fontSize.xl,
  fontWeight: '600',
  color: colors.text,
  margin: '0 0 16px 0',
  fontFamily: fonts.sans,
};

const text = {
  fontSize: fontSize.base,
  lineHeight: '26px',
  color: colors.text,
  margin: '0 0 16px 0',
  fontFamily: fonts.sans,
};

const listItem = {
  ...text,
  margin: '0 0 12px 0',
  paddingLeft: '8px',
};

const bullet = {
  color: colors.success,
  marginRight: '8px',
  fontWeight: '600',
};

const buttonContainer = {
  textAlign: 'center' as const,
  margin: '32px 0',
};

const helpText = {
  ...text,
  fontSize: fontSize.sm,
  color: colors.textLight,
  marginTop: '32px',
  textAlign: 'center' as const,
  padding: '16px',
  backgroundColor: colors.background,
  borderRadius: '8px',
};

export default WelcomeCustomerEmail;
