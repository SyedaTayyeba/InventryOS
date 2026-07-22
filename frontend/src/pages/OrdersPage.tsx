import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { Plus } from 'lucide-react';
import { api, extractErrorMessage } from '@/lib/api';
import { Order, OrderStatus, Paginated } from '@/types';
import { useAuthStore } from '@/store/authStore';
import OrderFormModal from '@/components/OrderFormModal';

const STATUS_STYLES: Record<OrderStatus, string> = {
  pending: 'bg-floor-200 text-floor-700',
  processing: 'bg-steel-500/15 text-steel-600',
  completed: 'bg-moss-500/15 text-moss-600',
  cancelled: 'bg-brick-500/15 text-brick-600',
};

export default function OrdersPage() {
  const queryClient = useQueryClient();
  const hasRole = useAuthStore((s) => s.hasRole);
  const [statusFilter, setStatusFilter] = useState<OrderStatus | ''>('');
  const [actionError, setActionError] = useState<string | null>(null);
  const [showCreate, setShowCreate] = useState(false);

  const { data, isLoading } = useQuery({
    queryKey: ['orders', statusFilter],
    queryFn: async () => {
      const { data } = await api.get<Paginated<Order>>('/orders', {
        params: { status: statusFilter || undefined },
      });
      return data;
    },
  });

  const transition = useMutation({
    mutationFn: ({ id, action }: { id: number; action: 'process' | 'complete' | 'cancel' }) =>
      api.post(`/orders/${id}/${action}`),
    onSuccess: () => {
      setActionError(null);
      queryClient.invalidateQueries({ queryKey: ['orders'] });
    },
    onError: (err) => setActionError(extractErrorMessage(err)),
  });

  const canCreate = hasRole('company_owner', 'inventory_manager', 'sales_staff');

  return (
    <div className="p-6 max-w-6xl">
      <header className="flex items-center justify-between mb-5">
        <div>
          <h1 className="text-xl font-semibold text-floor-900">Orders</h1>
          <p className="text-sm text-floor-500">Pending → Processing → Completed.</p>
        </div>
        {canCreate && (
          <button onClick={() => setShowCreate(true)} className="btn-primary">
            <Plus size={15} /> New order
          </button>
        )}
      </header>

      {actionError && (
        <p role="alert" className="text-sm text-brick-600 bg-brick-500/10 border border-brick-500/30 rounded-sm px-3 py-2 mb-4">
          {actionError}
        </p>
      )}

      <div className="flex gap-2 mb-4">
        {(['', 'pending', 'processing', 'completed', 'cancelled'] as const).map((s) => (
          <button
            key={s || 'all'}
            onClick={() => setStatusFilter(s)}
            className={`px-3 py-1 text-xs rounded-sm border ${
              statusFilter === s
                ? 'bg-floor-800 text-floor-50 border-floor-800'
                : 'bg-white text-floor-500 border-floor-300 hover:border-floor-400'
            }`}
          >
            {s === '' ? 'All' : s[0].toUpperCase() + s.slice(1)}
          </button>
        ))}
      </div>

      <div className="border border-floor-200 rounded-md overflow-hidden bg-white">
        <table className="w-full text-sm">
          <thead>
            <tr className="bg-floor-100 text-floor-500 text-xs uppercase tracking-wide">
              <th className="text-left px-4 py-2 font-medium">Order #</th>
              <th className="text-left px-4 py-2 font-medium">Customer</th>
              <th className="text-left px-4 py-2 font-medium">Warehouse</th>
              <th className="text-right px-4 py-2 font-medium">Total</th>
              <th className="text-left px-4 py-2 font-medium">Status</th>
              <th className="text-right px-4 py-2 font-medium">Actions</th>
            </tr>
          </thead>
          <tbody>
            {isLoading && (
              <tr>
                <td colSpan={6} className="px-4 py-8 text-center text-floor-400">
                  Loading orders…
                </td>
              </tr>
            )}
            {!isLoading && data?.data.length === 0 && (
              <tr>
                <td colSpan={6} className="px-4 py-10 text-center text-floor-400">
                  No orders yet.
                </td>
              </tr>
            )}
            {data?.data.map((order) => (
              <tr key={order.id} className="border-t border-floor-100 hover:bg-floor-50">
                <td className="px-4 py-2.5">
                  <span className="sku-tag">{order.order_number}</span>
                </td>
                <td className="px-4 py-2.5 text-floor-700">{order.customer.name}</td>
                <td className="px-4 py-2.5 text-floor-500">{order.warehouse?.name}</td>
                <td className="px-4 py-2.5 text-right font-mono text-floor-800">
                  {order.total_amount.toFixed(2)}
                </td>
                <td className="px-4 py-2.5">
                  <span className={`px-2 py-0.5 rounded-sm text-xs font-medium capitalize ${STATUS_STYLES[order.status]}`}>
                    {order.status}
                  </span>
                </td>
                <td className="px-4 py-2.5 text-right space-x-2">
                  {order.status === 'pending' && (
                    <ActionButton onClick={() => transition.mutate({ id: order.id, action: 'process' })}>
                      Process
                    </ActionButton>
                  )}
                  {order.status === 'processing' && (
                    <ActionButton onClick={() => transition.mutate({ id: order.id, action: 'complete' })}>
                      Complete
                    </ActionButton>
                  )}
                  {['pending', 'processing'].includes(order.status) && (
                    <ActionButton
                      variant="danger"
                      onClick={() => transition.mutate({ id: order.id, action: 'cancel' })}
                    >
                      Cancel
                    </ActionButton>
                  )}
                </td>
              </tr>
            ))}
          </tbody>
        </table>
      </div>

      {showCreate && <OrderFormModal onClose={() => setShowCreate(false)} />}
    </div>
  );
}

function ActionButton({
  children,
  onClick,
  variant = 'default',
}: {
  children: React.ReactNode;
  onClick: () => void;
  variant?: 'default' | 'danger';
}) {
  return (
    <button
      onClick={onClick}
      className={`text-xs px-2 py-1 rounded-sm border transition-colors ${
        variant === 'danger'
          ? 'border-brick-500/40 text-brick-600 hover:bg-brick-500/10'
          : 'border-floor-300 text-floor-600 hover:bg-floor-100'
      }`}
    >
      {children}
    </button>
  );
}
