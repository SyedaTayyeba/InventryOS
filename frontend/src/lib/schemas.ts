import { z } from 'zod';

export const loginSchema = z.object({
  companySlug: z.string().min(1, 'Enter your company workspace ID'),
  email: z.string().email('Enter a valid email'),
  password: z.string().min(1, 'Enter your password'),
});
export type LoginInput = z.infer<typeof loginSchema>;

export const registerSchema = z
  .object({
    companyName: z.string().min(2, 'Company name is too short'),
    ownerName: z.string().min(2, 'Enter your full name'),
    ownerEmail: z.string().email('Enter a valid email'),
    password: z
      .string()
      .min(8, 'At least 8 characters')
      .regex(/[A-Z]/, 'Include an uppercase letter')
      .regex(/[a-z]/, 'Include a lowercase letter')
      .regex(/[0-9]/, 'Include a number'),
    passwordConfirmation: z.string(),
  })
  .refine((data) => data.password === data.passwordConfirmation, {
    message: 'Passwords do not match',
    path: ['passwordConfirmation'],
  });
export type RegisterInput = z.infer<typeof registerSchema>;

export const productSchema = z.object({
  name: z.string().min(1, 'Required'),
  sku: z.string().min(1, 'Required'),
  barcode: z.string().optional(),
  brand: z.string().optional(),
  description: z.string().optional(),
  unit: z.string().min(1, 'Required'),
  category_id: z.string().optional(), // select values arrive as strings; parsed to number/undefined on submit
  cost_price: z.coerce.number().min(0, 'Must be 0 or more'),
  selling_price: z.coerce.number().min(0, 'Must be 0 or more'),
  low_stock_threshold: z.coerce.number().int().min(0, 'Must be 0 or more'),
}).refine((data) => data.selling_price >= data.cost_price, {
  message: 'Selling price should not be lower than cost price',
  path: ['selling_price'],
});
export type ProductInput = z.infer<typeof productSchema>;

export const supplierSchema = z.object({
  name: z.string().min(1, 'Required'),
  contact_person: z.string().optional(),
  email: z.string().email('Enter a valid email').optional().or(z.literal('')),
  phone: z.string().optional(),
  address: z.string().optional(),
  payment_terms: z.string().optional(),
});
export type SupplierInput = z.infer<typeof supplierSchema>;

const lineItemSchema = z.object({
  product_id: z.string().min(1, 'Pick a product'),
  quantity: z.coerce.number().int().min(1, 'At least 1'),
  unit_cost: z.coerce.number().min(0, 'Must be 0 or more'),
});

export const purchaseOrderSchema = z.object({
  warehouse_id: z.string().min(1, 'Pick a warehouse'),
  supplier_id: z.string().min(1, 'Pick a supplier'),
  notes: z.string().optional(),
  items: z.array(lineItemSchema).min(1, 'Add at least one line item'),
});
export type PurchaseOrderInput = z.infer<typeof purchaseOrderSchema>;

const orderLineItemSchema = z.object({
  product_id: z.string().min(1, 'Pick a product'),
  quantity: z.coerce.number().int().min(1, 'At least 1'),
  unit_price: z.coerce.number().min(0, 'Must be 0 or more'),
});

export const orderSchema = z.object({
  warehouse_id: z.string().min(1, 'Pick a warehouse'),
  customer_name: z.string().min(1, 'Required'),
  customer_email: z.string().email('Enter a valid email').optional().or(z.literal('')),
  customer_phone: z.string().optional(),
  notes: z.string().optional(),
  items: z.array(orderLineItemSchema).min(1, 'Add at least one line item'),
});
export type OrderInput = z.infer<typeof orderSchema>;
