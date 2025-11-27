'use client';

import { useState, useEffect } from 'react';
import { 
  previewOtpEmail, 
  previewPasswordResetEmail, 
  previewWelcomeCustomerEmail,
  previewWelcomeVendorEmail,
  previewVendorApprovedEmail
} from '@/lib/email-service';

const emailTemplates = [
  {
    id: 'otp',
    name: 'OTP Verification',
    render: () => previewOtpEmail('123456', 'John Doe'),
  },
  {
    id: 'password-reset',
    name: 'Password Reset',
    render: () => previewPasswordResetEmail('https://mymeddevices.com/reset-password?token=abc123', 'Jane Smith'),
  },
  {
    id: 'welcome-customer',
    name: 'Welcome Customer',
    render: () => previewWelcomeCustomerEmail('John Doe', 'https://mymeddevices.com/dashboard'),
  },
  {
    id: 'welcome-vendor',
    name: 'Welcome Vendor',
    render: () => previewWelcomeVendorEmail('Jane Smith', 'Acme Medical Corp'),
  },
  {
    id: 'vendor-approved',
    name: 'Vendor Approved',
    render: () => previewVendorApprovedEmail('Jane Smith', 'Acme Medical Corp', 'https://mymeddevices.com/vendor-dashboard'),
  },
];

export default function EmailPreviewPage() {
  const [selectedTemplate, setSelectedTemplate] = useState(emailTemplates[0]);
  const [htmlContent, setHtmlContent] = useState<string>('');
  const [isLoading, setIsLoading] = useState(true);

  useEffect(() => {
    async function loadTemplate() {
      setIsLoading(true);
      const html = await selectedTemplate.render();
      setHtmlContent(html);
      setIsLoading(false);
    }
    loadTemplate();
  }, [selectedTemplate]);

  const handleTemplateChange = (template: typeof emailTemplates[0]) => {
    setSelectedTemplate(template);
  };

  return (
    <div className="min-h-screen bg-background p-8">
      <div className="max-w-7xl mx-auto">
        <div className="mb-8">
          <h1 className="text-4xl font-bold text-foreground mb-2">Email Template Preview</h1>
          <p className="text-muted-foreground">Preview all email templates with your brand colors</p>
        </div>

        <div className="grid grid-cols-1 lg:grid-cols-4 gap-6">
          <div className="lg:col-span-1">
            <div className="bg-card rounded-lg border border-border p-4">
              <h2 className="font-semibold text-lg mb-4">Templates</h2>
              <div className="space-y-2">
                {emailTemplates.map((template) => (
                  <button
                    key={template.id}
                    onClick={() => handleTemplateChange(template)}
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
            </div>
          </div>

          <div className="lg:col-span-3">
            <div className="bg-card rounded-lg border border-border p-6">
              <div className="flex items-center justify-between mb-4">
                <h2 className="font-semibold text-lg">{selectedTemplate.name}</h2>
                <button
                  onClick={() => {
                    const blob = new Blob([htmlContent], { type: 'text/html' });
                    const url = URL.createObjectURL(blob);
                    const a = document.createElement('a');
                    a.href = url;
                    a.download = `${selectedTemplate.id}.html`;
                    a.click();
                  }}
                  className="px-4 py-2 bg-secondary text-secondary-foreground rounded-md hover:bg-secondary/90 transition-colors text-sm"
                >
                  Download HTML
                </button>
              </div>

              <div className="bg-background border border-border rounded-lg overflow-hidden">
                {isLoading ? (
                  <div className="w-full h-[800px] flex items-center justify-center bg-muted">
                    <div className="text-center">
                      <div className="animate-spin rounded-full h-12 w-12 border-b-2 border-primary mx-auto mb-4"></div>
                      <p className="text-muted-foreground">Loading email template...</p>
                    </div>
                  </div>
                ) : (
                  <iframe
                    srcDoc={htmlContent}
                    className="w-full h-[800px] bg-white"
                    title="Email Preview"
                    sandbox="allow-same-origin"
                  />
                )}
              </div>
            </div>
          </div>
        </div>
      </div>
    </div>
  );
}
