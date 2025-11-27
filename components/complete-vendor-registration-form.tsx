'use client';

import { useState, useCallback } from "react";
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
import { useLoadScript, Autocomplete } from "@react-google-maps/api";

const libraries: ("places")[] = ["places"];

export function CompleteVendorRegistrationForm({
  className,
  email,
  ...props
}: React.ComponentProps<"form"> & {
  email: string;
}) {
  const router = useRouter();
  const [loading, setLoading] = useState(false);
  const [autocomplete, setAutocomplete] = useState<google.maps.places.Autocomplete | null>(null);
  const [locationDisplay, setLocationDisplay] = useState("");
  const [formData, setFormData] = useState({
    companyName: "",
    phone: "",
    location: null as {
      formatted_address: string;
      address: string;
      city: string;
      state: string;
      country: string;
      country_name: string;
      postal_code: string;
      latitude: number;
      longitude: number;
      place_id: string;
    } | null,
    vatNumber: "",
    password: "",
    confirmPassword: "",
  });

  const { isLoaded } = useLoadScript({
    googleMapsApiKey: process.env.NEXT_PUBLIC_GOOGLE_MAPS_API_KEY || "",
    libraries,
  });

  const handleChange = (e: React.ChangeEvent<HTMLInputElement>) => {
    setFormData((prev) => ({
      ...prev,
      [e.target.name]: e.target.value,
    }));
  };

  const onLoad = useCallback((autocompleteInstance: google.maps.places.Autocomplete) => {
    setAutocomplete(autocompleteInstance);
  }, []);

  const onPlaceChanged = useCallback(() => {
    if (autocomplete) {
      const place = autocomplete.getPlace();
      if (place.geometry) {
        // Extract address components
        const addressComponents: Record<string, string> = {};
        place.address_components?.forEach((component) => {
          const types = component.types;
          if (types.includes('street_number')) {
            addressComponents.street_number = component.long_name;
          } else if (types.includes('route')) {
            addressComponents.route = component.long_name;
          } else if (types.includes('locality')) {
            addressComponents.city = component.long_name;
          } else if (types.includes('administrative_area_level_1')) {
            addressComponents.state = component.long_name;
          } else if (types.includes('country')) {
            addressComponents.country = component.short_name;
            addressComponents.country_name = component.long_name;
          } else if (types.includes('postal_code')) {
            addressComponents.postal_code = component.long_name;
          } else if (types.includes('sublocality') || types.includes('sublocality_level_1')) {
            addressComponents.sublocality = component.long_name;
          }
        });

        const locationData = {
          formatted_address: place.formatted_address || "",
          address: `${addressComponents.street_number || ''} ${addressComponents.route || ''}`.trim() || place.formatted_address || "",
          city: addressComponents.city || addressComponents.sublocality || "",
          state: addressComponents.state || "",
          country: addressComponents.country || "KE",
          country_name: addressComponents.country_name || "Kenya",
          postal_code: addressComponents.postal_code || "",
          latitude: place.geometry.location?.lat() || 0,
          longitude: place.geometry.location?.lng() || 0,
          place_id: place.place_id || "",
        };

        setLocationDisplay(place.formatted_address || "");
        setFormData((prev) => ({
          ...prev,
          location: locationData,
        }));
      }
    }
  }, [autocomplete]);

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
        company_email: email,
        password: formData.password,
        phone: formData.phone,
        company_name: formData.companyName,
        vat_number: formData.vatNumber,
        location: JSON.stringify(formData.location),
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
          <FieldLabel htmlFor="phone">Phone Number</FieldLabel>
          <Input
            id="phone"
            name="phone"
            type="tel"
            placeholder="+254 700 000000"
            value={formData.phone}
            onChange={handleChange}
            required
            disabled={loading}
          />
        </Field>

        <Field>
          <FieldLabel htmlFor="location">Location</FieldLabel>
          {isLoaded ? (
            <Autocomplete
              onLoad={onLoad}
              onPlaceChanged={onPlaceChanged}
              options={{
                componentRestrictions: { country: "ke" },
                types: ["geocode", "establishment"],
              }}
            >
              <Input
                id="location"
                name="location"
                type="text"
                placeholder="Search location in Kenya..."
                value={locationDisplay}
                onChange={(e) => setLocationDisplay(e.target.value)}
                required
                disabled={loading}
              />
            </Autocomplete>
          ) : (
            <Input
              id="location"
              name="location"
              type="text"
              placeholder="Loading..."
              disabled
            />
          )}
          <FieldDescription>
            Your business location in Kenya
          </FieldDescription>
        </Field>

        <Field>
          <FieldLabel htmlFor="vatNumber">VAT/Tax Number</FieldLabel>
          <Input
            id="vatNumber"
            name="vatNumber"
            type="text"
            placeholder="A001234567Z"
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
