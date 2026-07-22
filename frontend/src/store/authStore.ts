import { create } from 'zustand';
import { persist } from 'zustand/middleware';

export type Role = 'platform_admin' | 'company_owner' | 'inventory_manager' | 'warehouse_staff' | 'sales_staff';

export interface AuthUser {
  id: number;
  name: string;
  email: string;
  role: Role;
  company_id: number | null;
}

interface AuthState {
  token: string | null;
  user: AuthUser | null;
  companySlug: string | null;
  setSession: (token: string, user: AuthUser, companySlug: string) => void;
  logout: () => void;
  hasRole: (...roles: Role[]) => boolean;
}

export const useAuthStore = create<AuthState>()(
  persist(
    (set, get) => ({
      token: null,
      user: null,
      companySlug: null,
      setSession: (token, user, companySlug) => set({ token, user, companySlug }),
      logout: () => set({ token: null, user: null, companySlug: null }),
      hasRole: (...roles) => {
        const user = get().user;
        return !!user && roles.includes(user.role);
      },
    }),
    { name: 'inventoryos-auth' } // persisted to localStorage so a refresh doesn't log the user out
  )
);
