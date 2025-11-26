# MyMedDevices Authentication System

A complete authentication system built with Next.js 15 (frontend) and WordPress REST API (backend) featuring OTP email verification, multi-step registration, and role-based access control.

## Features

### 🔐 Authentication
- **Multi-step Registration Flow**: Email verification → OTP confirmation → Profile completion
- **Separate Vendor Registration**: Additional business fields for vendor accounts
- **Login/Logout**: JWT token-based authentication
- **Password Reset**: Forgot password with email reset link
- **OTP Verification**: 6-digit code sent via email (15-minute expiration)

### 👥 User Management
- **Role-based Access**: Customer, Vendor (Seller), and Admin roles
- **Protected Routes**: Dashboard accessible only when authenticated
- **User Profiles**: First name, last name, phone, email
- **Vendor Profiles**: Company name, VAT number, verification status

### 🎨 UI/UX
- **Modern Design**: Built with Tailwind CSS and shadcn/ui components
- **Responsive**: Mobile-first design with lg breakpoints
- **Toast Notifications**: Real-time feedback with Sonner
- **Loading States**: Spinners and disabled buttons during API calls
- **Form Validation**: Client-side validation with error messages

## Tech Stack

### Frontend
- **Framework**: Next.js 15.5.6 (App Router with Turbopack)
- **Language**: TypeScript 5
- **Styling**: Tailwind CSS 4
- **UI Components**: shadcn/ui (Radix UI primitives)
- **Notifications**: Sonner (toast notifications)
- **State Management**: React Context API + hooks

### Backend
- **Platform**: WordPress with custom plugin
- **API**: REST API (namespace: `auth/v1`)
- **Authentication**: JWT tokens
- **Email**: WordPress wp_mail() function
- **Database**: WordPress user meta for extended fields

## Project Structure

```
authentication_test/
├── app/                          # Next.js app directory
│   ├── dashboard/               # Protected dashboard
│   ├── forgot-password/         # Password reset request
│   ├── login/                   # Login page
│   ├── otp/                     # OTP verification (standalone)
│   ├── reset-password/          # Password reset form
│   ├── signup/                  # Customer registration
│   ├── vendor-signup/           # Vendor registration
│   └── page.tsx                 # Home (redirects to login/dashboard)
├── components/                   # React components
│   ├── ui/                      # shadcn/ui components
│   ├── complete-registration-form.tsx
│   ├── complete-vendor-registration-form.tsx
│   ├── email-verification-form.tsx
│   ├── login-form.tsx
│   └── otp-form.tsx
├── lib/                         # Utilities
│   ├── api.ts                   # API client with TypeScript types
│   ├── auth-context.tsx         # Authentication context & hooks
│   └── utils.ts                 # Utility functions
└── Auth_System/                 # WordPress plugin
    ├── auth-plugin.php          # Main plugin file
    └── includes/                # Plugin classes
        ├── class-auth-api.php   # REST API endpoints
        ├── class-auth-user.php  # User management
        ├── class-auth-utils.php # Utility functions
        ├── class-auth-roles.php # Role management
        ├── class-auth-settings.php
        └── class-auth-logger.php
```

## Setup Instructions

### Prerequisites
- Node.js 20+ and pnpm
- WordPress 6.0+ installation
- PHP 7.4+

### 1. Environment Configuration

Create `.env.local` in the project root:

```env
# WordPress API Configuration
NEXT_PUBLIC_WORDPRESS_API_URL=http://your-wordpress-site.com/wp-json/auth/v1
NEXT_PUBLIC_WORDPRESS_BASE_URL=http://your-wordpress-site.com

# Site Configuration
NEXT_PUBLIC_SITE_NAME=MyMedDevices
NEXT_PUBLIC_SITE_URL=http://localhost:3000

# Cookie Configuration (for httpOnly cookies)
JWT_SECRET=your-jwt-secret-key-here-change-in-production
COOKIE_DOMAIN=localhost
```

### 2. WordPress Plugin Installation

1. Copy the `Auth_System` directory to `wp-content/plugins/`
2. Activate the plugin in WordPress admin
3. The plugin will automatically:
   - Create custom user roles
   - Register REST API endpoints
   - Generate JWT secret key

### 3. Frontend Setup

```bash
# Install dependencies
pnpm install

# Run development server
pnpm dev

# Build for production
pnpm build

# Start production server
pnpm start
```

## Registration Flow

### Customer Registration
1. **Email Entry** (`/signup`)
   - User enters email address
   - System sends 6-digit OTP code

2. **OTP Verification**
   - User enters OTP code received via email
   - Code expires after 15 minutes
   - Can resend OTP if needed

3. **Profile Completion**
   - First name, last name
   - Phone number
   - Password (min 8 chars with uppercase, lowercase, numbers)
   - Account created and user logged in

### Vendor Registration
1. **Email Entry** (`/vendor-signup`)
   - Same OTP verification process

2. **Business Profile**
   - Personal: First name, last name, phone
   - Business: Company name, VAT/Tax number
   - Account created with 'pending' verification status
   - Admin must approve vendor before they can sell

## API Endpoints

All endpoints are available at: `{WORDPRESS_URL}/wp-json/auth/v1`

### Public Endpoints
- `POST /send-otp` - Send OTP to email
- `POST /verify-otp` - Verify OTP code
- `POST /resend-otp` - Resend OTP
- `POST /login` - User login
- `POST /register` - Customer registration
- `POST /vendor` - Vendor registration
- `POST /forgot-password` - Request password reset
- `POST /reset-password` - Reset password with token

### Protected Endpoints (Require Authentication)
- `GET /user` - Get current user data
- `PUT /user` - Update user profile
- `POST /logout` - Logout user
- `GET /validate-token` - Validate JWT token

### Vendor Endpoints
- `GET /vendor` - Get vendor profile
- `PUT /vendor` - Update vendor profile

### Admin Endpoints
- `POST /vendor/{id}/verify` - Approve vendor
- `POST /vendor/{id}/reject` - Reject vendor
- `GET /vendors/pending` - List pending vendors
- `GET /vendors` - List all vendors
- `GET /logs` - View authentication logs
- `POST /logs/clear` - Clear logs

## Authentication Context

Use the `useAuth` hook throughout your app:

```tsx
import { useAuth } from '@/lib/auth-context';

function MyComponent() {
  const { user, loading, isAuthenticated, login, logout } = useAuth();

  if (loading) return <div>Loading...</div>;
  if (!isAuthenticated) return <div>Please login</div>;

  return <div>Welcome {user.display_name}!</div>;
}
```

## API Client Usage

```tsx
import { apiClient } from '@/lib/api';

// Send OTP
await apiClient.sendOtp('user@example.com', 'registration');

// Verify OTP
await apiClient.verifyOtp('user@example.com', '123456');

// Register user
await apiClient.register({
  email: 'user@example.com',
  password: 'SecurePass123',
  first_name: 'John',
  last_name: 'Doe',
  phone: '+1234567890',
});

// Login
await apiClient.login('user@example.com', 'SecurePass123');
```

## Security Features

- **JWT Tokens**: Secure token-based authentication
- **OTP Expiration**: Codes expire after 15 minutes
- **Rate Limiting**: Login attempts limited (5 per 15 minutes)
- **Password Validation**: Enforced complexity requirements
- **Email Verification**: Required before registration
- **httpOnly Cookies**: Support for secure cookie storage (configured)
- **CORS Headers**: Configurable cross-origin support

## Password Requirements

- Minimum 8 characters
- At least one uppercase letter
- At least one lowercase letter
- At least one number

## Development

```bash
# Run development server with Turbopack
pnpm dev

# Type checking
pnpm tsc --noEmit

# Linting
pnpm lint

# Build
pnpm build
```

## Troubleshooting

### OTP Emails Not Sending
- Check WordPress email configuration
- Verify SMTP settings if using external mail service
- Check spam folder
- Review logs in WordPress debug.log

### CORS Issues
- Update CORS settings in WordPress plugin settings
- Add your frontend URL to allowed origins
- Ensure credentials are included in fetch requests

### Token Validation Fails
- Check JWT secret is consistent
- Verify token format (Bearer token)
- Check token expiration (7 days default)

## Next Steps

### Recommended Enhancements
1. **httpOnly Cookie Implementation**: Server-side Next.js API routes for cookie management
2. **Email Templates**: Custom HTML email templates for OTP
3. **SMS Integration**: Alternative to email OTP
4. **2FA**: Optional two-factor authentication
5. **Social Login**: OAuth integration (Google, GitHub, etc.)
6. **Admin Dashboard**: UI for managing users and vendors
7. **Rate Limiting UI**: Show remaining attempts
8. **Session Management**: Active sessions list and logout all devices

## License

This project is proprietary to MyMedDevices.

## Support

For issues or questions, please contact the development team.
