import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Plus, Pencil } from 'lucide-react';
import { api } from '@/lib/api';
import { Paginated, Supplier } from '@/types';
import SupplierFormModal from '@/components/SupplierFormModal';
import { useAuthStore } from '@/store/authStore';

export default function SuppliersPage() {
  const [modal, setModal] = useState<'create' | Supplier | null>(null);
  const canManage = useAuthStore((s) => s.hasRole('company_owner', 'inventory_manager'));

  const { data, isLoading } = useQuery({
    queryKey: ['suppliers'],
    queryFn: async () => {
      const { data } = await api.get<Paginated<Supplier>>('/suppliers');
      return data;
    },
  });

  return (
    <div className="p-6 max-w-6xl">
      <header className="flex items-center justify-between mb-5">
        <div>
          <h1 className="text-xl font-semibold text-floor-900">Suppliers</h1>
          <p className="text-sm text-floor-500">Vendors you purchase stock from.</p>
        </div>
        {canManage && (
          <button onClick={() => setModal('create')} className="btn-primary">
            <Plus size={15} /> Add supplier
          </button>
        )}
      </header>

      <div className="border border-floor-200 rounded-md overflow-hidden bg-white">
        <table className="w-full text-sm">
          <thead>
            <tr className="bg-floor-100 text-floor-500 text-xs uppercase tracking-wide">
              <th className="text-left px-4 py-2 font-medium">Name</th>
              <th className="text-left px-4 py-2 font-medium">Contact</th>
              <th className="text-left px-4 py-2 font-medium">Email</th>
              <th className="text-left px-4 py-2 font-medium">Phone</th>
              <th className="text-left px-4 py-2 font-medium">Terms</th>
              <th className="text-right px-4 py-2 font-medium">Orders</th>
              {canManage && <th className="text-right px-4 py-2 font-medium">Edit</th>}
            </tr>
          </thead>
          <tbody>
            {isLoading && (
              <tr>
                <td colSpan={7} className="px-4 py-8 text-center text-floor-400">
                  Loading suppliers…
                </td>
              </tr>
            )}
            {!isLoading && data?.data.length === 0 && (
              <tr>
                <td colSpan={7} className="px-4 py-10 text-center text-floor-400">
                  No suppliers yet.
                </td>
              </tr>
            )}
            {data?.data.map((s) => (
              <tr key={s.id} className="border-t border-floor-100 hover:bg-floor-50">
                <td className="px-4 py-2.5 font-medium text-floor-800">{s.name}</td>
                <td className="px-4 py-2.5 text-floor-600">{s.contact_person ?? '—'}</td>
                <td className="px-4 py-2.5 text-floor-600">{s.email ?? '—'}</td>
                <td className="px-4 py-2.5 text-floor-600">{s.phone ?? '—'}</td>
                <td className="px-4 py-2.5 text-floor-500">{s.payment_terms ?? '—'}</td>
                <td className="px-4 py-2.5 text-right font-mono text-floor-700">
                  {s.purchase_order_count ?? 0}
                </td>
                {canManage && (
                  <td className="px-4 py-2.5 text-right">
                    <button
                      onClick={() => setModal(s)}
                      aria-label={`Edit ${s.name}`}
                      className="p-1.5 text-floor-400 hover:text-floor-700 hover:bg-floor-100 rounded-sm"
                    >
                      <Pencil size={14} />
                    </button>
                  </td>
                )}
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {modal && (
        <SupplierFormModal supplier={modal === 'create' ? undefined : modal} onClose={() => setModal(null)} />
      )}
    </div>
  );
}
