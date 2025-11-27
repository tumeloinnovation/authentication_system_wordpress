'use client';

import { useState } from "react";
import { cn } from "@/lib/utils";
import { Button } from "@/components/ui/button";
import {
  Field,
  FieldGroup,
  FieldLabel,
} from "@/components/ui/field";
import { Input } from "@/components/ui/input";
import { apiClient } from "@/lib/api";
import { toast } from "sonner";

export function EmailVerificationForm({
  className,
  onVerified,
  ...props
}: React.ComponentProps<"form"> & {
  onVerified: (email: string) => void;
}) {
  const [email, setEmail] = useState("");
  const [loading, setLoading] = useState(false);

  const handleSubmit = async (e: React.FormEvent) => {
    e.preventDefault();
    setLoading(true);

    try {
      const response = await apiClient.sendOtp(email, 'registration');
      
      if (response.success) {
        toast.success(response.message || 'Verification code sent!');
        onVerified(email);
      } else {
        toast.error(response.message || 'Failed to send verification code');
      }
    } finally {
      setLoading(false);
    }
  };

  return (
    <form className={cn("flex flex-col gap-6", className)} onSubmit={handleSubmit} {...props}>
      <FieldGroup>
        <div className="flex flex-col items-center gap-1 text-center">
          <h1 className="text-2xl font-bold">Create your account</h1>
          <p className="text-muted-foreground text-sm text-balance">
            Enter your email to get started
          </p>
        </div>
        <Field>
          <FieldLabel htmlFor="email">Company Email</FieldLabel>
          <Input
            id="email"
            type="email"
            placeholder="company@example.com"
            value={email}
            onChange={(e) => setEmail(e.target.value)}
            required
            disabled={loading}
          />
        </Field>
        <Field>
          <Button type="submit" disabled={loading}>
            {loading ? 'Sending...' : 'Continue'}
          </Button>
        </Field>
        <div className="text-center text-sm">
          Already have an account?{" "}
          <a href="/login" className="underline underline-offset-4">
            Sign in
          </a>
        </div>
      </FieldGroup>
    </form>
  );
}
