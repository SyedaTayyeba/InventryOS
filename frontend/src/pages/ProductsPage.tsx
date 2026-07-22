import { useState } from 'react';
import { useQuery } from '@tanstack/react-query';
import { Search, AlertTriangle, Plus, Pencil } from 'lucide-react';
import { api } from '@/lib/api';
import { Paginated, Product } from '@/types';
import ProductFormModal from '@/components/ProductFormModal';
import { useAuthStore } from '@/store/authStore';

export default function ProductsPage() {
  const [q, setQ] = useState('');
  const [lowStockOnly, setLowStockOnly] = useState(false);
  const [modal, setModal] = useState<'create' | Product | null>(null);
  const canManage = useAuthStore((s) => s.hasRole('company_owner', 'inventory_manager'));

  const { data, isLoading, isError } = useQuery({
    queryKey: ['products', q, lowStockOnly],
    queryFn: async () => {
      const { data } = await api.get<Paginated<Product>>('/products', {
        params: { q: q || undefined, low_stock_only: lowStockOnly || undefined, per_page: 50 },
      });
      return data;
    },
    placeholderData: (prev) => prev,
  });

  return (
    <div className="p-6 max-w-6xl">
      <header className="flex items-center justify-between mb-5">
        <div>
          <h1 className="text-xl font-semibold text-floor-900">Products</h1>
          <p className="text-sm text-floor-500">Every SKU across every warehouse, one table.</p>
        </div>
        {canManage && (
          <button onClick={() => setModal('create')} className="btn-primary">
            <Plus size={15} /> Add product
          </button>
        )}
      </header>

      <div className="flex items-center gap-3 mb-4">
        <div className="relative flex-1 max-w-xs">
          <Search size={15} className="absolute left-2.5 top-1/2 -translate-y-1/2 text-floor-400" />
          <input
            value={q}
            onChange={(e) => setQ(e.target.value)}
            placeholder="Search name, SKU, barcode…"
            className="w-full bg-white border border-floor-300 rounded-sm pl-8 pr-3 py-1.5 text-sm focus:border-amber-500"
          />
        </div>
        <label className="flex items-center gap-2 text-sm text-floor-600 select-none">
          <input
            type="checkbox"
            checked={lowStockOnly}
            onChange={(e) => setLowStockOnly(e.target.checked)}
            className="accent-amber-500"
          />
          Low stock only
        </label>
      </div>

      <div className="border border-floor-200 rounded-md overflow-hidden bg-white">
        <table className="w-full text-sm">
          <thead>
            <tr className="bg-floor-100 text-floor-500 text-xs uppercase tracking-wide">
              <th className="text-left px-4 py-2 font-medium">Product</th>
              <th className="text-left px-4 py-2 font-medium">SKU</th>
              <th className="text-right px-4 py-2 font-medium">Cost</th>
              <th className="text-right px-4 py-2 font-medium">Price</th>
              <th className="text-right px-4 py-2 font-medium">Stock</th>
              <th className="text-left px-4 py-2 font-medium">Category</th>
              {canManage && <th className="text-right px-4 py-2 font-medium">Edit</th>}
            </tr>
          </thead>
          <tbody>
            {isLoading && (
              <tr>
                <td colSpan={7} className="px-4 py-8 text-center text-floor-400">
                  Loading products…
                </td>
              </tr>
            )}
            {isError && (
              <tr>
                <td colSpan={7} className="px-4 py-8 text-center text-brick-500">
                  Couldn't load products. Check your connection and try again.
                </td>
              </tr>
            )}
            {!isLoading && !isError && data?.data.length === 0 && (
              <tr>
                <td colSpan={7} className="px-4 py-10 text-center text-floor-400">
                  No products match this search.
                </td>
              </tr>
            )}
            {data?.data.map((product) => (
              <tr key={product.id} className="border-t border-floor-100 hover:bg-floor-50">
                <td className="px-4 py-2.5">
                  <div className="font-medium text-floor-800">{product.name}</div>
                  {product.brand && <div className="text-xs text-floor-400">{product.brand}</div>}
                </td>
                <td className="px-4 py-2.5">
                  <span className="sku-tag">{product.sku}</span>
                </td>
                <td className="px-4 py-2.5 text-right font-mono text-floor-600">
                  {product.cost_price.toFixed(2)}
                </td>
                <td className="px-4 py-2.5 text-right font-mono text-floor-800">
                  {product.selling_price.toFixed(2)}
                </td>
                <td className="px-4 py-2.5 text-right">
                  <span
                    className={`inline-flex items-center gap-1 font-mono ${
                      product.is_low_stock ? 'text-brick-500' : 'text-floor-700'
                    }`}
                  >
                    {product.is_low_stock && <AlertTriangle size={12} />}
                    {product.total_stock ?? '—'}
                  </span>
                </td>
                <td className="px-4 py-2.5 text-floor-500">{product.category?.name ?? '—'}</td>
                {canManage && (
                  <td className="px-4 py-2.5 text-right">
                    <button
                      onClick={() => setModal(product)}
                      aria-label={`Edit ${product.name}`}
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
        <ProductFormModal
          product={modal === 'create' ? undefined : modal}
          onClose={() => setModal(null)}
        />
      )}
    </div>
  );
}
