import { Button } from '@react-email/components';
import { colors, spacing, borderRadius, fonts, fontSize } from './email-styles';

interface EmailButtonProps {
  href: string;
  children: React.ReactNode;
  variant?: 'primary' | 'secondary';
}

export function EmailButton({ href, children, variant = 'primary' }: EmailButtonProps) {
  const buttonStyle = variant === 'primary' ? primaryButton : secondaryButton;
  
  return (
    <Button href={href} style={buttonStyle}>
      {children}
    </Button>
  );
}

const baseButton = {
  borderRadius: borderRadius.md,
  fontSize: fontSize.base,
  fontWeight: '600',
  textDecoration: 'none',
  textAlign: 'center' as const,
  display: 'inline-block',
  padding: '14px 40px',
  fontFamily: fonts.sans,
  lineHeight: '1',
  cursor: 'pointer',
  margin: `${spacing.lg} 0`,
};

const primaryButton = {
  ...baseButton,
  backgroundColor: colors.primary,
  color: colors.white,
};

const secondaryButton = {
  ...baseButton,
  backgroundColor: colors.secondary,
  color: colors.white,
};
