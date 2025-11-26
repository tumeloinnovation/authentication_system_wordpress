'use client';

import { Suspense } from "react";
import { useRouter, useSearchParams } from "next/navigation";
import { OTPForm } from "@/components/otp-form";
import { toast } from "sonner";

function OTPContent() {
  const router = useRouter();
  const searchParams = useSearchParams();
  const email = searchParams.get('email');

  const handleVerified = () => {
    toast.success('Email verified!');
    router.push('/login');
  };

  if (!email) {
    return (
      <div className="flex min-h-svh w-full items-center justify-center p-6">
        <div className="text-center">
          <h1 className="text-2xl font-bold mb-2">Invalid Request</h1>
          <p className="text-muted-foreground">No email provided for verification.</p>
        </div>
      </div>
    );
  }

  return (
    <div className="flex min-h-svh w-full">
      <div className="flex w-full items-center justify-center p-6 lg:w-1/2">
        <div className="w-full max-w-xs">
          <OTPForm email={email} onVerified={handleVerified} />
        </div>
      </div>
      <div className="relative hidden w-1/2 lg:block">
        <img
          alt="Authentication"
          className="absolute inset-0 h-full w-full object-cover"
          height={1080}
          src="/placeholder.svg"
          width={1920}
        />
      </div>
    </div>
  );
}

export default function OTPPage() {
  return (
    <Suspense fallback={<div className="flex min-h-svh items-center justify-center">Loading...</div>}>
      <OTPContent />
    </Suspense>
  );
}
