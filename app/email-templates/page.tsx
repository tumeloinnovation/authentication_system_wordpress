'use client';

import { useState } from 'react';
import { OtpVerificationEmail } from '@/emails/otp-verification';
import { PasswordResetEmail } from '@/emails/password-reset';
import { WelcomeCustomerEmail } from '@/emails/welcome-customer';
import { WelcomeVendorEmail } from '@/emails/welcome-vendor';
import { VendorApprovedEmail } from '@/emails/vendor-approved';

const emailTemplates = [
  {
    id: 'otp',
    name: 'OTP Verification',
    component: <OtpVerificationEmail otp="123456" userName="John Doe" />,
  },
  {
    id: 'password-reset',
    name: 'Password Reset',
    component: <PasswordResetEmail 
      resetUrl="https://mymeddevices.com/reset-password?token=abc123" 
      userName="Jane Smith" 
    />,
  },
  {
    id: 'welcome-customer',
    name: 'Welcome Customer',
    component: <WelcomeCustomerEmail 
      userName="John Doe" 
      dashboardUrl="https://mymeddevices.com/dashboard" 
    />,
  },
  {
    id: 'welcome-vendor',
    name: 'Welcome Vendor',
    component: <WelcomeVendorEmail 
      userName="Jane Smith" 
      companyName="Acme Medical Corp" 
    />,
  },
  {
    id: 'vendor-approved',
    name: 'Vendor Approved',
    component: <VendorApprovedEmail 
      userName="Jane Smith" 
      companyName="Acme Medical Corp"
      dashboardUrl="https://mymeddevices.com/vendor-dashboard" 
    />,
  },
];

export default function EmailTemplatesPage() {
  const [selectedTemplate, setSelectedTemplate] = useState(emailTemplates[0]);

  return (
    <div className="min-h-screen bg-background p-8">
      <div className="max-w-7xl mx-auto">
        <div className="mb-8">
          <h1 className="text-4xl font-bold text-foreground mb-2">📧 Email Templates</h1>
          <p className="text-muted-foreground">
            Built with <a href="https://react.email" target="_blank" rel="noopener noreferrer" className="text-primary hover:underline font-semibold">React Email</a> - Direct component view
          </p>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-4 gap-6">
          <div className="lg:col-span-1">
            <div className="bg-card rounded-lg border border-border p-4">
              <h2 className="font-semibold text-lg mb-4">Templates</h2>
              <div className="space-y-2">
                {emailTemplates.map((template) => (
                  <button
                    key={template.id}
                    onClick={() => setSelectedTemplate(template)}
                    className={`w-full text-left px-4 py-3 rounded-md transition-colors ${
                      selectedTemplate.id === template.id
                        ? 'bg-primary text-primary-foreground'
                        : 'hover:bg-muted'
                    }`}
                  >
                    {template.name}
                  </button>
                ))}
              </div>

              <div className="mt-6 pt-6 border-t border-border">
                <h3 className="font-semibold mb-2 text-sm">React Email</h3>
                <ul className="text-xs text-muted-foreground space-y-1">
                  <li>✓ Html, Body, Container</li>
                  <li>✓ Button, Link, Text</li>
                  <li>✓ Heading, Hr, Img</li>
                  <li>✓ Your brand colors</li>
                </ul>
              </div>
            </div>
          </div>

          <div className="lg:col-span-3">
            <div className="bg-card rounded-lg border border-border p-6">
              <div className="mb-4">
                <h2 className="font-semibold text-lg">{selectedTemplate.name}</h2>
                <p className="text-sm text-muted-foreground">React Component View</p>
              </div>

              <div className="bg-background border border-border rounded-lg overflow-hidden">
                <div className="w-full bg-white">
                  {selectedTemplate.component}
                </div>
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
