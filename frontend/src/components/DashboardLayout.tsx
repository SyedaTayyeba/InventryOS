import { NavLink, Outlet } from 'react-router-dom';
import { Boxes, Warehouse, Truck, ShoppingCart, Building2, BarChart3, LogOut } from 'lucide-react';
import { useAuthStore } from '@/store/authStore';
import { api } from '@/lib/api';

const NAV = [
  { to: '/', label: 'Products', icon: Boxes, end: true },
  { to: '/purchase-orders', label: 'Purchase Orders', icon: Truck },
  { to: '/orders', label: 'Orders', icon: ShoppingCart },
  { to: '/suppliers', label: 'Suppliers', icon: Building2 },
  { to: '/reports', label: 'Reports', icon: BarChart3 },
];

export default function DashboardLayout() {
  const { user, companySlug, logout } = useAuthStore();

  const handleLogout = async () => {
    try {
      await api.post('/auth/logout');
    } finally {
      logout();
      window.location.href = '/login';
    }
  };

  return (
    <div className="h-full flex bg-floor-50">
      <aside className="w-56 shrink-0 bg-floor-900 text-floor-200 flex flex-col">
        <div className="px-4 h-14 flex items-center border-b border-floor-700">
          <Warehouse size={18} className="text-amber-500 mr-2" />
          <span className="font-display font-semibold text-floor-50 tracking-tight">InventoryOS</span>
        </div>

        <nav className="flex-1 px-2 py-3 space-y-0.5">
          {NAV.map(({ to, label, icon: Icon, end }) => (
            <NavLink
              key={to}
              to={to}
              end={end}
              className={({ isActive }) =>
                `flex items-center gap-2.5 px-3 py-2 rounded-sm text-sm transition-colors ${
                  isActive ? 'bg-floor-800 text-amber-400' : 'text-floor-300 hover:bg-floor-800 hover:text-floor-50'
                }`
              }
            >
              <Icon size={16} />
              {label}
            </NavLink>
          ))}
        </nav>

        <div className="px-3 py-3 border-t border-floor-700 text-xs">
          <p className="text-floor-400 truncate">{companySlug}</p>
          <div className="flex items-center justify-between mt-1">
            <div className="min-w-0">
              <p className="text-floor-50 truncate">{user?.name}</p>
              <p className="text-floor-500 truncate">{user?.role.replace('_', ' ')}</p>
            </div>
            <button
              onClick={handleLogout}
              aria-label="Sign out"
              className="p-1.5 rounded-sm text-floor-400 hover:text-brick-500 hover:bg-floor-800"
            >
              <LogOut size={15} />
            </button>
          </div>
        </div>
      </aside>

      <main className="flex-1 min-w-0 overflow-y-auto">
        <Outlet />
      </main>
    </div>
  );
}
