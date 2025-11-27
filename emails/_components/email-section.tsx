import { Section } from '@react-email/components';
import { spacing } from './email-styles';

interface EmailSectionProps {
  children: React.ReactNode;
  spacing?: 'sm' | 'md' | 'lg';
}

export function EmailSection({ children, spacing: spacingSize = 'md' }: EmailSectionProps) {
  const spacingMap = {
    sm: spacing.sm,
    md: spacing.lg,
    lg: spacing.xl,
  };

  return (
    <Section style={{ marginBottom: spacingMap[spacingSize] }}>
      {children}
    </Section>
  );
}
