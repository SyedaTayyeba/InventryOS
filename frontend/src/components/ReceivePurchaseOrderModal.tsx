import { useState } from 'react';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import Modal from '@/components/Modal';
import { api, extractErrorMessage } from '@/lib/api';
import { PurchaseOrder } from '@/types';

export default function ReceivePurchaseOrderModal({ poId, onClose }: { poId: number; onClose: () => void }) {
  const queryClient = useQueryClient();
  const [quantities, setQuantities] = useState<Record<number, number>>({});
  const [serverError, setServerError] = useState<string | null>(null);

  const { data: po, isLoading } = useQuery({
    queryKey: ['purchase-orders', poId],
    queryFn: async () => (await api.get<{ data: PurchaseOrder }>(`/purchase-orders/${poId}`)).data.data,
  });

  const mutation = useMutation({
    mutationFn: () => {
      const items = Object.entries(quantities)
        .filter(([, qty]) => qty > 0)
        .map(([itemId, qty]) => ({ purchase_order_item_id: Number(itemId), quantity: qty }));

      return api.post(`/purchase-orders/${poId}/receive`, { items });
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['purchase-orders'] });
      onClose();
    },
    onError: (err) => setServerError(extractErrorMessage(err)),
  });

  const hasAnyQuantity = Object.values(quantities).some((q) => q > 0);

  return (
    <Modal title={po ? `Receive ${po.po_number}` : 'Receive purchase order'} onClose={onClose}>
      {isLoading && <p className="text-sm text-floor-400">Loading…</p>}

      {po && (
        <div className="space-y-4">
          {serverError && (
            <p role="alert" className="text-sm text-brick-600 bg-brick-500/10 border border-brick-500/30 rounded-sm px-3 py-2">
              {serverError}
            </p>
          )}

          <table className="w-full text-sm">
            <thead>
              <tr className="text-xs text-floor-500 uppercase">
                <th className="text-left pb-2">Product</th>
                <th className="text-right pb-2">Ordered</th>
                <th className="text-right pb-2">Received</th>
                <th className="text-right pb-2">Receive now</th>
              </tr>
            </thead>
            <tbody>
              {po.items?.map((item) => (
                <tr key={item.id} className="border-t border-floor-100">
                  <td className="py-2">{item.product_name}</td>
                  <td className="py-2 text-right font-mono">{item.quantity_ordered}</td>
                  <td className="py-2 text-right font-mono text-floor-500">{item.quantity_received}</td>
                  <td className="py-2 text-right">
                    <input
                      type="number"
                      min={0}
                      max={item.remaining_to_receive}
                      disabled={item.remaining_to_receive === 0}
                      value={quantities[item.id] ?? ''}
                      onChange={(e) =>
                        setQuantities((prev) => ({ ...prev, [item.id]: Number(e.target.value) }))
                      }
                      placeholder={item.remaining_to_receive === 0 ? 'Done' : `≤ ${item.remaining_to_receive}`}
                      className="input-light w-20 text-right disabled:bg-floor-100"
                    />
                  </td>
                </tr>
              ))}
            </tbody>
          </table>

          <div className="flex justify-end gap-2 pt-2">
            <button type="button" onClick={onClose} className="btn-secondary">
              Cancel
            </button>
            <button
              type="button"
              disabled={!hasAnyQuantity || mutation.isPending}
              onClick={() => mutation.mutate()}
              className="btn-primary"
            >
              {mutation.isPending ? 'Receiving…' : 'Confirm receipt'}
            </button>
          </div>
        </div>
      )}
    </Modal>
  );
}
