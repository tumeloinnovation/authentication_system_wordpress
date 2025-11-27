import { Heading, Text } from '@react-email/components';
import { EmailLayout } from './_components/email-layout';
import { EmailSection } from './_components/email-section';
import { colors, fonts, fontSize } from './_components/email-styles';

interface WelcomeVendorEmailProps {
  userName: string;
  companyName: string;
}

export function WelcomeVendorEmail({
  userName = 'Jane',
  companyName = 'Acme Medical Corp',
}: WelcomeVendorEmailProps) {
  return (
    <EmailLayout preview="Vendor application received - Under review">
      <EmailSection>
        <Heading style={heading}>Vendor Application Received</Heading>
        <Text style={text}>Hi {userName},</Text>
        <Text style={text}>
          Thank you for applying to become a vendor on MyMedDevices! We've received your application for <strong>{companyName}</strong> and our team is reviewing it.
        </Text>
      </EmailSection>

      <div style={statusBox}>
        <Text style={statusText}>📋 Application Status: <strong>Under Review</strong></Text>
      </div>

      <EmailSection>
        <Heading style={subheading}>What Happens Next?</Heading>
        <Text style={text}>
          Our verification team will review your application within <strong>2-3 business days</strong>. We'll verify:
        </Text>
        <Text style={listItem}>
          <span style={bullet}>•</span> Company information and documentation
        </Text>
        <Text style={listItem}>
          <span style={bullet}>•</span> Business credentials and certifications
        </Text>
        <Text style={listItem}>
          <span style={bullet}>•</span> Compliance with medical device industry standards
        </Text>
        <Text style={listItem}>
          <span style={bullet}>•</span> VAT/Tax information verification
        </Text>
      </EmailSection>

      <EmailSection>
        <Text style={text}>
          You'll receive an email notification once your application has been reviewed. If we need any additional information, we'll reach out to you directly.
        </Text>
        <Text style={helpText}>
          Questions about the vendor application process? Contact our vendor support team for assistance.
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

const statusBox = {
  backgroundColor: '#EFF6FF',
  border: `2px solid ${colors.info}`,
  borderRadius: '8px',
  padding: '20px',
  margin: '24px 0',
  textAlign: 'center' as const,
};

const statusText = {
  fontSize: fontSize.lg,
  color: colors.text,
  fontFamily: fonts.sans,
  margin: '0',
};

const listItem = {
  ...text,
  margin: '0 0 12px 0',
  paddingLeft: '8px',
};

const bullet = {
  color: colors.primary,
  marginRight: '8px',
  fontWeight: '600',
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

export default WelcomeVendorEmail;
