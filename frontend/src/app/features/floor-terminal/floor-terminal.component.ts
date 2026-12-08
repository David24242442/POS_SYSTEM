import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink } from '@angular/router';
import { OperationsService, ThemeService } from '../../core/services';
import { FloorUnit } from '../../core/models';

@Component({
  selector: 'zyra-floor-terminal',
  standalone: true,
  imports: [CommonModule, RouterLink],
  templateUrl: './floor-terminal.component.html',
  styleUrl: './floor-terminal.component.scss',
})
export class FloorTerminalComponent implements OnInit {
  private readonly ops = inject(OperationsService);
  readonly theme = inject(ThemeService);
  readonly units = signal<FloorUnit[]>([]);

  ngOnInit(): void {
    this.ops.getFloorUnits().subscribe((res) => this.units.set(res.units));
  }

  setStatus(unit: FloorUnit, status: FloorUnit['status']): void {
    this.ops.updateFloorStatus(unit.id, status).subscribe((res) => {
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
