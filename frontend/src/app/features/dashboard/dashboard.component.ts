import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink } from '@angular/router';
import { ReportsService, SyncService, ThemeService } from '../../core/services';
import { Sale } from '../../core/models';
import { ReceiptModalComponent } from '../../shared/components/receipt-modal/receipt-modal.component';

@Component({
  selector: 'zyra-dashboard',
  standalone: true,
  imports: [CommonModule, RouterLink, ReceiptModalComponent],
  templateUrl: './dashboard.component.html',
  styleUrl: './dashboard.component.scss',
})
export class DashboardComponent implements OnInit {
  private readonly reports = inject(ReportsService);
  private readonly sync = inject(SyncService);
  readonly theme = inject(ThemeService);

  readonly data = signal<any>(null);
  readonly syncing = signal(false);
  readonly selectedReceipt = signal<Sale | null>(null);

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.reports.getDashboard().subscribe((d) => this.data.set(d));
  }

  syncNow(): void {
    this.syncing.set(true);
    this.sync.trigger('run').subscribe(() => {
      this.syncing.set(false);
      this.load();
    });
  }

  barHeight(value: number, list: Array<{ revenue: number }>): number {
    const max = Math.max(...list.map((i) => Number(i.revenue) || 0), 1);
    return Math.max(10, Math.round((Number(value) / max) * 100));
  }
}
