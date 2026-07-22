import { useForm, useFieldArray } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import { Plus, Trash2 } from 'lucide-react';
import Modal from '@/components/Modal';
import { purchaseOrderSchema, PurchaseOrderInput } from '@/lib/schemas';
import { api, extractErrorMessage } from '@/lib/api';
import { Paginated, Product, Supplier, Warehouse } from '@/types';

export default function PurchaseOrderFormModal({ onClose }: { onClose: () => void }) {
  const queryClient = useQueryClient();
  const [serverError, setServerError] = useState<string | null>(null);

  const { data: warehouses } = useQuery({
    queryKey: ['warehouses'],
    queryFn: async () => (await api.get<{ data: Warehouse[] }>('/warehouses')).data.data,
  });
  const { data: suppliers } = useQuery({
    queryKey: ['suppliers', 'all'],
    queryFn: async () => (await api.get<Paginated<Supplier>>('/suppliers', { params: { per_page: 100 } })).data.data,
  });
  const { data: products } = useQuery({
    queryKey: ['products', 'all'],
    queryFn: async () => (await api.get<Paginated<Product>>('/products', { params: { per_page: 100 } })).data.data,
  });

  const {
    register,
    control,
    handleSubmit,
    watch,
    formState: { errors, isSubmitting },
  } = useForm<PurchaseOrderInput>({
    resolver: zodResolver(purchaseOrderSchema),
    defaultValues: { items: [{ product_id: '', quantity: 1, unit_cost: 0 }] },
  });

  const { fields, append, remove } = useFieldArray({ control, name: 'items' });
  const items = watch('items');
  const total = items?.reduce((sum, i) => sum + (Number(i.quantity) || 0) * (Number(i.unit_cost) || 0), 0) ?? 0;

  const mutation = useMutation({
    mutationFn: (values: PurchaseOrderInput) =>
      api.post('/purchase-orders', {
        warehouse_id: Number(values.warehouse_id),
        supplier_id: Number(values.supplier_id),
        notes: values.notes || undefined,
        items: values.items.map((i) => ({
          product_id: Number(i.product_id),
          quantity_ordered: i.quantity,
          unit_cost: i.unit_cost,
        })),
      }),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['purchase-orders'] });
      onClose();
    },
    onError: (err) => setServerError(extractErrorMessage(err)),
  });

  return (
    <Modal title="New purchase order" onClose={onClose}>
      <form onSubmit={handleSubmit((values) => mutation.mutate(values))} className="space-y-3">
        {serverError && (
          <p role="alert" className="text-sm text-brick-600 bg-brick-500/10 border border-brick-500/30 rounded-sm px-3 py-2">
            {serverError}
          </p>
        )}

        <div className="grid grid-cols-2 gap-3">
          <Field label="Warehouse" error={errors.warehouse_id?.message}>
            <select {...register('warehouse_id')} className="input-light">
              <option value="">Select…</option>
              {warehouses?.map((w) => (
                <option key={w.id} value={w.id}>
                  {w.name}
                </option>
              ))}
            </select>
          </Field>
          <Field label="Supplier" error={errors.supplier_id?.message}>
            <select {...register('supplier_id')} className="input-light">
              <option value="">Select…</option>
              {suppliers?.map((s) => (
                <option key={s.id} value={s.id}>
                  {s.name}
                </option>
              ))}
            </select>
          </Field>
        </div>

        <div>
          <div className="flex items-center justify-between mb-1">
            <span className="block text-xs text-floor-500">Line items</span>
            <button
              type="button"
              onClick={() => append({ product_id: '', quantity: 1, unit_cost: 0 })}
              className="text-xs flex items-center gap-1 text-steel-600 hover:underline"
            >
              <Plus size={13} /> Add item
            </button>
          </div>

          <div className="space-y-2">
            {fields.map((field, index) => (
              <div key={field.id} className="flex items-start gap-2">
                <select {...register(`items.${index}.product_id`)} className="input-light flex-1">
                  <option value="">Product…</option>
                  {products?.map((p) => (
                    <option key={p.id} value={p.id}>
                      {p.name} ({p.sku})
                    </option>
                  ))}
                </select>
                <input
                  {...register(`items.${index}.quantity`)}
                  type="number"
                  placeholder="Qty"
                  className="input-light w-20"
                />
                <input
                  {...register(`items.${index}.unit_cost`)}
                  type="number"
                  step="0.01"
                  placeholder="Cost"
                  className="input-light w-24"
                />
                <button
                  type="button"
                  onClick={() => remove(index)}
                  disabled={fields.length === 1}
                  aria-label="Remove item"
                  className="p-1.5 text-floor-400 hover:text-brick-600 disabled:opacity-30"
                >
                  <Trash2 size={15} />
                </button>
              </div>
            ))}
          </div>
          {errors.items?.message && <p className="text-xs text-brick-600 mt-1">{errors.items.message}</p>}
        </div>

        <div className="flex justify-between items-center text-sm pt-1 border-t border-floor-100">
          <span className="text-floor-500">Total</span>
          <span className="font-mono font-medium text-floor-800">{total.toFixed(2)}</span>
        </div>

        <Field label="Notes" error={errors.notes?.message}>
          <textarea {...register('notes')} rows={2} className="input-light" />
        </Field>

        <div className="flex justify-end gap-2 pt-2">
          <button type="button" onClick={onClose} className="btn-secondary">
            Cancel
          </button>
          <button type="submit" disabled={isSubmitting} className="btn-primary">
            {isSubmitting ? 'Creating…' : 'Create draft'}
          </button>
        </div>
      </form>
    </Modal>
  );
}

function Field({ label, error, children }: { label: string; error?: string; children: React.ReactNode }) {
  return (
    <label className="block">
      <span className="block text-xs text-floor-500 mb-1">{label}</span>
      {children}
      {error && <span className="block text-xs text-brick-600 mt-1">{error}</span>}
    </label>
  );
}
