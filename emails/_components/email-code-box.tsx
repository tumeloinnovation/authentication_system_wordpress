import { Section, Text } from '@react-email/components';
import { colors, spacing, borderRadius, fonts, fontSize } from './email-styles';

interface EmailCodeBoxProps {
  code: string;
}

export function EmailCodeBox({ code }: EmailCodeBoxProps) {
  return (
    <Section style={container}>
      <Text style={codeText}>{code}</Text>
    </Section>
  );
}

const container = {
  backgroundColor: '#FFF7ED', // Light orange background
  border: `3px solid ${colors.primary}`,
  borderRadius: borderRadius.lg,
  padding: `${spacing.xl} ${spacing.xxl}`,
  textAlign: 'center' as const,
  margin: `${spacing.xl} 0`,
};

const codeText = {
  fontSize: fontSize['5xl'],
  fontWeight: '700',
  letterSpacing: '12px',
  color: colors.primary,
  fontFamily: fonts.mono,
  margin: '0',
  lineHeight: '1',
};
