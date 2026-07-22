export interface Warehouse {
  id: number;
  name: string;
  code: string;
  city: string | null;
  country: string | null;
  is_active: boolean;
}

export interface Paginated<T> {
  data: T[];
  meta?: { current_page: number; last_page: number; total: number };
}

export interface Product {
  id: number;
  name: string;
  sku: string;
  barcode: string | null;
  brand: string | null;
  description: string | null;
  unit: string;
  cost_price: number;
  selling_price: number;
  low_stock_threshold: number;
  is_active: boolean;
  category?: { id: number; name: string } | null;
  default_supplier?: { id: number; name: string } | null;
  total_stock?: number;
  is_low_stock?: boolean;
  created_at: string;
}

export interface Category {
  id: number;
  name: string;
  parent_id: number | null;
  product_count?: number;
}

export interface Supplier {
  id: number;
  name: string;
  contact_person: string | null;
  email: string | null;
  phone: string | null;
  address: string | null;
  payment_terms: string | null;
  is_active: boolean;
  purchase_order_count?: number;
}

export type PurchaseOrderStatus = 'draft' | 'pending' | 'approved' | 'received' | 'cancelled';

export interface PurchaseOrderItem {
  id: number;
  product_id: number;
  product_name: string;
  quantity_ordered: number;
  quantity_received: number;
  remaining_to_receive: number;
  unit_cost: number;
  line_total: number;
}

export interface PurchaseOrder {
  id: number;
  po_number: string;
  status: PurchaseOrderStatus;
  total_amount: number;
  notes: string | null;
  warehouse?: { id: number; name: string };
  supplier?: { id: number; name: string };
  created_by?: string;
  approved_by?: string | null;
  items?: PurchaseOrderItem[];
  created_at: string;
}

export interface StockMovement {
  id: number;
  type: string;
  quantity_change: number;
  quantity_before: number;
  quantity_after: number;
  reason: string | null;
  product: { id: number; name: string; sku: string };
  warehouse: { id: number; name: string; code: string };
  created_by: { id: number; name: string };
  created_at: string;
}

export type OrderStatus = 'pending' | 'processing' | 'completed' | 'cancelled';

export interface OrderLineItem {
  id: number;
  product_id: number;
  product_name: string;
  quantity: number;
  unit_price: number;
  line_total: number;
}

export interface Order {
  id: number;
  order_number: string;
  status: OrderStatus;
  total_amount: number;
  customer: { name: string; email: string | null; phone: string | null };
  notes: string | null;
  cancellation_reason: string | null;
  warehouse?: { id: number; name: string };
  created_by?: string;
  items?: OrderLineItem[];
  processed_at: string | null;
  completed_at: string | null;
  cancelled_at: string | null;
  created_at: string;
}
