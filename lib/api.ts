/**
 * API Client for WordPress Authentication System
 */

const API_BASE_URL = process.env.NEXT_PUBLIC_WORDPRESS_API_URL || 'http://localhost:8000/wp-json/auth/v1';

export interface ApiResponse<T = unknown> {
  success: boolean;
  message: string;
  data?: T;
}

export interface User {
  id: number;
  username: string;
  email: string;
  display_name: string;
  roles: string[];
  first_name: string;
  last_name: string;
  phone?: string;
  vendor?: VendorData;
}

export interface VendorData {
  company_name: string;
  company_email: string;
  vat_number: string;
  phone: string;
  location: {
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
  };
  verified: 'pending' | 'approved' | 'rejected';
  verification_date?: string;
  capabilities: {
    enable_selling: boolean;
    publish_directly: boolean;
    is_featured: boolean;
  };
  rejection_reason?: string;
  rejection_date?: string;
}

class ApiClient {
  private baseUrl: string;

  constructor(baseUrl: string = API_BASE_URL) {
    this.baseUrl = baseUrl;
  }

  private async request<T>(
    endpoint: string,
    options: RequestInit = {}
  ): Promise<ApiResponse<T>> {
    const url = `${this.baseUrl}${endpoint}`;
    
    const config: RequestInit = {
      ...options,
      headers: {
        'Content-Type': 'application/json',
        ...options.headers,
      },
      credentials: 'include', // Important for httpOnly cookies
    };

    try {
      const response = await fetch(url, config);
      const data = await response.json();

      return data;
    } catch (error) {
      console.error('API request failed:', error);
      return {
        success: false,
        message: 'Network error. Please try again.',
      };
    }
  }

  // OTP Endpoints
  async sendOtp(email: string, purpose: 'registration' | 'password_reset' = 'registration'): Promise<ApiResponse> {
    return this.request('/send-otp', {
      method: 'POST',
      body: JSON.stringify({ email, purpose }),
    });
  }

  async verifyOtp(email: string, code: string): Promise<ApiResponse> {
    return this.request('/verify-otp', {
      method: 'POST',
      body: JSON.stringify({ email, code }),
    });
  }

  async resendOtp(email: string): Promise<ApiResponse> {
    return this.request('/resend-otp', {
      method: 'POST',
      body: JSON.stringify({ email }),
    });
  }

  // Authentication Endpoints
  async login(username: string, password: string): Promise<ApiResponse<{ user: User; token: string }>> {
    return this.request('/login', {
      method: 'POST',
      body: JSON.stringify({ username, password }),
    });
  }

  async register(data: {
    email: string;
    password: string;
    first_name: string;
    last_name: string;
    phone: string;
    username?: string;
    display_name?: string;
  }): Promise<ApiResponse<{ user: User; token: string }>> {
    return this.request('/register', {
      method: 'POST',
      body: JSON.stringify(data),
    });
  }

  async registerVendor(data: {
    email: string;
    company_email: string;
    password: string;
    phone: string;
    company_name: string;
    vat_number: string;
    location: string;
    username?: string;
  }): Promise<ApiResponse<{ user: User; token: string }>> {
    return this.request('/vendor', {
      method: 'POST',
      body: JSON.stringify(data),
    });
  }

  async logout(): Promise<ApiResponse> {
    return this.request('/logout', {
      method: 'POST',
    });
  }

  async forgotPassword(email: string): Promise<ApiResponse> {
    return this.request('/forgot-password', {
      method: 'POST',
      body: JSON.stringify({ email }),
    });
  }

  async resetPassword(user_id: number, token: string, password: string): Promise<ApiResponse> {
    return this.request('/reset-password', {
      method: 'POST',
      body: JSON.stringify({ user_id, token, password }),
    });
  }

  // User Management Endpoints
  async getUser(token?: string): Promise<ApiResponse<User>> {
    const headers: HeadersInit = {};
    if (token) {
      headers['Authorization'] = `Bearer ${token}`;
    }
    
    return this.request('/user', {
      method: 'GET',
      headers,
    });
  }

  async updateUser(data: Partial<User>, token?: string): Promise<ApiResponse<User>> {
    const headers: HeadersInit = {};
    if (token) {
      headers['Authorization'] = `Bearer ${token}`;
    }
    
    return this.request('/user', {
      method: 'PUT',
      headers,
      body: JSON.stringify(data),
    });
  }

  async validateToken(token: string): Promise<ApiResponse<{ user: User }>> {
    return this.request('/validate-token', {
      method: 'GET',
      headers: {
        'Authorization': `Bearer ${token}`,
      },
    });
  }
}

export const apiClient = new ApiClient();
