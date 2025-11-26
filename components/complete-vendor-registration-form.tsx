'use client';

import { useState } from "react";
import { useRouter } from "next/navigation";
import { cn } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import {
  Field,
  FieldDescription,
  FieldGroup,
  FieldLabel,
} from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import { apiClient } from "@/lib/api";
import { toast } from "sonner";

export function CompleteVendorRegistrationForm({
  className,
  email,
  ...props
}: React.ComponentProps<"form"> & {
  email: string;
}) {
  const router = useRouter();
  const [loading, setLoading] = useState(false);
  const [formData, setFormData] = useState({
    firstName: "",
    lastName: "",
    phone: "",
    companyName: "",
    vatNumber: "",
    password: "",
    confirmPassword: "",
  });

  const handleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    setFormData((prev) => ({
      ...prev,
      [e.target.name]: e.target.value,
    }));
  };

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();

    if (formData.password !== formData.confirmPassword) {
      toast.error('Passwords do not match');
      return;
    }

    if (formData.password.length < 8) {
      toast.error('Password must be at least 8 characters long');
      return;
    }

    setLoading(true);

    try {
      const response = await apiClient.registerVendor({
        email,
        password: formData.password,
        first_name: formData.firstName,
        last_name: formData.lastName,
        phone: formData.phone,
        company_name: formData.companyName,
        vat_number: formData.vatNumber,
      });

      if (response.success && response.data) {
        localStorage.setItem('auth_token', response.data.token);
        toast.success('Vendor registration successful! Your account is pending approval.');
        router.push('/dashboard');
      } else {
        toast.error(response.message || 'Registration failed');
      }
    } finally {
      setLoading(false);
    }
  };

  return (
    <form className={cn("flex flex-col gap-6", className)} onSubmit={handleSubmit} {...props}>
      <FieldGroup>
        <div className="flex flex-col items-center gap-1 text-center">
          <h1 className="text-2xl font-bold">Complete vendor profile</h1>
          <p className="text-muted-foreground text-sm text-balance">
            Provide your business details to continue
          </p>
        </div>

        <div className="grid grid-cols-2 gap-4">
          <Field>
            <FieldLabel htmlFor="firstName">First Name</FieldLabel>
            <Input
              id="firstName"
              name="firstName"
              type="text"
              placeholder="John"
              value={formData.firstName}
              onChange={handleChange}
              required
              disabled={loading}
            />
          </Field>
          <Field>
            <FieldLabel htmlFor="lastName">Last Name</FieldLabel>
            <Input
              id="lastName"
              name="lastName"
              type="text"
              placeholder="Doe"
              value={formData.lastName}
              onChange={handleChange}
              required
              disabled={loading}
            />
          </Field>
        </div>

        <Field>
          <FieldLabel htmlFor="phone">Phone Number</FieldLabel>
          <Input
            id="phone"
            name="phone"
            type="tel"
            placeholder="+1 (555) 000-0000"
            value={formData.phone}
            onChange={handleChange}
            required
            disabled={loading}
          />
        </Field>

        <Field>
          <FieldLabel htmlFor="companyName">Company Name</FieldLabel>
          <Input
            id="companyName"
            name="companyName"
            type="text"
            placeholder="Your Company Ltd."
            value={formData.companyName}
            onChange={handleChange}
            required
            disabled={loading}
          />
        </Field>

        <Field>
          <FieldLabel htmlFor="vatNumber">VAT/Tax Number</FieldLabel>
          <Input
            id="vatNumber"
            name="vatNumber"
            type="text"
            placeholder="GB123456789"
            value={formData.vatNumber}
            onChange={handleChange}
            required
            disabled={loading}
          />
          <FieldDescription>
            Your business VAT or tax identification number
          </FieldDescription>
        </Field>

        <Field>
          <FieldLabel htmlFor="password">Password</FieldLabel>
          <Input
            id="password"
            name="password"
            type="password"
            value={formData.password}
            onChange={handleChange}
            required
            disabled={loading}
          />
          <FieldDescription>
            Must be at least 8 characters with uppercase, lowercase, and numbers.
          </FieldDescription>
        </Field>

        <Field>
          <FieldLabel htmlFor="confirmPassword">Confirm Password</FieldLabel>
          <Input
            id="confirmPassword"
            name="confirmPassword"
            type="password"
            value={formData.confirmPassword}
            onChange={handleChange}
            required
            disabled={loading}
          />
        </Field>

        <Field>
          <Button type="submit" disabled={loading}>
            {loading ? 'Creating account...' : 'Create Vendor Account'}
          </Button>
        </Field>

        <FieldDescription className="text-center text-xs">
          By creating a vendor account, you agree that your application will be reviewed by our team.
          You will be notified once your account is approved.
        </FieldDescription>
      </FieldGroup>
    </form>
  );
}
