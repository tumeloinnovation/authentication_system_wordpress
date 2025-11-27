# Email System Documentation

## Overview

This email system uses React Email components to create professional, branded HTML emails that are sent via a WordPress plugin through CPanel SMTP.

## Brand Colors

From `globals.css`:
- **Primary (Orange)**: `#de7429`
- **Secondary (Indigo)**: `#2c29de`
- **Success**: `#10B981`
- **Error**: `#EF4444`
- **Warning**: `#F59E0B`

## Email Templates

### 1. OTP Verification (`otp-verification.tsx`)
- **Purpose**: Email verification code during registration
- **Props**: `otp`, `userName`, `expiryMinutes`
- **Features**: Large OTP code display, expiry warning

### 2. Password Reset (`password-reset.tsx`)
- **Purpose**: Password reset link
- **Props**: `resetUrl`, `userName`, `expiryHours`
- **Features**: Prominent reset button, link fallback

### 3. Welcome Customer (`welcome-customer.tsx`)
- **Purpose**: Welcome new customer accounts
- **Props**: `userName`, `dashboardUrl`
- **Features**: Feature list, dashboard CTA

### 4. Welcome Vendor (`welcome-vendor.tsx`)
- **Purpose**: Vendor application received
- **Props**: `userName`, `companyName`
- **Features**: Status box, verification timeline

### 5. Vendor Approved (`vendor-approved.tsx`)
- **Purpose**: Vendor account approved
- **Props**: `userName`, `companyName`, `dashboardUrl`
- **Features**: Success celebration, getting started steps

## Preview Emails

### Start Preview Server
```bash
pnpm email:dev
```

Then open: http://localhost:3001

This shows all email templates with live reload - any changes you make to the templates will automatically refresh!

## Email Components

### Reusable Components (in `_components/`)

1. **EmailLayout** - Base wrapper with header/footer
2. **EmailHeader** - Logo and company name
3. **EmailFooter** - Company info, contact details
4. **EmailButton** - Branded CTA button
5. **EmailCodeBox** - Large OTP code display
6. **EmailSection** - Content spacing wrapper
7. **email-styles.ts** - Brand colors, fonts, spacing

## Usage in Code

```typescript
import { sendOtpEmail } from '@/lib/email-service';

// Send OTP email
await sendOtpEmail('user@example.com', '123456', 'John');

// Send password reset
await sendPasswordResetEmail('user@example.com', resetUrl, 'John');

// Send welcome email
await sendWelcomeCustomerEmail('user@example.com', 'John', dashboardUrl);
```

## Environment Variables

Required in `.env.local`:

```env
# Email Service
MMD_EMAIL_API_URL=http://localhost:8000/wp-json/mmd-email/v1
MMD_EMAIL_API_SECRET=your-secret-key

# Branding
NEXT_PUBLIC_COMPANY_NAME=MyMedDevices
NEXT_PUBLIC_COMPANY_EMAIL=support@mymeddevices.com
NEXT_PUBLIC_COMPANY_ADDRESS=Your Address
NEXT_PUBLIC_COMPANY_PHONE=+1 (555) 123-4567
NEXT_PUBLIC_SITE_URL=http://localhost:3000
```

## Logo Files

Located in: `public/email-assets/`
- `logo.png` - Standard resolution (180px width recommended)
- `logo-2x.png` - Retina resolution

Currently using: `logo-landscape.png` from `public/logos/`

## Development Workflow

1. **Preview emails**: `pnpm email:dev` (port 3001)
2. **Edit templates**: Changes auto-reload in preview
3. **Test sending**: Use WordPress plugin (next phase)
4. **Production**: Emails render server-side in WordPress

## Email Best Practices Implemented

✅ Mobile-responsive design  
✅ Dark mode compatible colors  
✅ Web-safe fonts with fallbacks  
✅ Alt text for images  
✅ Plain text fallback support  
✅ Security warnings for sensitive actions  
✅ Clear CTAs with buttons  
✅ Professional footer with contact info  
✅ Expiry notices for time-sensitive emails  

## Next Steps

1. Create WordPress Email Service Plugin
2. Configure CPanel SMTP settings
3. Integrate with Auth System plugin
4. Test email delivery
5. Monitor email logs

## Troubleshooting

### Preview server won't start
- Check port 3001 is available
- Run `pnpm install` to ensure dependencies are installed

### Emails not styled correctly
- Verify `email-styles.ts` colors match your brand
- Check that logo path is correct in `email-header.tsx`

### Images not loading in preview
- Ensure `NEXT_PUBLIC_SITE_URL` is set correctly
- Check logo files exist in `public/email-assets/`
