import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { PosApiService } from '../../core/services/pos-api.service';
import { CartItem, Category, Customer, Product, ProductVariant, Sale, SalePaymentInput } from '../../core/models/pos.models';
import { ReceiptModalComponent } from '../../shared/components/receipt-modal/receipt-modal.component';

@Component({
  selector: 'zyra-pos-terminal',
  standalone: true,
  imports: [CommonModule, FormsModule, ReceiptModalComponent],
  template: `
    <div class="pos-layout">
      <!-- Left: Catalog & Barcode Scanner -->
      <section class="catalog-pane">
        <div class="search-row">
          <input
            class="input"
            [(ngModel)]="searchQuery"
            (keyup.enter)="scanOrSearch()"
            placeholder="Scan barcode / SKU or search products (Enter to add)..."
          />
          <button class="btn btn-secondary" (click)="scanOrSearch()">Scan</button>
        </div>

        <div class="cat-pills">
          <button class="pill" [class.active]="selectedCategory() === null" (click)="selectedCategory.set(null)">All Items</button>
          @for (cat of categories(); track cat.id) {
            <button class="pill" [class.active]="selectedCategory() === cat.id" (click)="selectedCategory.set(cat.id)">
              <span class="swatch" [style.background]="cat.color"></span>
              {{ cat.name }}
            </button>
          }
        </div>

        <div class="product-grid">
          @for (p of filteredProducts(); track p.id) {
            <div class="card card-interactive prod-card" (click)="handleProductClick(p)">
              <div class="prod-top">
                <span class="sku">{{ p.sku }}</span>
                <span class="badge" [class.badge-danger]="p.stock_qty <= p.reorder_level" [class.badge-success]="p.stock_qty > p.reorder_level">
                  {{ p.stock_qty }} {{ p.unit }}
                </span>
              </div>
              <div class="prod-name">{{ p.name }}</div>
              <div class="prod-bottom">
                <strong class="price tabular">\${{ p.selling_price | number:'1.2-2' }}</strong>
                @if (p.has_variants) {
                  <span class="badge badge-brand">{{ p.variants?.length || 0 }} variants</span>
                } @else if (p.batch_number) {
                  <span class="badge badge-neutral">{{ p.batch_number }}</span>
                }
              </div>
            </div>
          }
        </div>
      </section>

      <!-- Right: Active Cart & Checkout -->
      <aside class="card cart-pane">
        <div class="cart-head">
          <div>
            <h3>Active Cart</h3>
            <small>Writes to MySQL Client · Queues to PostgreSQL</small>
          </div>
          <button class="btn btn-secondary btn-sm" (click)="clearCart()" [disabled]="cart().length === 0">Clear</button>
        </div>

        <div class="customer-picker">
          <label>Customer (Loyalty / Wallet / Khata)</label>
          <select class="select" [(ngModel)]="selectedCustomerId">
            <option [ngValue]="null">Walk-in Customer</option>
            @for (c of customers(); track c.id) {
              <option [ngValue]="c.id">{{ c.name }} (Wallet \${{ c.wallet_balance | number:'1.2-2' }} · Khata \${{ c.credit_balance | number:'1.2-2' }})</option>
            }
          </select>
        </div>

        <div class="cart-items">
          @if (cart().length === 0) {
            <div class="empty-cart">Tap any product or scan a barcode to start billing.</div>
          }
          @for (item of cart(); track $index) {
            <div class="cart-row">
              <div class="item-info">
                <strong>{{ item.product.name }}</strong>
                <small>{{ item.variant ? item.variant.label : item.product.sku }} · \${{ item.unit_price | number:'1.2-2' }}</small>
              </div>
              <div class="qty-ctrl">
                <button (click)="updateQty($index, -1)">−</button>
                <span class="tabular">{{ item.quantity }}</span>
                <button (click)="updateQty($index, 1)">+</button>
              </div>
              <div class="line-total tabular">\${{ item.unit_price * item.quantity | number:'1.2-2' }}</div>
            </div>
          }
        </div>

        <div class="cart-summary">
          <div class="sum-row">
            <span>Subtotal</span>
            <span class="tabular">\${{ subtotal() | number:'1.2-2' }}</span>
          </div>
          <div class="sum-row">
            <span>Discount (\$)</span>
            <input class="input discount-input tabular" type="number" min="0" [(ngModel)]="discountAmount" />
          </div>
          <div class="sum-row">
            <span>Tax ({{ taxRate }}%)</span>
            <span class="tabular">\${{ taxAmount() | number:'1.2-2' }}</span>
          </div>
          <div class="sum-row grand">
            <span>Total Due</span>
            <span class="tabular">\${{ grandTotal() | number:'1.2-2' }}</span>
          </div>

          <div class="pay-methods">
            @for (m of paymentMethods; track m.key) {
              <button
                class="method-btn"
                [class.active]="selectedMethod() === m.key"
                (click)="selectedMethod.set(m.key)"
              >
                {{ m.label }}
              </button>
            }
          </div>

          <button class="btn btn-primary charge-btn" [disabled]="cart().length === 0 || charging()" (click)="completeSale()">
            {{ charging() ? 'Processing…' : 'Charge $' + (grandTotal() | number:'1.2-2') }}
          </button>
        </div>
      </aside>
    </div>

    <!-- Variant Picker Modal -->
    @if (variantPickerProduct(); as vp) {
      <div class="modal-backdrop" (click)="variantPickerProduct.set(null)">
        <div class="modal-panel" (click)="$event.stopPropagation()">
          <h3>Select Variant — {{ vp.name }}</h3>
          <p style="color:var(--text-secondary);font-size:0.85rem;margin:4px 0 16px;">Each variant tracks its own SKU, price and stock.</p>
          <div class="variant-grid">
            @for (v of vp.variants ?? []; track v.id) {
              <button class="card card-interactive variant-tile" (click)="addToCart(vp, v); variantPickerProduct.set(null)">
                <strong>{{ v.label }}</strong>
                <small>{{ v.sku }}</small>
                <div class="v-foot">
                  <span class="tabular">\${{ v.selling_price | number:'1.2-2' }}</span>
                  <span class="badge badge-neutral">{{ v.stock_qty }} left</span>
                </div>
              </button>
            }
          </div>
        </div>
      </div>
    }

    <zyra-receipt-modal [sale]="completedSale()" (close)="completedSale.set(null)"></zyra-receipt-modal>
  `,
  styles: [`
    .pos-layout {
      display: grid;
      grid-template-columns: 1fr 390px;
      gap: 20px;
      align-items: start;
    }
    .search-row { display: flex; gap: 10px; margin-bottom: 14px; }
    .cat-pills {
      display: flex;
      gap: 8px;
      flex-wrap: wrap;
      margin-bottom: 16px;
    }
    .pill {
      display: inline-flex;
      align-items: center;
      gap: 6px;
      padding: 7px 14px;
      border-radius: 999px;
      border: 1px solid var(--bg-border);
      background: var(--bg-surface);
      color: var(--text-secondary);
      font-size: 0.82rem;
      font-weight: 600;
      cursor: pointer;
      &.active {
        background: rgb(var(--brand-600));
        color: #fff;
        border-color: transparent;
      }
    }
    .swatch { width: 8px; height: 8px; border-radius: 50%; }
    .product-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(195px, 1fr));
      gap: 14px;
    }
    .prod-card {
      cursor: pointer;
      padding: 15px;
      display: flex;
      flex-direction: column;
      gap: 10px;
      min-height: 132px;
    }
    .prod-top, .prod-bottom {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 6px;
    }
    .sku { font-size: 0.72rem; color: var(--text-muted); font-family: monospace; }
    .prod-name { font-weight: 600; font-size: 0.9rem; line-height: 1.35; flex: 1; }
    .price { font-size: 1.05rem; color: rgb(var(--brand-600)); }

    .cart-pane {
      position: sticky;
      top: 84px;
      display: flex;
      flex-direction: column;
      gap: 14px;
    }
    .cart-head {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      small { color: var(--text-secondary); font-size: 0.74rem; }
    }
    .customer-picker label {
      display: block;
      font-size: 0.75rem;
      font-weight: 600;
      color: var(--text-secondary);
      margin-bottom: 6px;
    }
    .cart-items {
      max-height: 300px;
      overflow-y: auto;
      display: flex;
      flex-direction: column;
      gap: 10px;
      border-top: 1px solid var(--bg-border);
      border-bottom: 1px solid var(--bg-border);
      padding: 12px 0;
    }
    .empty-cart {
      text-align: center;
      color: var(--text-muted);
      font-size: 0.85rem;
      padding: 28px 10px;
    }
    .cart-row {
      display: grid;
      grid-template-columns: 1fr auto 70px;
      align-items: center;
      gap: 8px;
      .item-info {
        strong { display: block; font-size: 0.84rem; }
        small { color: var(--text-secondary); font-size: 0.72rem; }
      }
      .line-total { text-align: right; font-weight: 600; font-size: 0.86rem; }
    }
    .qty-ctrl {
      display: flex;
      align-items: center;
      gap: 6px;
      button {
        width: 24px;
        height: 24px;
        border-radius: 6px;
        border: 1px solid var(--bg-border);
        background: var(--bg-base);
        color: var(--text-primary);
        cursor: pointer;
      }
    }
    .cart-summary { display: flex; flex-direction: column; gap: 8px; }
    .sum-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      font-size: 0.85rem;
      &.grand { font-size: 1.15rem; font-weight: 700; padding-top: 6px; border-top: 1px solid var(--bg-border); }
    }
    .discount-input { width: 92px; padding: 5px 8px; text-align: right; }
    .pay-methods {
      display: grid;
      grid-template-columns: repeat(5, 1fr);
      gap: 6px;
      margin-top: 6px;
    }
    .method-btn {
      padding: 8px 4px;
      border-radius: 9px;
      border: 1px solid var(--bg-border);
      background: var(--bg-base);
      color: var(--text-secondary);
      font-size: 0.72rem;
      font-weight: 600;
      cursor: pointer;
      &.active {
        background: rgba(var(--brand-500), 0.16);
        border-color: rgb(var(--brand-500));
        color: rgb(var(--brand-600));
      }
    }
    .charge-btn { width: 100%; padding: 13px; font-size: 0.98rem; margin-top: 4px; }
    .variant-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px; }
    .variant-tile {
      text-align: left;
      padding: 12px;
      cursor: pointer;
      small { display: block; color: var(--text-muted); font-family: monospace; font-size: 0.72rem; margin: 4px 0 8px; }
      .v-foot { display: flex; justify-content: space-between; align-items: center; }
    }
    @media (max-width: 1024px) {
      .pos-layout { grid-template-columns: 1fr; }
      .cart-pane { position: static; }
    }
  `],
})
export class PosTerminalComponent implements OnInit {
  private readonly api = inject(PosApiService);

  readonly categories = signal<Category[]>([]);
  readonly products = signal<Product[]>([]);
  readonly customers = signal<Customer[]>([]);
  readonly selectedCategory = signal<number | null>(null);
  readonly cart = signal<CartItem[]>([]);
  readonly selectedMethod = signal<SalePaymentInput['method']>('cash');
  readonly variantPickerProduct = signal<Product | null>(null);
  readonly completedSale = signal<Sale | null>(null);
  readonly charging = signal(false);

  searchQuery = '';
  selectedCustomerId: number | null = null;
  discountAmount = 0;
  taxRate = 8.5;

  readonly paymentMethods: Array<{ key: SalePaymentInput['method']; label: string }> = [
    { key: 'cash', label: 'Cash' },
    { key: 'card', label: 'Card' },
    { key: 'mobile', label: 'Mobile' },
    { key: 'wallet', label: 'Wallet' },
    { key: 'khata', label: 'Khata' },
  ];

  readonly filteredProducts = computed(() => {
    const q = this.searchQuery.trim().toLowerCase();
    const cat = this.selectedCategory();
    return this.products().filter((p) => {
      const matchCat = cat === null || p.category_id === cat;
      const matchQ = !q || p.name.toLowerCase().includes(q) || p.sku.toLowerCase().includes(q) || (p.barcode ?? '').includes(q);
      return matchCat && matchQ;
    });
  });

  readonly subtotal = computed(() =>
    this.cart().reduce((sum, item) => sum + item.unit_price * item.quantity, 0)
  );

  readonly taxAmount = computed(() => {
    const taxable = Math.max(0, this.subtotal() - (Number(this.discountAmount) || 0));
    return +(taxable * (this.taxRate / 100)).toFixed(2);
  });

  readonly grandTotal = computed(() => {
    const taxable = Math.max(0, this.subtotal() - (Number(this.discountAmount) || 0));
    return +(taxable + this.taxAmount()).toFixed(2);
  });

  ngOnInit(): void {
    this.loadCatalog();
  }

  loadCatalog(): void {
    this.api.getCatalog().subscribe((res) => {
      this.categories.set(res.categories);
      this.products.set(res.products);
      this.customers.set(res.customers);
      if (res.branch?.tax_rate !== undefined) {
        this.taxRate = Number(res.branch.tax_rate);
      }
    });
  }

  scanOrSearch(): void {
    const q = this.searchQuery.trim().toLowerCase();
    if (!q) return;
    const exact = this.products().find((p) => p.barcode === q || p.sku.toLowerCase() === q);
    if (exact) {
      this.handleProductClick(exact);
      this.searchQuery = '';
    }
  }

  handleProductClick(product: Product): void {
    if (product.has_variants && product.variants && product.variants.length > 0) {
      this.variantPickerProduct.set(product);
      return;
    }
    this.addToCart(product, null);
  }

  addToCart(product: Product, variant: ProductVariant | null): void {
    const unitPrice = Number(variant ? variant.selling_price : product.selling_price);
    this.cart.update((items) => {
      const idx = items.findIndex((i) => i.product.id === product.id && (i.variant?.id ?? null) === (variant?.id ?? null));
      if (idx >= 0) {
        const copy = [...items];
        copy[idx] = { ...copy[idx], quantity: copy[idx].quantity + 1 };
        return copy;
      }
      return [...items, { product, variant, quantity: 1, unit_price: unitPrice }];
    });
  }

  updateQty(index: number, delta: number): void {
    this.cart.update((items) => {
      const copy = [...items];
      const next = copy[index].quantity + delta;
      if (next <= 0) {
        copy.splice(index, 1);
      } else {
        copy[index] = { ...copy[index], quantity: next };
      }
      return copy;
    });
  }

  clearCart(): void {
    this.cart.set([]);
    this.discountAmount = 0;
  }

  completeSale(): void {
    if (this.cart().length === 0) return;
    this.charging.set(true);

    this.api.checkout({
      customer_id: this.selectedCustomerId,
      channel: 'pos',
      discount_amount: Number(this.discountAmount) || 0,
      tax_rate: this.taxRate,
      items: this.cart().map((c) => ({
        product_id: c.product.id,
        variant_id: c.variant?.id ?? null,
        quantity: c.quantity,
        unit_price: c.unit_price,
      })),
      payments: [{ method: this.selectedMethod(), amount: this.grandTotal() }],
    }).subscribe((res) => {
      this.charging.set(false);
      this.completedSale.set(res.sale);
      this.clearCart();
      this.loadCatalog();
    });
  }
}
