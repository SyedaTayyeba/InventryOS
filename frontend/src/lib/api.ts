import axios from 'axios';
import { useAuthStore } from '@/store/authStore';

export const api = axios.create({
  baseURL: import.meta.env.VITE_API_URL ?? '/api',
  headers: { Accept: 'application/json' },
});

// Attach the Sanctum personal access token to every request.
api.interceptors.request.use((config) => {
  const token = useAuthStore.getState().token;
  if (token) {
    config.headers.Authorization = `Bearer ${token}`;
  }
  return config;
});

// A 401 anywhere means the token is dead — clear local state and bounce to login
// rather than leaving the UI in a half-authenticated state.
api.interceptors.response.use(
  (response) => response,
  (error) => {
    if (error.response?.status === 401) {
      useAuthStore.getState().logout();
      if (window.location.pathname !== '/login') {
        window.location.href = '/login';
      }
    }
    return Promise.reject(error);
  }
);

/** Normalizes Laravel validation error responses (422) into a flat field->message map. */
export function extractFieldErrors(error: unknown): Record<string, string> {
  const errors = (error as any)?.response?.data?.errors as Record<string, string[]> | undefined;
  if (!errors) return {};
  return Object.fromEntries(Object.entries(errors).map(([field, msgs]) => [field, msgs[0]]));
}

export function extractErrorMessage(error: unknown): string {
  return (error as any)?.response?.data?.message ?? 'Something went wrong. Please try again.';
}
