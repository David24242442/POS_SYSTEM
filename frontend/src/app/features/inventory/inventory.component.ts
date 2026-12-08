import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { RouterLink } from '@angular/router';
import { ApprovalService, InventoryService } from '../../core/services';
import { Product } from '../../core/models';

@Component({
  selector: 'zyra-inventory',
  standalone: true,
  imports: [CommonModule, FormsModule, RouterLink],
  templateUrl: './inventory.component.html',
  styleUrl: './inventory.component.scss',
})
export class InventoryComponent implements OnInit {
  private readonly inventory = inject(InventoryService);
  private readonly approvals = inject(ApprovalService);

  readonly products = signal<Product[]>([]);
  readonly lowStockOnly = signal(false);
  readonly showAddModal = signal(false);
  readonly matrixProduct = signal<Product | null>(null);
  readonly feedback = signal('');

  search = '';
  newProd: Partial<Product> = { name: '', sku: '', selling_price: 0, cost_price: 0, stock_qty: 10, reorder_level: 5 };
  submitOnCreate = true;
  matrixColours = 'Lavender, White, Obsidian';
  matrixSizes = 'S, M, L';
  matrixStock = 8;

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.inventory.getProducts(this.search, this.lowStockOnly()).subscribe((res) => this.products.set(res.products));
  }

  toggleLowStock(): void {
    this.lowStockOnly.update((v) => !v);
    this.load();
  }

  saveProduct(): void {
    const payload = { ...this.newProd, submit_for_approval: this.submitOnCreate } as Partial<Product>;
    this.inventory.createProduct(payload).subscribe(() => {
      this.showAddModal.set(false);
      this.newProd = { name: '', sku: '', selling_price: 0, cost_price: 0, stock_qty: 10, reorder_level: 5 };
      this.feedback.set(
        this.submitOnCreate
          ? 'Product saved and submitted for manager approval.'
          : 'Product saved as draft. Click "Send for Approval" when ready.'
      );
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
