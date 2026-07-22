import { useQuery } from '@tanstack/react-query';
import { api } from '@/lib/api';

interface ValuationReport {
  by_warehouse: { warehouse_id: number; warehouse_name: string; total_units: number; total_value: number }[];
  grand_total_value: number;
  grand_total_units: number;
}

interface LowStockRow {
  product_id: number;
  name: string;
  sku: string;
  threshold: number;
  current_stock: number;
}

interface PurchaseTrendsReport {
  by_month: { month: string; total_spend: number; purchase_order_count: number }[];
  by_supplier: { supplier_id: number; supplier_name: string; total_spend: number; purchase_order_count: number }[];
  total_spend: number;
}

interface SalesSummaryReport {
  by_month: { month: string; total_revenue: number; order_count: number }[];
  top_products: { product_id: number; product_name: string; units_sold: number; revenue: number }[];
  total_revenue: number;
}

interface WarehousePerformanceReport {
  warehouses: { warehouse_id: number; warehouse_name: string; units_received: number; units_sold: number; movement_count: number }[];
}

export default function ReportsPage() {
  const valuation = useQuery({
    queryKey: ['reports', 'inventory-valuation'],
    queryFn: async () => (await api.get<{ data: ValuationReport }>('/reports/inventory-valuation')).data.data,
  });
  const lowStock = useQuery({
    queryKey: ['reports', 'low-stock'],
    queryFn: async () => (await api.get<{ data: LowStockRow[] }>('/reports/low-stock')).data.data,
  });
  const purchaseTrends = useQuery({
    queryKey: ['reports', 'purchase-trends'],
    queryFn: async () => (await api.get<{ data: PurchaseTrendsReport }>('/reports/purchase-trends')).data.data,
  });
  const salesSummary = useQuery({
    queryKey: ['reports', 'sales-summary'],
    queryFn: async () => (await api.get<{ data: SalesSummaryReport }>('/reports/sales-summary')).data.data,
  });
  const warehousePerf = useQuery({
    queryKey: ['reports', 'warehouse-performance'],
    queryFn: async () => (await api.get<{ data: WarehousePerformanceReport }>('/reports/warehouse-performance')).data.data,
  });

  return (
    <div className="p-6 max-w-6xl space-y-8">
      <header>
        <h1 className="text-xl font-semibold text-floor-900">Reports</h1>
        <p className="text-sm text-floor-500">Last 6 months, unless noted otherwise.</p>
      </header>

      <div className="grid grid-cols-3 gap-4">
        <StatCard
          label="Inventory value"
          value={valuation.data ? `$${valuation.data.grand_total_value.toLocaleString()}` : undefined}
          loading={valuation.isLoading}
        />
        <StatCard
          label="Purchase spend"
          value={purchaseTrends.data ? `$${purchaseTrends.data.total_spend.toLocaleString()}` : undefined}
          loading={purchaseTrends.isLoading}
        />
        <StatCard
          label="Sales revenue"
          value={salesSummary.data ? `$${salesSummary.data.total_revenue.toLocaleString()}` : undefined}
          loading={salesSummary.isLoading}
        />
      </div>

      <Section title="Low stock" subtitle="Products at or below their reorder threshold">
        {lowStock.isLoading && <Loading />}
        {lowStock.data && lowStock.data.length === 0 && <Empty text="Nothing is low on stock right now." />}
        {lowStock.data && lowStock.data.length > 0 && (
          <ReportTable
            headers={['Product', 'SKU', 'Stock', 'Threshold']}
            rows={lowStock.data.map((r) => [
              r.name,
              <span className="sku-tag">{r.sku}</span>,
              <span className="font-mono text-brick-600">{r.current_stock}</span>,
              <span className="font-mono">{r.threshold}</span>,
            ])}
          />
        )}
      </Section>

      <Section title="Inventory valuation by warehouse">
        {valuation.isLoading && <Loading />}
        {valuation.data && (
          <ReportTable
            headers={['Warehouse', 'Units', 'Value']}
            rows={valuation.data.by_warehouse.map((w) => [
              w.warehouse_name,
              <span className="font-mono">{w.total_units}</span>,
              <span className="font-mono">${w.total_value.toLocaleString()}</span>,
            ])}
          />
        )}
      </Section>

      <Section title="Purchase trends" subtitle="Received purchase orders only">
        {purchaseTrends.isLoading && <Loading />}
        {purchaseTrends.data && (
          <div className="grid grid-cols-2 gap-4">
            <ReportTable
              headers={['Month', 'Spend', 'POs']}
              rows={purchaseTrends.data.by_month.map((m) => [
                m.month,
                <span className="font-mono">${m.total_spend.toLocaleString()}</span>,
                <span className="font-mono">{m.purchase_order_count}</span>,
              ])}
            />
            <ReportTable
              headers={['Supplier', 'Spend', 'POs']}
              rows={purchaseTrends.data.by_supplier.map((s) => [
                s.supplier_name,
                <span className="font-mono">${s.total_spend.toLocaleString()}</span>,
                <span className="font-mono">{s.purchase_order_count}</span>,
              ])}
            />
          </div>
        )}
      </Section>

      <Section title="Sales summary" subtitle="Completed orders only">
        {salesSummary.isLoading && <Loading />}
        {salesSummary.data && (
          <div className="grid grid-cols-2 gap-4">
            <ReportTable
              headers={['Month', 'Revenue', 'Orders']}
              rows={salesSummary.data.by_month.map((m) => [
                m.month,
                <span className="font-mono">${m.total_revenue.toLocaleString()}</span>,
                <span className="font-mono">{m.order_count}</span>,
              ])}
            />
            <ReportTable
              headers={['Product', 'Units sold', 'Revenue']}
              rows={salesSummary.data.top_products.map((p) => [
                p.product_name,
                <span className="font-mono">{p.units_sold}</span>,
                <span className="font-mono">${p.revenue.toLocaleString()}</span>,
              ])}
            />
          </div>
        )}
      </Section>

      <Section title="Warehouse performance" subtitle="Last 30 days">
        {warehousePerf.isLoading && <Loading />}
        {warehousePerf.data && (
          <ReportTable
            headers={['Warehouse', 'Units received', 'Units sold', 'Movements']}
            rows={warehousePerf.data.warehouses.map((w) => [
              w.warehouse_name,
              <span className="font-mono text-moss-600">{w.units_received}</span>,
              <span className="font-mono text-steel-600">{w.units_sold}</span>,
              <span className="font-mono">{w.movement_count}</span>,
            ])}
          />
        )}
      </Section>
    </div>
  );
}

function StatCard({ label, value, loading }: { label: string; value?: string; loading: boolean }) {
  return (
    <div className="bg-white border border-floor-200 rounded-md p-4">
      <p className="text-xs text-floor-500 uppercase tracking-wide">{label}</p>
      <p className="text-2xl font-display font-semibold text-floor-900 mt-1">
        {loading ? '—' : value ?? '$0'}
      </p>
    </div>
  );
}

function Section({ title, subtitle, children }: { title: string; subtitle?: string; children: React.ReactNode }) {
  return (
    <section>
      <div className="mb-2">
        <h2 className="font-semibold text-floor-800">{title}</h2>
        {subtitle && <p className="text-xs text-floor-400">{subtitle}</p>}
      </div>
      {children}
    </section>
  );
}

function ReportTable({ headers, rows }: { headers: string[]; rows: React.ReactNode[][] }) {
  return (
    <div className="border border-floor-200 rounded-md overflow-hidden bg-white">
      <table className="w-full text-sm">
        <thead>
          <tr className="bg-floor-100 text-floor-500 text-xs uppercase tracking-wide">
            {headers.map((h, i) => (
              <th key={h} className={`px-4 py-2 font-medium ${i === 0 ? 'text-left' : 'text-right'}`}>
                {h}
              </th>
            ))}
          </tr>
        </thead>
        <tbody>
          {rows.length === 0 && (
            <tr>
              <td colSpan={headers.length} className="px-4 py-6 text-center text-floor-400">
                No data yet.
              </td>
            </tr>
          )}
          {rows.map((row, i) => (
            <tr key={i} className="border-t border-floor-100">
              {row.map((cell, j) => (
                <td key={j} className={`px-4 py-2 ${j === 0 ? 'text-left text-floor-700' : 'text-right'}`}>
                  {cell}
                </td>
              ))}
            </tr>
          ))}
        </tbody>
      </table>
    </div>
  );
}

function Loading() {
  return <p className="text-sm text-floor-400 px-1">Loading…</p>;
}

function Empty({ text }: { text: string }) {
  return <p className="text-sm text-floor-400 px-1">{text}</p>;
}
