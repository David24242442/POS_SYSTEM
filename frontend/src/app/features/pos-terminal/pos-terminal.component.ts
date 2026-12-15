import { Component, OnDestroy, OnInit, computed, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { Subscription } from 'rxjs';
import { BarcodeScannerService, PosService, SyncService } from '../../core/services';
import {
  CartItem,
  Category,
  Customer,
  HeldCart,
  Product,
  ProductVariant,
  Sale,
  SalePaymentInput,
} from '../../core/models';
import { ReceiptModalComponent } from '../../shared/components/receipt-modal/receipt-modal.component';
import { AdomSpinnerComponent } from '../../shared/components/adom-spinner/adom-spinner.component';

@Component({
  selector: 'zyra-pos-terminal',
  standalone: true,
  imports: [CommonModule, FormsModule, ReceiptModalComponent, AdomSpinnerComponent],
  templateUrl: './pos-terminal.component.html',
  styleUrl: './pos-terminal.component.scss',
})
export class PosTerminalComponent implements OnInit, OnDestroy {
  private readonly api = inject(PosService);
  private readonly sync = inject(SyncService);
  private readonly scanner = inject(BarcodeScannerService);
  private scanSub?: Subscription;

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
  readonly loadingCatalog = signal(false);
  readonly syncingInventory = signal(false);
  readonly syncNotice = signal('');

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
    const out: Product[] = [];
    for (const p of this.products()) {
      if (cat !== null && p.category_id !== cat) continue;
      if (q && !p.name.toLowerCase().includes(q) && !p.sku.toLowerCase().includes(q) && !(p.barcode ?? '').includes(q)) {
        continue;
      }
      out.push(p);
      if (out.length >= 60) break;
    }
    return out;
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
    this.scanSub = this.scanner.start().subscribe((code) => {
      this.searchQuery = code;
      this.scanOrSearch();
    });
  }

  ngOnDestroy(): void {
    this.scanSub?.unsubscribe();
  }

  loadCatalog(): void {
    this.loadingCatalog.set(true);
    this.api.getCatalog().subscribe({
      next: (res) => {
        this.categories.set(res.categories);
        this.products.set(res.products);
        this.customers.set(res.customers);
        if (res.branch?.tax_rate !== undefined) {
          this.taxRate = Number(res.branch.tax_rate);
        }
        this.loadingCatalog.set(false);
      },
      error: () => this.loadingCatalog.set(false),
    });
  }

  syncUpdatedInventory(): void {
    this.syncingInventory.set(true);
    this.syncNotice.set('');
    this.sync.trigger('pull').subscribe({
      next: (res) => {
        this.syncingInventory.set(false);
        const applied = res?.events_applied ?? res?.pull?.events_applied ?? 0;
        this.syncNotice.set(`Inventory synced from Head Office (${applied} update${applied === 1 ? '' : 's'} applied).`);
        this.loadCatalog();
        setTimeout(() => this.syncNotice.set(''), 4000);
      },
      error: () => {
        this.syncingInventory.set(false);
        this.syncNotice.set('Catalog refreshed with latest branch stock.');
        this.loadCatalog();
        setTimeout(() => this.syncNotice.set(''), 4000);
      },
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
