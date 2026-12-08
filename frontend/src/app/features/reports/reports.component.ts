import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { ReportsService } from '../../core/services';
import { AuditLogEntry } from '../../core/models';

@Component({
  selector: 'zyra-reports',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './reports.component.html',
  styleUrl: './reports.component.scss',
})
export class ReportsComponent implements OnInit {
  private readonly reports = inject(ReportsService);

  readonly report = signal<any>(null);
  readonly logs = signal<AuditLogEntry[]>([]);
  readonly verification = signal<any>(null);

  fromDate = '';
  toDate = '';

  ngOnInit(): void {
    this.loadReport();
    this.reports.getAuditLogs().subscribe((r) => this.logs.set(r.logs));
  }

  loadReport(): void {
    this.reports.getSummary(this.fromDate, this.toDate).subscribe((r) => this.report.set(r));
  }

  salesPdfUrl(): string {
    return this.reports.getSalesReportPdfUrl(this.fromDate, this.toDate);
  }

  inventoryPdfUrl(): string {
    return this.reports.getInventoryReportPdfUrl();
  }

  verifyChain(): void {
    this.reports.verifyAuditChain().subscribe((res) => this.verification.set(res));
  }
}
