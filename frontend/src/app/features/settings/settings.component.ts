import { Component, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ThemeService, VERTICAL_CATALOG } from '../../core/services/theme.service';
import { BrandPreset } from '../../core/models/pos.models';

@Component({
  selector: 'zyra-settings',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="page-header">
      <div>
        <h1>Branches, Vertical &amp; White/Purple Theme</h1>
        <p>Configure your Zyra POS white &amp; light-purple accent palette and reshape the workspace for your vertical.</p>
      </div>
    </div>

    <div class="grid-2">
      <div class="card">
        <h3>White &amp; Light Purple Theme Presets</h3>
        <p class="sub" style="margin:6px 0 16px;">Crisp pure white cards (#ffffff) on a soft lavender canvas (#f8f7fc).</p>
        <div class="preset-grid">
          @for (p of presets; track p.key) {
            <button
              class="preset-card"
              [class.active]="theme.brandPreset() === p.key"
              (click)="theme.setPreset(p.key)"
            >
              <span class="dot" [style.background]="p.hex"></span>
              <span>{{ p.label }}</span>
            </button>
          }
        </div>
      </div>

      <div class="card">
        <h3>Industry Vertical Preset</h3>
        <p class="sub" style="margin:6px 0 16px;">Select your trade — floor labels, KPIs, and vocabulary adapt automatically.</p>
        <div class="vertical-list">
          @for (v of verticalList; track v.key) {
            <button
              class="vertical-card"
              [class.active]="theme.vertical() === v.key"
              (click)="theme.setVertical(v.key)"
            >
              <div>
                <strong>{{ v.label }}</strong>
                <div class="sub">{{ v.tagline }}</div>
              </div>
              <span class="badge" [class.badge-brand]="theme.vertical() === v.key" [class.badge-neutral]="theme.vertical() !== v.key">
                {{ theme.vertical() === v.key ? 'Active' : 'Select' }}
              </span>
            </button>
          }
        </div>
      </div>
    </div>
  `,
  styles: [`
    .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 18px; }
    .sub { font-size: 0.8rem; color: var(--text-secondary); }
    .preset-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .preset-card {
      display: flex; align-items: center; gap: 10px; padding: 12px; border-radius: 12px;
      border: 1px solid var(--bg-border); background: #ffffff; color: var(--text-primary);
      font-weight: 600; cursor: pointer;
      &.active { border-color: rgb(var(--brand-600)); background: rgb(var(--brand-50)); }
      .dot { width: 16px; height: 16px; border-radius: 50%; }
    }
    .vertical-list { display: flex; flex-direction: column; gap: 10px; }
    .vertical-card {
      display: flex; justify-content: space-between; align-items: center; text-align: left;
      gap: 12px; padding: 14px; border-radius: 12px; border: 1px solid var(--bg-border);
      background: #ffffff; color: var(--text-primary); cursor: pointer;
      &.active { border-color: rgb(var(--brand-600)); background: rgb(var(--brand-50)); }
    }
  `],
})
export class SettingsComponent {
  readonly theme = inject(ThemeService);

  readonly presets: Array<{ key: BrandPreset; label: string; hex: string }> = [
    { key: 'zyra-purple', label: 'Zyra White & Light Purple', hex: '#7c3aed' },
    { key: 'indigo-soft', label: 'Soft Indigo', hex: '#4f46e5' },
    { key: 'orchid-rose', label: 'Orchid Lavender', hex: '#a21caf' },
    { key: 'emerald-market', label: 'Emerald Accent', hex: '#059669' },
  ];

  readonly verticalList = Object.values(VERTICAL_CATALOG);
}
