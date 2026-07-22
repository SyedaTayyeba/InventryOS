<?php

namespace Database\Seeders;

use App\Models\Category;
use App\Models\Company;
use App\Models\Product;
use App\Models\Supplier;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\OrderService;
use App\Services\PurchaseOrderService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class DatabaseSeeder extends Seeder
{
    /**
     * Seeds one demo tenant end-to-end — a company with staff across every
     * role, warehouses, categories, products, suppliers, a received purchase
     * order (so stock actually exists), and a completed order (so reports
     * have something to show). Running this then logging in as the owner
     * gives a populated app, not an empty shell.
     */
    public function run(): void
    {
        $company = Company::create([
            'name' => 'Acme Traders',
            'slug' => 'acme-traders',
            'owner_email' => 'owner@acme-traders.test',
            'status' => 'active',
        ]);

        $owner = User::create([
            'company_id' => $company->id,
            'name' => 'Amina Owner',
            'email' => 'owner@acme-traders.test',
            'password' => Hash::make('Password123'),
            'role' => 'company_owner',
            'email_verified_at' => now(),
        ]);

        $manager = User::create([
            'company_id' => $company->id,
            'name' => 'Imran Manager',
            'email' => 'manager@acme-traders.test',
            'password' => Hash::make('Password123'),
            'role' => 'inventory_manager',
            'email_verified_at' => now(),
        ]);

        $warehouseStaff = User::create([
            'company_id' => $company->id,
            'name' => 'Warehouse Wasim',
            'email' => 'warehouse@acme-traders.test',
            'password' => Hash::make('Password123'),
            'role' => 'warehouse_staff',
            'email_verified_at' => now(),
        ]);

        $salesStaff = User::create([
            'company_id' => $company->id,
            'name' => 'Sales Sana',
            'email' => 'sales@acme-traders.test',
            'password' => Hash::make('Password123'),
            'role' => 'sales_staff',
            'email_verified_at' => now(),
        ]);

        $warehouseKarachi = Warehouse::create([
            'company_id' => $company->id, 'name' => 'Karachi Main', 'code' => 'WH-KHI',
            'city' => 'Karachi', 'country' => 'Pakistan',
        ]);
        $warehouseLahore = Warehouse::create([
            'company_id' => $company->id, 'name' => 'Lahore Depot', 'code' => 'WH-LHR',
            'city' => 'Lahore', 'country' => 'Pakistan',
        ]);

        $electronics = Category::create(['company_id' => $company->id, 'name' => 'Electronics']);
        $office = Category::create(['company_id' => $company->id, 'name' => 'Office Supplies']);

        $supplier = Supplier::create([
            'company_id' => $company->id, 'name' => 'Global Import Co.',
            'contact_person' => 'Bilal Khan', 'email' => 'sales@globalimport.test',
            'phone' => '+92-300-1234567', 'payment_terms' => 'Net 30',
        ]);

        $mouse = Product::create([
            'company_id' => $company->id, 'category_id' => $electronics->id, 'default_supplier_id' => $supplier->id,
            'name' => 'Wireless Mouse', 'sku' => 'WM-001', 'barcode' => '4901234567890',
            'brand' => 'Logitech', 'unit' => 'pcs', 'cost_price' => 8.50, 'selling_price' => 15.99,
            'low_stock_threshold' => 20,
        ]);
        $keyboard = Product::create([
            'company_id' => $company->id, 'category_id' => $electronics->id, 'default_supplier_id' => $supplier->id,
            'name' => 'Mechanical Keyboard', 'sku' => 'KB-002', 'barcode' => '4901234567891',
            'brand' => 'Keychron', 'unit' => 'pcs', 'cost_price' => 32.00, 'selling_price' => 59.99,
            'low_stock_threshold' => 10,
        ]);
        $paper = Product::create([
            'company_id' => $company->id, 'category_id' => $office->id, 'default_supplier_id' => $supplier->id,
            'name' => 'A4 Paper Ream', 'sku' => 'PP-010', 'barcode' => '4901234567892',
            'brand' => 'Double A', 'unit' => 'ream', 'cost_price' => 3.20, 'selling_price' => 5.50,
            'low_stock_threshold' => 50,
        ]);

        $purchaseOrders = app(PurchaseOrderService::class);
        $orders = app(OrderService::class);

        // A received purchase order — gives every product real stock, and
        // gives the Reports and Purchase Orders pages something to show.
        $po = $purchaseOrders->create($warehouseKarachi, $supplier->id, $owner, [
            ['product_id' => $mouse->id, 'quantity_ordered' => 100, 'unit_cost' => 8.50],
            ['product_id' => $keyboard->id, 'quantity_ordered' => 40, 'unit_cost' => 32.00],
            ['product_id' => $paper->id, 'quantity_ordered' => 30, 'unit_cost' => 3.20], // intentionally below threshold once sold
        ]);
        $purchaseOrders->submit($po, $owner);
        $purchaseOrders->approve($po, $manager);
        $itemsById = $po->items->pluck('id', 'product_id');
        $purchaseOrders->receive($po, [
            $itemsById[$mouse->id] => 100,
            $itemsById[$keyboard->id] => 40,
            $itemsById[$paper->id] => 30,
        ], $warehouseStaff);

        // A separate draft PO, so the Purchase Orders page shows more than one status.
        $purchaseOrders->create($warehouseLahore, $supplier->id, $manager, [
            ['product_id' => $keyboard->id, 'quantity_ordered' => 20, 'unit_cost' => 31.50],
        ]);

        // A completed order — gives the Sales report and Orders page real data.
        $order = $orders->create($warehouseKarachi, $salesStaff, [
            ['product_id' => $mouse->id, 'quantity' => 15, 'unit_price' => 15.99],
            ['product_id' => $paper->id, 'quantity' => 25, 'unit_price' => 5.50], // pushes paper stock below its threshold of 50
        ], ['name' => 'Retail Customer', 'email' => 'customer@example.test']);
        $orders->process($order, $salesStaff);
        $orders->complete($order, $manager);

        // A still-pending order, so the Orders page shows the full status range.
        $orders->create($warehouseKarachi, $salesStaff, [
            ['product_id' => $keyboard->id, 'quantity' => 3, 'unit_price' => 59.99],
        ], ['name' => 'Another Customer']);

        $this->command?->info('Seeded demo tenant "Acme Traders" — log in with owner@acme-traders.test / Password123 (workspace: acme-traders)');
    }
}
