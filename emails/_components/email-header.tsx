import { Section, Img, Heading } from '@react-email/components';
import { colors, spacing, fontSize } from './email-styles';

export function EmailHeader() {
  return (
    <Section style={header}>
      <Img
        src={`${process.env.NEXT_PUBLIC_SITE_URL || 'http://localhost:3000'}/email-assets/logo.png`}
        alt="MyMedDevices"
        width="180"
        height="auto"
        style={logo}
      />
    </Section>
  );
}

const header = {
  textAlign: 'center' as const,
  padding: `${spacing.lg} 0 ${spacing.md} 0`,
  borderBottom: `1px solid ${colors.border}`,
  marginBottom: spacing.xl,
};

const logo = {
  margin: '0 auto',
  display: 'block',
};
