import { useForm } from 'react-hook-form';
import { zodResolver } from '@hookform/resolvers/zod';
import { useMutation, useQueryClient } from '@tanstack/react-query';
import { useState } from 'react';
import Modal from '@/components/Modal';
import { supplierSchema, SupplierInput } from '@/lib/schemas';
import { api, extractErrorMessage, extractFieldErrors } from '@/lib/api';
import { Supplier } from '@/types';

export default function SupplierFormModal({ supplier, onClose }: { supplier?: Supplier; onClose: () => void }) {
  const queryClient = useQueryClient();
  const [serverError, setServerError] = useState<string | null>(null);

  const {
    register,
    handleSubmit,
    setError,
    formState: { errors, isSubmitting },
  } = useForm<SupplierInput>({
    resolver: zodResolver(supplierSchema),
    defaultValues: supplier
      ? {
          name: supplier.name,
          contact_person: supplier.contact_person ?? '',
          email: supplier.email ?? '',
          phone: supplier.phone ?? '',
          address: supplier.address ?? '',
          payment_terms: supplier.payment_terms ?? '',
        }
      : {},
  });

  const mutation = useMutation({
    mutationFn: (values: SupplierInput) =>
      supplier ? api.put(`/suppliers/${supplier.id}`, values) : api.post('/suppliers', values),
    onSuccess: () => {
      queryClient.invalidateQueries({ queryKey: ['suppliers'] });
      onClose();
    },
    onError: (err) => {
      const fieldErrors = extractFieldErrors(err);
      if (Object.keys(fieldErrors).length) {
        Object.entries(fieldErrors).forEach(([field, message]) => {
          if (field in supplierSchema.shape) setError(field as keyof SupplierInput, { message });
        });
      } else {
        setServerError(extractErrorMessage(err));
      }
    },
  });

  return (
    <Modal title={supplier ? `Edit ${supplier.name}` : 'Add supplier'} onClose={onClose}>
      <form onSubmit={handleSubmit((values) => mutation.mutate(values))} className="space-y-3">
        {serverError && (
          <p role="alert" className="text-sm text-brick-600 bg-brick-500/10 border border-brick-500/30 rounded-sm px-3 py-2">
            {serverError}
          </p>
        )}

        <Field label="Name" error={errors.name?.message}>
          <input {...register('name')} className="input-light" />
        </Field>
        <div className="grid grid-cols-2 gap-3">
          <Field label="Contact person" error={errors.contact_person?.message}>
            <input {...register('contact_person')} className="input-light" />
          </Field>
          <Field label="Email" error={errors.email?.message}>
            <input {...register('email')} type="email" className="input-light" />
          </Field>
          <Field label="Phone" error={errors.phone?.message}>
            <input {...register('phone')} className="input-light" />
          </Field>
          <Field label="Payment terms" error={errors.payment_terms?.message}>
            <input {...register('payment_terms')} className="input-light" placeholder="Net 30" />
          </Field>
        </div>
        <Field label="Address" error={errors.address?.message}>
          <textarea {...register('address')} rows={2} className="input-light" />
        </Field>

        <div className="flex justify-end gap-2 pt-2">
          <button type="button" onClick={onClose} className="btn-secondary">
            Cancel
          </button>
          <button type="submit" disabled={isSubmitting} className="btn-primary">
            {isSubmitting ? 'Saving…' : supplier ? 'Save changes' : 'Add supplier'}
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
