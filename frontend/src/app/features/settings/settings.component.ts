import { Component, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { ThemeService, VERTICAL_CATALOG } from '../../core/services/theme.service';
import { BrandPreset, VerticalKey } from '../../core/models/pos.models';

@Component({
  selector: 'zyra-settings',
  standalone: true,
  imports: [CommonModule],
  template: `
    <div class="page-header">
      <div>
        <h1>Workspace Settings, Vertical &amp; Theme</h1>
        <p>Reshape Zyra POS for your trade and customize light / warm-black dark theme and brand accents.</p>
      </div>
    </div>

    <div class="grid-2">
      <!-- Appearance & Brand Color Presets -->
      <div class="card">
        <h3>Theme &amp; Colors</h3>
        <p class="sub" style="margin:6px 0 16px;">Matches the calm Zyra light surface (#f5f5f7) and warm-black dark palette (#0f0f0d / #1a1917).</p>

        <div class="setting-row">
          <div>
            <strong>Color Mode</strong>
            <div class="sub">Switch between crisp Light and Warm-Black Dark surfaces</div>
          </div>
          <button class="btn btn-secondary" (click)="theme.toggleDarkMode()">
            {{ theme.darkMode() ? '☾ Warm Dark Active' : '☀ Crisp Light Active' }}
          </button>
        </div>

        <div style="margin-top:18px;">
          <strong style="display:block;margin-bottom:10px;">Brand Color Preset</strong>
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
      </div>

      <!-- Vertical Switcher -->
      <div class="card">
        <h3>Industry Vertical Preset</h3>
        <p class="sub" style="margin:6px 0 16px;">Select your business type — floor labels, KPIs, and vocabulary adapt immediately.</p>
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
    .setting-row {
      display: flex;
      justify-content: space-between;
      align-items: center;
      gap: 12px;
      padding: 14px;
      border-radius: 12px;
      background: var(--bg-base);
    }
    .preset-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .preset-card {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 12px;
      border-radius: 12px;
      border: 1px solid var(--bg-border);
      background: var(--bg-base);
      color: var(--text-primary);
      font-weight: 600;
      cursor: pointer;
      &.active {
        border-color: rgb(var(--brand-600));
        background: rgba(var(--brand-500), 0.12);
      }
      .dot { width: 16px; height: 16px; border-radius: 50%; }
    }
    .vertical-list { display: flex; flex-direction: column; gap: 10px; }
    .vertical-card {
      display: flex;
      justify-content: space-between;
      align-items: center;
      text-align: left;
      gap: 12px;
      padding: 14px;
      border-radius: 12px;
      border: 1px solid var(--bg-border);
      background: var(--bg-base);
      color: var(--text-primary);
      cursor: pointer;
      &.active {
        border-color: rgb(var(--brand-600));
        background: rgba(var(--brand-500), 0.1);
      }
    }
  `],
})
export class SettingsComponent {
  readonly theme = inject(ThemeService);

  readonly presets: Array<{ key: BrandPreset; label: string; hex: string }> = [
    { key: 'emerald-market', label: 'Emerald Market (Zyra)', hex: '#10b981' },
    { key: 'classic-blue', label: 'Classic Blue', hex: '#3b82f6' },
    { key: 'gold-ledger', label: 'Gold Ledger', hex: '#f59e0b' },
    { key: 'ruby-retail', label: 'Ruby Retail', hex: '#f43f5e' },
  ];

  readonly verticalList = Object.values(VERTICAL_CATALOG);
}
