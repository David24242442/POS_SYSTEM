import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { ThemeService, VERTICAL_CATALOG } from '../../core/services/theme.service';
import { PosApiService } from '../../core/services/pos-api.service';
import { BrandPreset } from '../../core/models/pos.models';

@Component({
  selector: 'zyra-settings',
  standalone: true,
  imports: [CommonModule, FormsModule],
  template: `
    <div class="page-header">
      <div>
        <h1>Branches, Thermal Printer, Vertical &amp; Theme</h1>
        <p>Configure your white &amp; light-purple accent palette, ESC/POS printer width, receipts, language, and vertical.</p>
      </div>
    </div>

    <div class="grid-2" style="margin-bottom:18px;">
      <div class="card">
        <h3>White &amp; Light Purple Theme Presets</h3>
        <p class="sub" style="margin:6px 0 16px;">Crisp pure white cards (#ffffff) on a soft lavender canvas (#f8f7fc).</p>
        <div class="preset-grid">
          @for (p of presets; track p.key) {
            <button class="preset-card" [class.active]="theme.brandPreset() === p.key" (click)="theme.setPreset(p.key)">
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
            <button class="vertical-card" [class.active]="theme.vertical() === v.key" (click)="theme.setVertical(v.key)">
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

    <!-- Store, Language & ESC/POS Thermal Printer Settings (laravel-easy-pos + Posnic) -->
    <div class="card">
      <div style="display:flex;justify-content:space-between;align-items:center;margin-bottom:14px;">
        <div>
          <h3>Store, Receipt &amp; ESC/POS Thermal Printer Settings</h3>
          <p class="sub" style="margin:4px 0 0;">Saved to MySQL settings table (58mm/80mm thermal bridge &amp; multi-language receipts).</p>
        </div>
        <button class="btn btn-primary" (click)="saveStoreSettings()">{{ savedMsg() || 'Save Settings' }}</button>
      </div>

      <div class="form-grid">
        <label>Store Name <input class="input" [(ngModel)]="storeSettings['store_name']" /></label>
        <label>Currency Symbol <input class="input" [(ngModel)]="storeSettings['currency_symbol']" /></label>
        <label>ESC/POS Paper Width
          <select class="select" [(ngModel)]="storeSettings['printer_width']">
            <option value="80mm">80mm Standard Thermal (48 cols)</option>
            <option value="58mm">58mm Mini Thermal (32 cols)</option>
          </select>
        </label>
        <label>Interface / Receipt Language (Posnic i18n)
          <select class="select" [(ngModel)]="storeSettings['language']">
            <option value="en">English (EN)</option>
            <option value="ur">Roman Urdu / English (UR)</option>
            <option value="es">Español (ES)</option>
            <option value="fr">Français (FR)</option>
          </select>
        </label>
        <label style="grid-column:1 / -1;">Receipt Header <input class="input" [(ngModel)]="storeSettings['receipt_header']" /></label>
        <label style="grid-column:1 / -1;">Receipt Footer <input class="input" [(ngModel)]="storeSettings['receipt_footer']" /></label>
      </div>
    </div>
  `,
  styles: [`
    .grid-2 { display: grid; grid-template-columns: repeat(auto-fit, minmax(340px, 1fr)); gap: 18px; }
    .sub { font-size: 0.8rem; color: var(--text-secondary); }
    .preset-grid { display: grid; grid-template-columns: repeat(2, 1fr); gap: 10px; }
    .preset-card { display: flex; align-items: center; gap: 10px; padding: 12px; border-radius: 12px; border: 1px solid var(--bg-border); background: #ffffff; color: var(--text-primary); font-weight: 600; cursor: pointer; &.active { border-color: rgb(var(--brand-600)); background: rgb(var(--brand-50)); } .dot { width: 16px; height: 16px; border-radius: 50%; } }
    .vertical-list { display: flex; flex-direction: column; gap: 10px; }
    .vertical-card { display: flex; justify-content: space-between; align-items: center; text-align: left; gap: 12px; padding: 14px; border-radius: 12px; border: 1px solid var(--bg-border); background: #ffffff; color: var(--text-primary); cursor: pointer; &.active { border-color: rgb(var(--brand-600)); background: rgb(var(--brand-50)); } }
    .form-grid { display:grid; grid-template-columns: repeat(auto-fit, minmax(220px, 1fr)); gap:12px; label { display:flex; flex-direction:column; gap:5px; font-size:0.8rem; font-weight:600; color:var(--text-secondary); } }
  `],
})
export class SettingsComponent implements OnInit {
  readonly theme = inject(ThemeService);
  private readonly api = inject(PosApiService);

  readonly savedMsg = signal<string>('');
  storeSettings: Record<string, string> = {
    store_name: 'Zyra Flagship Counter',
    currency_symbol: '$',
    printer_width: '80mm',
    language: 'en',
    receipt_header: 'ZYRA POS · OFFICIAL RECEIPT',
    receipt_footer: 'Thank you for shopping with us!',
  };

  readonly presets: Array<{ key: BrandPreset; label: string; hex: string }> = [
    { key: 'zyra-purple', label: 'Zyra White & Light Purple', hex: '#7c3aed' },
    { key: 'indigo-soft', label: 'Soft Indigo', hex: '#4f46e5' },
    { key: 'orchid-rose', label: 'Orchid Lavender', hex: '#a21caf' },
    { key: 'emerald-market', label: 'Emerald Accent', hex: '#059669' },
  ];

  readonly verticalList = Object.values(VERTICAL_CATALOG);

  ngOnInit(): void {
    this.api.getSettings().subscribe((r) => {
      this.storeSettings = { ...this.storeSettings, ...r.settings };
    });
  }

  saveStoreSettings(): void {
    this.api.saveSettings(this.storeSettings).subscribe(() => {
      this.savedMsg.set('Saved ✓');
      setTimeout(() => this.savedMsg.set(''), 2000);
    });
  }
}
