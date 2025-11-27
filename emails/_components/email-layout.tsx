import { Html, Head, Body, Container, Section, Preview } from '@react-email/components';
import { EmailHeader } from './email-header';
import { EmailFooter } from './email-footer';
import { colors, fonts } from './email-styles';

interface EmailLayoutProps {
  children: React.ReactNode;
  preview?: string;
}

export function EmailLayout({ children, preview }: EmailLayoutProps) {
  return (
    <Html>
      <Head />
      {preview && <Preview>{preview}</Preview>}
      <Body style={main}>
        <Container style={container}>
          <EmailHeader />
          <Section style={content}>
            {children}
          </Section>
          <EmailFooter />
        </Container>
      </Body>
    </Html>
  );
}

const main = {
  backgroundColor: colors.background,
  fontFamily: fonts.sans,
  WebkitFontSmoothing: 'antialiased' as const,
  MozOsxFontSmoothing: 'grayscale' as const,
};

const container = {
  margin: '0 auto',
  padding: '20px 0',
  maxWidth: '600px',
};

const content = {
  backgroundColor: colors.white,
  borderRadius: '12px',
  padding: '40px 32px',
  border: `1px solid ${colors.border}`,
};
