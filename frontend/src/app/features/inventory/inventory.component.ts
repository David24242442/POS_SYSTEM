import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { InventoryService } from '../../core/services';
import { Product } from '../../core/models';

@Component({
  selector: 'zyra-inventory',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './inventory.component.html',
  styleUrl: './inventory.component.scss',
})
export class InventoryComponent implements OnInit {
  private readonly inventory = inject(InventoryService);

  readonly products = signal<Product[]>([]);
  readonly lowStockOnly = signal(false);
  readonly showAddModal = signal(false);
  readonly matrixProduct = signal<Product | null>(null);

  search = '';
  newProd: Partial<Product> = { name: '', sku: '', selling_price: 0, cost_price: 0, stock_qty: 10, reorder_level: 5 };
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
    this.inventory.createProduct(this.newProd).subscribe(() => {
      this.showAddModal.set(false);
      this.newProd = { name: '', sku: '', selling_price: 0, cost_price: 0, stock_qty: 10, reorder_level: 5 };
      this.load();
    });
  }

  restock(product: Product): void {
    this.inventory.adjustStock(product.id, 10, 'restock', 'Quick +10 restock from inventory view').subscribe(() => this.load());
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
