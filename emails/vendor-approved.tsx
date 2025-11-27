import { Heading, Text } from '@react-email/components';
import { EmailLayout } from './_components/email-layout';
import { EmailButton } from './_components/email-button';
import { EmailSection } from './_components/email-section';
import { colors, fonts, fontSize } from './_components/email-styles';

interface VendorApprovedEmailProps {
  userName: string;
  companyName: string;
  dashboardUrl?: string;
}

export function VendorApprovedEmail({
  userName = 'Jane',
  companyName = 'Acme Medical Corp',
  dashboardUrl = 'https://mymeddevices.com/vendor-dashboard',
}: VendorApprovedEmailProps) {
  return (
    <EmailLayout preview="Congratulations! Your vendor account is approved 🎉">
      <EmailSection>
        <Heading style={heading}>🎉 Congratulations!</Heading>
        <Heading style={subheadingLarge}>Your Vendor Account is Approved</Heading>
        <Text style={text}>Hi {userName},</Text>
        <Text style={text}>
          Great news! Your vendor application for <strong>{companyName}</strong> has been approved. You can now start selling medical devices on the MyMedDevices platform!
        </Text>
      </EmailSection>

      <div style={successBox}>
        <Text style={successText}>✓ Account Status: <strong>Approved & Active</strong></Text>
      </div>

      <EmailSection>
        <Heading style={subheading}>Get Started in 4 Easy Steps:</Heading>
        <Text style={listItem}>
          <span style={number}>1</span> <strong>Set up your vendor profile</strong> with your company information and branding
        </Text>
        <Text style={listItem}>
          <span style={number}>2</span> <strong>Add your products</strong> to our medical device catalog
        </Text>
        <Text style={listItem}>
          <span style={number}>3</span> <strong>Configure shipping and payment</strong> options for your customers
        </Text>
        <Text style={listItem}>
          <span style={number}>4</span> <strong>Start receiving orders</strong> and grow your business
        </Text>
      </EmailSection>

      <div style={buttonContainer}>
        <EmailButton href={dashboardUrl}>Go to Vendor Dashboard</EmailButton>
      </div>

      <EmailSection>
        <div style={tipBox}>
          <Text style={tipTitle}>💡 Quick Tip</Text>
          <Text style={tipText}>
            Complete your profile and add at least 3 products within the first week to increase visibility and attract more customers.
          </Text>
        </div>
      </EmailSection>

      <EmailSection>
        <Text style={helpText}>
          Need assistance getting started? Check out our comprehensive Vendor Guide or contact our dedicated vendor support team.
        </Text>
      </EmailSection>
    </EmailLayout>
  );
}

const heading = {
  fontSize: fontSize['4xl'],
  fontWeight: '700',
  color: colors.success,
  margin: '0 0 8px 0',
  fontFamily: fonts.sans,
  lineHeight: '1.2',
  textAlign: 'center' as const,
};

const subheadingLarge = {
  fontSize: fontSize['2xl'],
  fontWeight: '600',
  color: colors.text,
  margin: '0 0 24px 0',
  fontFamily: fonts.sans,
  textAlign: 'center' as const,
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

const successBox = {
  backgroundColor: '#ECFDF5',
  border: `2px solid ${colors.success}`,
  borderRadius: '8px',
  padding: '20px',
  margin: '24px 0',
  textAlign: 'center' as const,
};

const successText = {
  fontSize: fontSize.lg,
  color: colors.text,
  fontFamily: fonts.sans,
  margin: '0',
};

const listItem = {
  ...text,
  margin: '0 0 16px 0',
  paddingLeft: '8px',
};

const number = {
  display: 'inline-block',
  width: '28px',
  height: '28px',
  lineHeight: '28px',
  textAlign: 'center' as const,
  backgroundColor: colors.primary,
  color: colors.white,
  borderRadius: '50%',
  marginRight: '12px',
  fontWeight: '700',
  fontSize: fontSize.sm,
};

const buttonContainer = {
  textAlign: 'center' as const,
  margin: '32px 0',
};

const tipBox = {
  backgroundColor: '#FFF7ED',
  border: `1px solid ${colors.primary}`,
  borderRadius: '8px',
  padding: '20px',
  margin: '24px 0',
};

const tipTitle = {
  fontSize: fontSize.base,
  fontWeight: '600',
  color: colors.text,
  fontFamily: fonts.sans,
  margin: '0 0 8px 0',
};

const tipText = {
  fontSize: fontSize.sm,
  color: colors.text,
  fontFamily: fonts.sans,
  margin: '0',
  lineHeight: '22px',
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

export default VendorApprovedEmail;
