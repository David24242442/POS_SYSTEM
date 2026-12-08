import { Component, OnInit, computed, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { PosApiService } from '../../core/services/pos-api.service';
import {
  CartItem,
  Category,
  Customer,
  HeldCart,
  Product,
  ProductVariant,
  Sale,
  SalePaymentInput,
} from '../../core/models/pos.models';
import { ReceiptModalComponent } from '../../shared/components/receipt-modal/receipt-modal.component';

@Component({
  selector: 'zyra-pos-terminal',
  standalone: true,
  imports: [CommonModule, FormsModule, ReceiptModalComponent],
  template: `
    <!-- Top Multi-Tab Strip (Posnic Held Orders + Easy-POS Service Invoice + Quick Role Switcher) -->
    <div class="pos-topbar">
      <div class="tab-bar" style="margin-bottom:0;">
        <button class="tab-btn" [class.active]="mode() === 'counter'" (click)="mode.set('counter')">Counter POS</button>
        <button class="tab-btn" [class.active]="mode() === 'held'" (click)="mode.set('held')">
          Held / Parked Orders ({{ heldCarts().length }})
        </button>
      </div>
      <div class="role-switcher">
        <span class="badge badge-neutral">Active Till Role:</span>
        @for (r of roles; track r) {
          <button class="btn btn-sm" [class.btn-primary]="activeRole() === r" [class.btn-secondary]="activeRole() !== r" (click)="activeRole.set(r)">
            {{ r | titlecase }}
          </button>
        }
        <button class="btn btn-soft btn-sm" (click)="showServiceModal.set(true)">+ Service Line</button>
      </div>
    </div>

    @if (mode() === 'held') {
      <div class="card">
        <div class="cart-head" style="margin-bottom:14px;">
          <div>
            <h3>Held / Parked Carts</h3>
            <small>Persisted in MySQL client (offline-resilient Posnic / Easy-POS till recovery)</small>
          </div>
          <button class="btn btn-secondary btn-sm" (click)="mode.set('counter')">Back to Counter</button>
        </div>
        @if (heldCarts().length === 0) {
          <p style="color:var(--text-secondary);font-size:0.88rem;">No parked orders right now. Click "Hold Cart" on the POS counter to park an order.</p>
        } @else {
          <div class="held-grid">
            @for (h of heldCarts(); track h.id) {
              <div class="card held-card">
                <div class="prod-top">
                  <strong>{{ h.reference_label }}</strong>
                  <span class="badge badge-brand tabular">\${{ h.estimated_total | number:'1.2-2' }}</span>
                </div>
                <small style="color:var(--text-secondary);">{{ h.items_json.length }} items · {{ h.created_at | date:'short' }}</small>
                <div style="display:flex;gap:8px;margin-top:8px;">
                  <button class="btn btn-primary btn-sm" (click)="resumeHeld(h)">Resume Cart</button>
                  <button class="btn btn-secondary btn-sm" (click)="removeHeld(h.id)">Delete</button>
                </div>
              </div>
            }
          </div>
        }
      </div>
    } @else {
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

        <!-- Right: Active Cart with Per-Item Discount, Hold Cart & Split Tender -->
        <aside class="card cart-pane">
          <div class="cart-head">
            <div>
              <h3>Active Cart</h3>
              <small>Per-item discounts · Split tender · MySQL → PG</small>
            </div>
            <div style="display:flex;gap:6px;">
              <button class="btn btn-soft btn-sm" (click)="parkCurrentCart()" [disabled]="cart().length === 0">Hold</button>
              <button class="btn btn-secondary btn-sm" (click)="clearCart()" [disabled]="cart().length === 0">Clear</button>
            </div>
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
              <div class="empty-cart">Tap any product, scan a barcode, or click "+ Service Line" to bill.</div>
            }
            @for (item of cart(); track $index) {
              <div class="cart-row">
                <div class="item-info">
                  <strong>{{ item.custom_name || item.product?.name }}</strong>
                  <small>{{ item.variant ? item.variant.label : (item.product?.sku || 'SVC-CUSTOM') }} · \${{ item.unit_price | number:'1.2-2' }}</small>
                  <div class="item-disc-row">
                    <span>Item Disc \$</span>
                    <input
                      type="number"
                      min="0"
                      step="0.5"
                      class="mini-disc tabular"
                      [ngModel]="item.discount_amount || 0"
                      (ngModelChange)="updateItemDiscount($index, $event)"
                    />
                  </div>
                </div>
                <div class="qty-ctrl">
                  <button (click)="updateQty($index, -1)">−</button>
                  <span class="tabular">{{ item.quantity }}</span>
                  <button (click)="updateQty($index, 1)">+</button>
                </div>
                <div class="line-total tabular">\${{ lineNet(item) | number:'1.2-2' }}</div>
              </div>
            }
          </div>

          <div class="cart-summary">
            <div class="sum-row"><span>Subtotal</span><span class="tabular">\${{ subtotal() | number:'1.2-2' }}</span></div>
            @if (itemDiscountTotal() > 0) {
              <div class="sum-row"><span>Item Discounts</span><span class="tabular">-\${{ itemDiscountTotal() | number:'1.2-2' }}</span></div>
            }
            <div class="sum-row">
              <span>Cart Discount (\$)</span>
              <input class="input discount-input tabular" type="number" min="0" [(ngModel)]="discountAmount" />
            </div>
            <div class="sum-row"><span>Tax ({{ taxRate }}%)</span><span class="tabular">\${{ taxAmount() | number:'1.2-2' }}</span></div>
            <div class="sum-row grand"><span>Total Due</span><span class="tabular">\${{ grandTotal() | number:'1.2-2' }}</span></div>

            <!-- Single or Multi-Tender Split Payment (SimplePOS feature) -->
            <div class="split-toggle">
              <label style="display:flex;align-items:center;gap:6px;font-size:0.78rem;font-weight:600;color:var(--text-secondary);cursor:pointer;">
                <input type="checkbox" [checked]="splitMode()" (change)="toggleSplitMode()" />
                Split Payment (Multiple Methods)
              </label>
            </div>

            @if (!splitMode()) {
              <div class="pay-methods">
                @for (m of paymentMethods; track m.key) {
                  <button class="method-btn" [class.active]="selectedMethod() === m.key" (click)="selectedMethod.set(m.key)">
                    {{ m.label }}
                  </button>
                }
              </div>
            } @else {
              <div class="split-box">
                @for (sp of splitPayments(); track $index) {
                  <div class="split-row">
                    <select class="select" [(ngModel)]="sp.method">
                      @for (m of paymentMethods; track m.key) {
                        <option [value]="m.key">{{ m.label }}</option>
                      }
                    </select>
                    <input class="input tabular" type="number" step="0.01" min="0" [(ngModel)]="sp.amount" />
                    <button class="btn btn-secondary btn-sm" (click)="removeSplit($index)" [disabled]="splitPayments().length <= 1">✕</button>
                  </div>
                }
                <div style="display:flex;justify-content:space-between;align-items:center;font-size:0.76rem;">
                  <button class="btn btn-soft btn-sm" (click)="addSplit()">+ Add Payment Line</button>
                  <span class="tabular">Split Sum: <strong>\${{ splitSum() | number:'1.2-2' }}</strong></span>
                </div>
              </div>
            }

            <button class="btn btn-primary charge-btn" [disabled]="cart().length === 0 || charging()" (click)="completeSale()">
              {{ charging() ? 'Processing…' : 'Charge $' + (grandTotal() | number:'1.2-2') }}
            </button>
          </div>
        </aside>
      </div>
    }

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

    <!-- Custom Service Line Modal (mailmug/laravel-easy-pos invoice mode) -->
    @if (showServiceModal()) {
      <div class="modal-backdrop" (click)="showServiceModal.set(false)">
        <div class="modal-panel" (click)="$event.stopPropagation()">
          <h3>Add Custom Service / Non-Stock Line</h3>
          <p style="color:var(--text-secondary);font-size:0.83rem;margin:4px 0 14px;">Bill services, repair fees, or custom labor directly on a POS invoice.</p>
          <div style="display:flex;flex-direction:column;gap:12px;">
            <label style="font-size:0.8rem;font-weight:600;color:var(--text-secondary);">Service Description
              <input class="input" [(ngModel)]="serviceDraft.name" placeholder="e.g. Express Delivery / Device Repair" />
            </label>
            <label style="font-size:0.8rem;font-weight:600;color:var(--text-secondary);">Price (\$)
              <input class="input" type="number" step="0.01" min="0" [(ngModel)]="serviceDraft.price" />
            </label>
            <div style="display:flex;justify-content:flex-end;gap:8px;margin-top:6px;">
              <button class="btn btn-secondary" (click)="showServiceModal.set(false)">Cancel</button>
              <button class="btn btn-primary" (click)="addServiceLine()">Add to Cart</button>
            </div>
          </div>
        </div>
      </div>
    }

    <zyra-receipt-modal [sale]="completedSale()" (close)="completedSale.set(null)"></zyra-receipt-modal>
  `,
  styles: [`
    .pos-topbar { display:flex; flex-wrap:wrap; justify-content:space-between; align-items:center; gap:12px; margin-bottom:16px; }
    .role-switcher { display:flex; align-items:center; gap:6px; flex-wrap:wrap; }
    .held-grid { display:grid; grid-template-columns:repeat(auto-fill, minmax(240px, 1fr)); gap:12px; }
    .held-card { padding:14px; display:flex; flex-direction:column; gap:6px; }
    .pos-layout { display: grid; grid-template-columns: 1fr 405px; gap: 20px; align-items: start; }
    .search-row { display: flex; gap: 10px; margin-bottom: 14px; }
    .cat-pills { display: flex; gap: 8px; flex-wrap: wrap; margin-bottom: 16px; }
    .pill {
      display: inline-flex; align-items: center; gap: 6px; padding: 7px 14px; border-radius: 999px;
      border: 1px solid var(--bg-border); background: #fff; color: var(--text-secondary);
      font-size: 0.82rem; font-weight: 600; cursor: pointer;
      &.active { background: rgb(var(--brand-600)); color: #fff; border-color: transparent; }
    }
    .swatch { width: 8px; height: 8px; border-radius: 50%; }
    .product-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(195px, 1fr)); gap: 14px; }
    .prod-card { cursor: pointer; padding: 15px; display: flex; flex-direction: column; gap: 10px; min-height: 128px; }
    .prod-top, .prod-bottom { display: flex; justify-content: space-between; align-items: center; gap: 6px; }
    .sku { font-size: 0.72rem; color: var(--text-muted); font-family: monospace; }
    .prod-name { font-weight: 600; font-size: 0.9rem; line-height: 1.35; flex: 1; }
    .price { font-size: 1.05rem; color: rgb(var(--brand-700)); }
    .cart-pane { position: sticky; top: 80px; display: flex; flex-direction: column; gap: 12px; }
    .cart-head { display: flex; justify-content: space-between; align-items: flex-start; small { color: var(--text-secondary); font-size: 0.74rem; } }
    .customer-picker label { display: block; font-size: 0.75rem; font-weight: 600; color: var(--text-secondary); margin-bottom: 6px; }
    .cart-items { max-height: 280px; overflow-y: auto; display: flex; flex-direction: column; gap: 10px; border-top: 1px solid var(--bg-border); border-bottom: 1px solid var(--bg-border); padding: 10px 0; }
    .empty-cart { text-align: center; color: var(--text-muted); font-size: 0.85rem; padding: 26px 10px; }
    .cart-row { display: grid; grid-template-columns: 1fr auto 68px; align-items: start; gap: 8px; }
    .item-info { strong { display: block; font-size: 0.84rem; } small { color: var(--text-secondary); font-size: 0.72rem; } }
    .item-disc-row { display:flex; align-items:center; gap:6px; margin-top:4px; font-size:0.7rem; color:var(--text-secondary); }
    .mini-disc { width:58px; padding:2px 6px; border:1px solid var(--bg-border); border-radius:6px; font-size:0.74rem; text-align:right; }
    .line-total { text-align: right; font-weight: 600; font-size: 0.86rem; }
    .qty-ctrl { display: flex; align-items: center; gap: 5px; button { width: 24px; height: 24px; border-radius: 6px; border: 1px solid var(--bg-border); background: var(--bg-base); color: var(--text-primary); cursor: pointer; } }
    .cart-summary { display: flex; flex-direction: column; gap: 8px; }
    .sum-row { display: flex; justify-content: space-between; align-items: center; font-size: 0.84rem; &.grand { font-size: 1.15rem; font-weight: 700; padding-top: 6px; border-top: 1px solid var(--bg-border); } }
    .discount-input { width: 88px; padding: 5px 8px; text-align: right; }
    .pay-methods { display: grid; grid-template-columns: repeat(5, 1fr); gap: 6px; }
    .method-btn { padding: 8px 4px; border-radius: 9px; border: 1px solid var(--bg-border); background: #fff; color: var(--text-secondary); font-size: 0.72rem; font-weight: 600; cursor: pointer; &.active { background: rgb(var(--brand-100)); border-color: rgb(var(--brand-500)); color: rgb(var(--brand-700)); } }
    .split-box { display:flex; flex-direction:column; gap:8px; padding:10px; background:rgb(var(--brand-50)); border-radius:10px; }
    .split-row { display:grid; grid-template-columns: 1fr 95px auto; gap:6px; }
    .charge-btn { width: 100%; padding: 12px; font-size: 0.96rem; margin-top: 4px; }
    .variant-grid { display: grid; grid-template-columns: repeat(auto-fill, minmax(150px, 1fr)); gap: 10px; }
    .variant-tile { text-align: left; padding: 12px; cursor: pointer; small { display: block; color: var(--text-muted); font-family: monospace; font-size: 0.72rem; margin: 4px 0 8px; } .v-foot { display: flex; justify-content: space-between; align-items: center; } }
    @media (max-width: 1024px) { .pos-layout { grid-template-columns: 1fr; } .cart-pane { position: static; } }
  `],
})
export class PosTerminalComponent implements OnInit {
  private readonly api = inject(PosApiService);

  readonly mode = signal<'counter' | 'held'>('counter');
  readonly roles = ['owner', 'manager', 'cashier'] as const;
  readonly activeRole = signal<'owner' | 'manager' | 'cashier'>('owner');

  readonly categories = signal<Category[]>([]);
  readonly products = signal<Product[]>([]);
  readonly customers = signal<Customer[]>([]);
  readonly heldCarts = signal<HeldCart[]>([]);
  readonly selectedCategory = signal<number | null>(null);
  readonly cart = signal<CartItem[]>([]);
  readonly selectedMethod = signal<SalePaymentInput['method']>('cash');
  readonly splitMode = signal(false);
  readonly splitPayments = signal<SalePaymentInput[]>([{ method: 'cash', amount: 0 }]);
  readonly variantPickerProduct = signal<Product | null>(null);
  readonly showServiceModal = signal(false);
  readonly completedSale = signal<Sale | null>(null);
  readonly charging = signal(false);

  searchQuery = '';
  selectedCustomerId: number | null = null;
  activeHeldCartId: number | null = null;
  discountAmount = 0;
  taxRate = 8.5;
  serviceDraft = { name: 'Custom Service / Labor', price: 25 };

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

  readonly itemDiscountTotal = computed(() =>
    this.cart().reduce((sum, item) => sum + (Number(item.discount_amount) || 0), 0)
  );

  readonly taxAmount = computed(() => {
    const taxable = Math.max(0, this.subtotal() - this.itemDiscountTotal() - (Number(this.discountAmount) || 0));
    return +(taxable * (this.taxRate / 100)).toFixed(2);
  });

  readonly grandTotal = computed(() => {
    const taxable = Math.max(0, this.subtotal() - this.itemDiscountTotal() - (Number(this.discountAmount) || 0));
    return +(taxable + this.taxAmount()).toFixed(2);
  });

  readonly splitSum = computed(() =>
    this.splitPayments().reduce((sum, p) => sum + (Number(p.amount) || 0), 0)
  );

  ngOnInit(): void {
    this.loadCatalog();
    this.loadHeldCarts();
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

  loadHeldCarts(): void {
    this.api.getHeldCarts().subscribe((res) => this.heldCarts.set(res.held_carts));
  }

  lineNet(item: CartItem): number {
    return Math.max(0, item.unit_price * item.quantity - (Number(item.discount_amount) || 0));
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
      const idx = items.findIndex((i) => i.product?.id === product.id && (i.variant?.id ?? null) === (variant?.id ?? null));
      if (idx >= 0) {
        const copy = [...items];
        copy[idx] = { ...copy[idx], quantity: copy[idx].quantity + 1 };
        return copy;
      }
      return [...items, { product, variant, quantity: 1, unit_price: unitPrice, discount_amount: 0 }];
    });
  }

  addServiceLine(): void {
    if (!this.serviceDraft.name.trim()) return;
    this.cart.update((items) => [
      ...items,
      { product: null, custom_name: this.serviceDraft.name.trim(), quantity: 1, unit_price: Number(this.serviceDraft.price) || 0, discount_amount: 0 },
    ]);
    this.showServiceModal.set(false);
    this.serviceDraft = { name: 'Custom Service / Labor', price: 25 };
  }

  updateQty(index: number, delta: number): void {
    this.cart.update((items) => {
      const copy = [...items];
      const next = copy[index].quantity + delta;
      if (next <= 0) copy.splice(index, 1);
      else copy[index] = { ...copy[index], quantity: next };
      return copy;
    });
  }

  updateItemDiscount(index: number, value: number): void {
    this.cart.update((items) => {
      const copy = [...items];
      copy[index] = { ...copy[index], discount_amount: Math.max(0, Number(value) || 0) };
      return copy;
    });
  }

  toggleSplitMode(): void {
    const next = !this.splitMode();
    this.splitMode.set(next);
    if (next) {
      const half = +(this.grandTotal() / 2).toFixed(2);
      this.splitPayments.set([
        { method: 'cash', amount: half },
        { method: 'card', amount: +(this.grandTotal() - half).toFixed(2) },
      ]);
    }
  }

  addSplit(): void {
    const rem = Math.max(0, +(this.grandTotal() - this.splitSum()).toFixed(2));
    this.splitPayments.update((list) => [...list, { method: 'mobile', amount: rem }]);
  }

  removeSplit(idx: number): void {
    this.splitPayments.update((list) => list.filter((_, i) => i !== idx));
  }

  parkCurrentCart(): void {
    if (this.cart().length === 0) return;
    const label = `Hold #${this.heldCarts().length + 1} (${new Date().toLocaleTimeString([], { hour: '2-digit', minute: '2-digit' })})`;
    this.api.holdCart({
      reference_label: label,
      customer_id: this.selectedCustomerId,
      discount_amount: Number(this.discountAmount) || 0,
      estimated_total: this.grandTotal(),
      items: this.cart().map((c) => ({
        product_id: c.product?.id ?? null,
        variant_id: c.variant?.id ?? null,
        custom_name: c.custom_name,
        name: c.custom_name || c.product?.name || 'Item',
        sku: c.variant?.sku || c.product?.sku || 'SVC-CUSTOM',
        quantity: c.quantity,
        unit_price: c.unit_price,
        discount_amount: c.discount_amount ?? 0,
      })),
    }).subscribe(() => {
      this.clearCart();
      this.loadHeldCarts();
    });
  }

  resumeHeld(h: HeldCart): void {
    this.activeHeldCartId = h.id;
    this.selectedCustomerId = h.customer_id ?? null;
    this.discountAmount = Number(h.discount_amount) || 0;
    this.cart.set(
      h.items_json.map((row) => ({
        product: row.product_id ? (this.products().find((p) => p.id === row.product_id) ?? null) : null,
        custom_name: row.custom_name || (!row.product_id ? row.name : undefined),
        quantity: row.quantity,
        unit_price: row.unit_price,
        discount_amount: row.discount_amount ?? 0,
      }))
    );
    this.mode.set('counter');
  }

  removeHeld(id: number): void {
    this.api.deleteHeldCart(id).subscribe(() => this.loadHeldCarts());
  }

  clearCart(): void {
    this.cart.set([]);
    this.discountAmount = 0;
    this.activeHeldCartId = null;
    this.splitMode.set(false);
  }

  completeSale(): void {
    if (this.cart().length === 0) return;
    this.charging.set(true);

    const payments: SalePaymentInput[] = this.splitMode()
      ? this.splitPayments().filter((p) => Number(p.amount) > 0)
      : [{ method: this.selectedMethod(), amount: this.grandTotal() }];

    this.api.checkout({
      customer_id: this.selectedCustomerId,
      held_cart_id: this.activeHeldCartId,
      channel: 'pos',
      discount_amount: Number(this.discountAmount) || 0,
      tax_rate: this.taxRate,
      items: this.cart().map((c) => ({
        product_id: c.product?.id ?? null,
        variant_id: c.variant?.id ?? null,
        custom_name: c.custom_name,
        quantity: c.quantity,
        unit_price: c.unit_price,
        discount_amount: c.discount_amount ?? 0,
      })),
      payments,
    }).subscribe((res) => {
      this.charging.set(false);
      this.completedSale.set(res.sale);
      this.clearCart();
      this.loadCatalog();
      this.loadHeldCarts();
    });
  }
}
