import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { useMutation, useQuery, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import Modal from '@/components/Modal';
import { productSchema, ProductInput } from '@/lib/schemas';
import { api, extractErrorMessage, extractFieldErrors } from '@/lib/api';
import { Category, Product } from '@/types';

const PRODUCT_FIELDS: (keyof ProductInput)[] = [
  'name', 'sku', 'barcode', 'brand', 'description', 'unit',
  'category_id', 'cost_price', 'selling_price', 'low_stock_threshold',
];

export default function ProductFormModal({
  product,
  onClose,
}: {
  product?: Product; // present = editing, absent = creating
  onClose: () => void;
}) {
  const queryClient = useQueryClient();
  const [serverError, setServerError] = useState<string | null>(null);

  const { data: categories } = useQuery({
    queryKey: ['categories'],
    queryFn: async () => (await api.get<{ data: Category[] }>('/categories')).data.data,
  });

  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<ProductInput>({
    resolver: zodResolver(productSchema),
    defaultValues: product
      ? {
          name: product.name,
          sku: product.sku,
          barcode: product.barcode ?? '',
          brand: product.brand ?? '',
          description: product.description ?? '',
          unit: product.unit,
          category_id: product.category?.id ? String(product.category.id) : '',
          cost_price: product.cost_price,
          selling_price: product.selling_price,
          low_stock_threshold: product.low_stock_threshold,
        }
      : { unit: 'pcs', cost_price: 0, selling_price: 0, low_stock_threshold: 0 },
  });

  const mutation = useMutation({
    mutationFn: (values: ProductInput) => {
      const payload = {
        ...values,
        category_id: values.category_id ? Number(values.category_id) : null,
      };
      return product ? api.put(`/products/${product.id}`, payload) : api.post('/products', payload);
    },
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['products'] });
      onClose();
    },
    onError: (err) => {
      const fieldErrors = extractFieldErrors(err);
      if (Object.keys(fieldErrors).length) {
        Object.entries(fieldErrors).forEach(([field, message]) => {
          if (PRODUCT_FIELDS.includes(field as keyof ProductInput)) setError(field as keyof ProductInput, { message });
        });
      } else {
        setServerError(extractErrorMessage(err));
      }
    },
  });

  return (
    <Modal title={product ? `Edit ${product.name}` : 'Add product'} onClose={onClose}>
      <form onSubmit={handleSubmit((values) => mutation.mutate(values))} className="space-y-3">
        {serverError && (
          <p role="alert" className="text-sm text-brick-600 bg-brick-500/10 border border-brick-500/30 rounded-sm px-3 py-2">
            {serverError}
          </p>
        )}

        <div className="grid grid-cols-2 gap-3">
          <Field label="Name" error={errors.name?.message} full>
            <input {...register('name')} className="input-light" />
          </Field>
          <Field label="SKU" error={errors.sku?.message}>
            <input {...register('sku')} className="input-light font-mono" />
          </Field>
          <Field label="Barcode" error={errors.barcode?.message}>
            <input {...register('barcode')} className="input-light font-mono" />
          </Field>
          <Field label="Brand" error={errors.brand?.message}>
            <input {...register('brand')} className="input-light" />
          </Field>
          <Field label="Unit" error={errors.unit?.message}>
            <input {...register('unit')} className="input-light" placeholder="pcs" />
          </Field>
          <Field label="Category" error={errors.category_id?.message} full>
            <select {...register('category_id')} className="input-light">
              <option value="">Uncategorized</option>
              {categories?.map((c) => (
                <option key={c.id} value={c.id}>
                  {c.name}
                </option>
              ))}
            </select>
          </Field>
          <Field label="Cost price" error={errors.cost_price?.message}>
            <input {...register('cost_price')} type="number" step="0.01" className="input-light" />
          </Field>
          <Field label="Selling price" error={errors.selling_price?.message}>
            <input {...register('selling_price')} type="number" step="0.01" className="input-light" />
          </Field>
          <Field label="Low stock threshold" error={errors.low_stock_threshold?.message}>
            <input {...register('low_stock_threshold')} type="number" className="input-light" />
          </Field>
        </div>

        <Field label="Description" error={errors.description?.message} full>
          <textarea {...register('description')} rows={2} className="input-light" />
        </Field>

        <div className="flex justify-end gap-2 pt-2">
          <button type="button" onClick={onClose} className="btn-secondary">
            Cancel
          </button>
          <button type="submit" disabled={isSubmitting} className="btn-primary">
            {isSubmitting ? 'Saving…' : product ? 'Save changes' : 'Add product'}
          </button>
        </div>
      </form>
    </Modal>
  );
}

function Field({
  label,
  error,
  full,
  children,
}: {
  label: string;
  error?: string;
  full?: boolean;
  children: React.ReactNode;
}) {
  return (
    <label className={`block ${full ? 'col-span-2' : ''}`}>
      <span className="block text-xs text-floor-500 mb-1">{label}</span>
      {children}
      {error && <span className="block text-xs text-brick-600 mt-1">{error}</span>}
    </label>
  );
}
