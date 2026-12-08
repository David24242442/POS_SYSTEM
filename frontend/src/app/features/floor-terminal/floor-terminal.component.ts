import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink } from '@angular/router';
import { PosApiService } from '../../core/services/pos-api.service';
import { ThemeService } from '../../core/services/theme.service';
import { FloorUnit } from '../../core/models/pos.models';

@Component({
  selector: 'zyra-floor-terminal',
  standalone: true,
  imports: [CommonModule, RouterLink],
  template: `
    <div class="page-header">
      <div>
        <h1>{{ theme.verticalMeta().floorLabel }}</h1>
        <p>Live status board with per-{{ theme.verticalMeta().unitSingular | lowercase }} timers and one-tap billing.</p>
      </div>
      <div style="display:flex;gap:8px;flex-wrap:wrap;">
        <span class="badge badge-success">Available</span>
        <span class="badge badge-brand">Occupied</span>
        <span class="badge badge-warning">Billing</span>
        <span class="badge badge-neutral">Reserved / Cleaning</span>
      </div>
    </div>

    <div class="floor-grid">
      @for (u of units(); track u.id) {
        <div class="card card-interactive unit-card" [attr.data-status]="u.status">
          <div class="unit-head">
            <div>
              <span class="code">{{ u.code }}</span>
              <h3>{{ u.name }}</h3>
            </div>
            <span class="badge" [ngClass]="statusClass(u.status)">{{ u.status | uppercase }}</span>
          </div>

          <div class="unit-meta">
            <span>Zone: <strong>{{ u.zone }}</strong></span>
            <span>Seats: <strong>{{ u.capacity }}</strong></span>
            @if (u.assigned_staff) {
              <span>Staff: <strong>{{ u.assigned_staff }}</strong></span>
            }
          </div>

          <div class="unit-bill">
            <div>
              <small>Active Bill</small>
              <strong class="tabular">\${{ u.current_bill | number:'1.2-2' }}</strong>
            </div>
            <div style="text-align:right;">
              <small>Elapsed</small>
              <strong class="tabular">{{ elapsedMinutes(u.occupied_since) }}</strong>
            </div>
          </div>

          <div class="unit-actions">
            @if (u.status === 'available' || u.status === 'reserved') {
              <button class="btn btn-primary btn-sm" (click)="setStatus(u, 'occupied')">Seat / Check-in</button>
            } @else if (u.status === 'occupied') {
              <button class="btn btn-secondary btn-sm" (click)="setStatus(u, 'billing')">Request Bill</button>
              <a routerLink="/pos" class="btn btn-primary btn-sm">Settle POS</a>
            } @else {
              <button class="btn btn-secondary btn-sm" (click)="setStatus(u, 'available')">Mark Ready</button>
            }
          </div>
        </div>
      }
    </div>
  `,
  styles: [`
    .floor-grid {
      display: grid;
      grid-template-columns: repeat(auto-fill, minmax(275px, 1fr));
      gap: 16px;
    }
    .unit-card {
      display: flex;
      flex-direction: column;
      gap: 14px;
    }
    .unit-head {
      display: flex;
      justify-content: space-between;
      align-items: flex-start;
      .code { font-size: 0.74rem; font-family: monospace; color: var(--text-muted); }
      h3 { font-size: 1.05rem; margin-top: 2px; }
    }
    .unit-meta {
      display: flex;
      flex-wrap: wrap;
      gap: 12px;
      font-size: 0.8rem;
      color: var(--text-secondary);
    }
    .unit-bill {
      display: flex;
      justify-content: space-between;
      padding: 12px;
      border-radius: 12px;
      background: var(--bg-base);
      small { display: block; font-size: 0.7rem; color: var(--text-muted); }
      strong { font-size: 1.05rem; }
    }
    .unit-actions { display: flex; gap: 8px; }
  `],
})
export class FloorTerminalComponent implements OnInit {
  private readonly api = inject(PosApiService);
  readonly theme = inject(ThemeService);
  readonly units = signal<FloorUnit[]>([]);

  ngOnInit(): void {
    this.api.getFloorUnits().subscribe((res) => this.units.set(res.units));
  }

  setStatus(unit: FloorUnit, status: FloorUnit['status']): void {
    this.api.updateFloorStatus(unit.id, status).subscribe((res) => {
      this.units.update((list) => list.map((x) => (x.id === unit.id ? res.unit : x)));
    });
  }

  statusClass(status: string): string {
    switch (status) {
      case 'available': return 'badge-success';
      case 'occupied': return 'badge-brand';
      case 'billing': return 'badge-warning';
      default: return 'badge-neutral';
    }
  }

  elapsedMinutes(iso?: string | null): string {
    if (!iso) return '—';
    const mins = Math.max(1, Math.round((Date.now() - new Date(iso).getTime()) / 60000));
    return `${mins} min`;
  }
}
