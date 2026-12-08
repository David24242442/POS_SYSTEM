import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { PosApiService } from '../../core/services/pos-api.service';
import { Product } from '../../core/models/pos.models';

@Component({
  selector: 'zyra-inventory',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="page-header">
      <div>
        <h1>Inventory &amp; Variant Matrix</h1>
        <p>Barcode, batch &amp; expiry tracking with atomic stock movements synced to PostgreSQL central.</p>
      </div>
      <div style="display:flex;gap:10px;flex-wrap:wrap;">
        <button class="btn btn-secondary" (click)="toggleLowStock()">
          {{ lowStockOnly() ? 'Showing Low Stock Only' : 'Filter Low Stock' }}
        </button>
        <button class="btn btn-primary" (click)="showAddModal.set(true)">+ Add Product</button>
      </div>
    </div>

    <div class="card" style="margin-bottom:16px;">
      <input class="input" [(ngModel)]="search" (ngModelChange)="load()" placeholder="Search by product name, SKU, or barcode..." />
    </div>

    <div class="card" style="overflow-x:auto;">
      <table class="data-table">
        <thead>
          <tr>
            <th>Product / SKU</th>
            <th>Price / Cost</th>
            <th>Stock</th>
            <th>Batch &amp; Expiry</th>
            <th>Variants</th>
            <th>Actions</th>
          </tr>
        </thead>
        <tbody>
          @for (p of products(); track p.id) {
            <tr>
              <td>
                <strong>{{ p.name }}</strong>
                <div class="sub">{{ p.sku }} @if (p.barcode) { · {{ p.barcode }} }</div>
              </td>
              <td class="tabular">
                <strong>\${{ p.selling_price | number:'1.2-2' }}</strong>
                <div class="sub">Cost \${{ p.cost_price | number:'1.2-2' }}</div>
              </td>
              <td>
                <span class="badge tabular" [class.badge-danger]="p.stock_qty <= p.reorder_level" [class.badge-success]="p.stock_qty > p.reorder_level">
                  {{ p.stock_qty }} {{ p.unit }} (min {{ p.reorder_level }})
                </span>
              </td>
              <td class="sub">
                {{ p.batch_number || '—' }}
                @if (p.expiry_date) { <div>Exp: {{ p.expiry_date }}</div> }
              </td>
              <td>
                @if (p.has_variants) {
                  <span class="badge badge-brand">{{ p.variants?.length || 0 }} SKUs</span>
                } @else {
                  <span class="sub">Single</span>
                }
              </td>
              <td>
                <div style="display:flex;gap:6px;">
                  <button class="btn btn-secondary btn-sm" (click)="restock(p)">+10 Restock</button>
                  <button class="btn btn-secondary btn-sm" (click)="openMatrixModal(p)">Matrix</button>
                </div>
              </td>
            </tr>
          }
        </tbody>
      </table>
    </div>

    <!-- Add Product Modal -->
    @if (showAddModal()) {
      <div class="modal-backdrop" (click)="showAddModal.set(false)">
        <div class="modal-panel" (click)="$event.stopPropagation()">
          <h3>New Catalog Product</h3>
          <form class="form-grid" (ngSubmit)="saveProduct()">
            <label>Name <input class="input" [(ngModel)]="newProd.name" name="name" required /></label>
            <label>SKU <input class="input" [(ngModel)]="newProd.sku" name="sku" required /></label>
            <label>Barcode <input class="input" [(ngModel)]="newProd.barcode" name="barcode" /></label>
            <label>Selling Price (\$) <input class="input" type="number" step="0.01" [(ngModel)]="newProd.selling_price" name="price" required /></label>
            <label>Cost Price (\$) <input class="input" type="number" step="0.01" [(ngModel)]="newProd.cost_price" name="cost" /></label>
            <label>Initial Stock <input class="input" type="number" [(ngModel)]="newProd.stock_qty" name="stock" /></label>
            <label>Batch / Lot <input class="input" [(ngModel)]="newProd.batch_number" name="batch" /></label>
            <label>Expiry Date <input class="input" type="date" [(ngModel)]="newProd.expiry_date" name="expiry" /></label>
            <div class="modal-actions">
              <button type="button" class="btn btn-secondary" (click)="showAddModal.set(false)">Cancel</button>
              <button type="submit" class="btn btn-primary">Save to MySQL</button>
            </div>
          </form>
        </div>
      </div>
    }

    <!-- Cartesian Variant Matrix Builder Modal -->
    @if (matrixProduct(); as mp) {
      <div class="modal-backdrop" (click)="matrixProduct.set(null)">
        <div class="modal-panel" (click)="$event.stopPropagation()">
          <h3>Variant Matrix Builder — {{ mp.name }}</h3>
          <p class="sub" style="margin:6px 0 14px;">Enter comma-separated values to generate the full Colour × Size Cartesian SKU matrix automatically.</p>
          <div class="form-grid">
            <label>Colours <input class="input" [(ngModel)]="matrixColours" placeholder="Obsidian, Sand, Emerald" /></label>
            <label>Sizes <input class="input" [(ngModel)]="matrixSizes" placeholder="S, M, L" /></label>
            <label>Default Stock / Variant <input class="input" type="number" [(ngModel)]="matrixStock" /></label>
            <div class="modal-actions">
              <button class="btn btn-secondary" (click)="matrixProduct.set(null)">Cancel</button>
              <button class="btn btn-primary" (click)="buildMatrix()">Generate SKUs</button>
            </div>
          </div>
        </div>
      </div>
    }
  `,
  styles: [`
    .sub { font-size: 0.76rem; color: var(--text-secondary); }
    .form-grid {
      display: grid;
      grid-template-columns: repeat(2, 1fr);
      gap: 12px;
      margin-top: 14px;
      label { display: flex; flex-direction: column; gap: 5px; font-size: 0.8rem; font-weight: 600; color: var(--text-secondary); }
    }
    .modal-actions {
      grid-column: 1 / -1;
      display: flex;
      justify-content: flex-end;
      gap: 10px;
      margin-top: 8px;
    }
  `],
})
export class InventoryComponent implements OnInit {
  private readonly api = inject(PosApiService);

  readonly products = signal<Product[]>([]);
  readonly lowStockOnly = signal(false);
  readonly showAddModal = signal(false);
  readonly matrixProduct = signal<Product | null>(null);

  search = '';
  newProd: Partial<Product> = { name: '', sku: '', selling_price: 0, cost_price: 0, stock_qty: 10, reorder_level: 5 };
  matrixColours = 'Obsidian, Sand, Emerald';
  matrixSizes = 'S, M, L';
  matrixStock = 8;

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.api.getProducts(this.search, this.lowStockOnly()).subscribe((res) => this.products.set(res.products));
  }

  toggleLowStock(): void {
    this.lowStockOnly.update((v) => !v);
    this.load();
  }

  saveProduct(): void {
    this.api.createProduct(this.newProd).subscribe(() => {
      this.showAddModal.set(false);
      this.newProd = { name: '', sku: '', selling_price: 0, cost_price: 0, stock_qty: 10, reorder_level: 5 };
      this.load();
    });
  }

  restock(product: Product): void {
    this.api.adjustStock(product.id, 10, 'restock', 'Quick +10 restock from inventory view').subscribe(() => this.load());
  }

  openMatrixModal(product: Product): void {
    this.matrixProduct.set(product);
  }

  buildMatrix(): void {
    const mp = this.matrixProduct();
    if (!mp) return;
    const options = {
      Colour: this.matrixColours.split(',').map((s) => s.trim()).filter(Boolean),
      Size: this.matrixSizes.split(',').map((s) => s.trim()).filter(Boolean),
    };
    this.api.generateVariantMatrix(mp.id, options, this.matrixStock).subscribe(() => {
      this.matrixProduct.set(null);
      this.load();
    });
  }
}
