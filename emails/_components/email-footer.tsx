import { Section, Text, Link, Hr } from '@react-email/components';
import { colors, spacing, fonts, fontSize } from './email-styles';

export function EmailFooter() {
  const companyName = process.env.NEXT_PUBLIC_COMPANY_NAME || 'MyMedDevices';
  const companyAddress = process.env.NEXT_PUBLIC_COMPANY_ADDRESS || '';
  const supportEmail = process.env.NEXT_PUBLIC_COMPANY_EMAIL || 'support@mymeddevices.com';
  const companyPhone = process.env.NEXT_PUBLIC_COMPANY_PHONE || '';

  return (
    <Section style={footer}>
      <Hr style={divider} />
      <Text style={footerText}>
        © {new Date().getFullYear()} {companyName}. All rights reserved.
      </Text>
      {companyAddress && (
        <Text style={footerText}>{companyAddress}</Text>
      )}
      {companyPhone && (
        <Text style={footerText}>Phone: {companyPhone}</Text>
      )}
      <Text style={footerText}>
        Need help? Contact us at{' '}
        <Link href={`mailto:${supportEmail}`} style={link}>
          {supportEmail}
        </Link>
      </Text>
      <Text style={footerTextSmall}>
        This is an automated message, please do not reply to this email.
      </Text>
    </Section>
  );
}

const footer = {
  textAlign: 'center' as const,
  padding: `${spacing.lg} 0`,
  marginTop: spacing.xxl,
};

const divider = {
  borderColor: colors.border,
  margin: `${spacing.xl} 0 ${spacing.lg} 0`,
};

const footerText = {
  fontSize: fontSize.xs,
  color: colors.textLight,
  lineHeight: '20px',
  margin: '4px 0',
  fontFamily: fonts.sans,
};

const footerTextSmall = {
  ...footerText,
  fontSize: '11px',
  color: colors.textMuted,
  marginTop: spacing.md,
};

const link = {
  color: colors.primary,
  textDecoration: 'none',
};
