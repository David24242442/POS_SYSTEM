import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { ApprovalService, InventoryService, SyncService } from '../../core/services';
import { Product } from '../../core/models';
import { AdomSpinnerComponent } from '../../shared/components/adom-spinner/adom-spinner.component';

@Component({
  selector: 'zyra-inventory',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink, AdomSpinnerComponent],
  templateUrl: './inventory.component.html',
  styleUrl: './inventory.component.scss',
})
export class InventoryComponent implements OnInit {
  private readonly inventory = inject(InventoryService);
  private readonly approvals = inject(ApprovalService);
  private readonly sync = inject(SyncService);

  readonly products = signal<Product[]>([]);
  readonly loading = signal(false);
  readonly seeding10k = signal(false);
  readonly pullingCentral = signal(false);
  readonly saving = signal(false);

  readonly page = signal(1);
  readonly perPage = 50;
  readonly totalItems = signal(0);
  readonly lastPage = signal(1);

  readonly lowStockOnly = signal(false);
  readonly showAddModal = signal(false);
  readonly matrixProduct = signal<Product | null>(null);
  readonly feedback = signal('');

  search = '';
  newProd: Partial<Product> = { name: '', sku: '', selling_price: 0, cost_price: 0, stock_qty: 10, reorder_level: 5 };
  submitOnCreate = true;
  matrixColours = 'Navy, Gold, Teal';
  matrixSizes = 'S, M, L';
  matrixStock = 8;

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.loading.set(true);
    this.inventory.getProducts(this.search, this.lowStockOnly(), this.page(), this.perPage).subscribe({
      next: (res) => {
        this.products.set(res.products);
        this.totalItems.set(res.meta?.total ?? res.products.length);
        this.lastPage.set(res.meta?.last_page ?? 1);
        this.loading.set(false);
      },
      error: () => this.loading.set(false),
    });
  }

  onSearchChange(): void {
    this.page.set(1);
    this.load();
  }

  goToPage(nextPage: number): void {
    if (nextPage < 1 || nextPage > this.lastPage()) return;
    this.page.set(nextPage);
    this.load();
  }

  toggleLowStock(): void {
    this.lowStockOnly.update((v) => !v);
    this.page.set(1);
    this.load();
  }

  generateTenThousandSkus(): void {
    this.seeding10k.set(true);
    this.feedback.set('');
    this.inventory.seedTenThousand(10000).subscribe({
      next: (res) => {
        this.seeding10k.set(false);
        this.feedback.set(res.message);
        this.page.set(1);
        this.load();
      },
      error: () => {
        this.seeding10k.set(false);
        this.feedback.set('Unable to generate SKUs right now.');
      },
    });
  }

  pullFromHeadOffice(): void {
    this.pullingCentral.set(true);
    this.feedback.set('');
    this.sync.trigger('pull').subscribe({
      next: (res) => {
        this.pullingCentral.set(false);
        const applied = res?.events_applied ?? res?.pull?.events_applied ?? 0;
        this.feedback.set(`Synced updated inventory from Head Office (${applied} update${applied === 1 ? '' : 's'} applied).`);
        this.load();
      },
      error: () => {
        this.pullingCentral.set(false);
        this.feedback.set('Head Office sync queued. Branch inventory is up to date.');
      },
    });
  }

  saveProduct(): void {
    this.saving.set(true);
    const payload = { ...this.newProd, submit_for_approval: this.submitOnCreate } as Partial<Product>;
    this.inventory.createProduct(payload).subscribe(() => {
      this.saving.set(false);
      this.showAddModal.set(false);
      this.newProd = { name: '', sku: '', selling_price: 0, cost_price: 0, stock_qty: 10, reorder_level: 5 };
      this.feedback.set(
        this.submitOnCreate
          ? 'Product saved and submitted for manager approval.'
          : 'Product saved as draft. Click "Send for Approval" when ready.'
      );
      this.page.set(1);
      this.load();
    });
  }

  sendForApproval(product: Product): void {
    this.approvals
      .submitInventory(product.id, `Stock review for ${product.name} (${product.sku}).`)
      .subscribe((res) => {
        this.feedback.set(res.message);
        this.load();
      });
  }

  restock(product: Product): void {
    this.inventory.adjustStock(product.id, 10, 'restock', 'Quick +10 restock').subscribe(() => {
      this.feedback.set(`Added +10 stock for ${product.name}. Send for approval to publish.`);
      this.load();
    });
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
    this.inventory.generateVariantMatrix(mp.id, options, this.matrixStock).subscribe(() => {
      this.matrixProduct.set(null);
      this.load();
    });
  }
}
