import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { OperationsService, ThemeService, VERTICAL_CATALOG } from '../../core/services';
import { BrandPreset } from '../../core/models';

@Component({
  selector: 'zyra-settings',
  standalone: true,
  imports: [CommonModule, FormsModule],
  templateUrl: './settings.component.html',
  styleUrl: './settings.component.scss',
})
export class SettingsComponent implements OnInit {
  readonly theme = inject(ThemeService);
  private readonly ops = inject(OperationsService);

  readonly savedMsg = signal<string>('');
  storeSettings: Record<string, string> = {
    store_name: 'ADOM Flagship Store',
    currency_symbol: '$',
    printer_width: '80mm',
    language: 'en',
    receipt_header: 'ADOM POS · OFFICIAL RECEIPT',
    receipt_footer: 'Thank you for shopping with ADOM!',
  };

  readonly presets: Array<{ key: BrandPreset; label: string; hex: string }> = [
    { key: 'adom-brand', label: 'ADOM Deep Navy', hex: '#0D2137' },
    { key: 'emerald-market', label: 'ADOM Teal', hex: '#157A75' },
    { key: 'orchid-rose', label: 'ADOM Terracotta', hex: '#C94B2A' },
    { key: 'adom-gold', label: 'ADOM Amber Gold', hex: '#E9AB2D' },
    { key: 'indigo-soft', label: 'Royal Indigo', hex: '#4F46E5' },
  ];

  readonly verticalList = Object.values(VERTICAL_CATALOG);

  ngOnInit(): void {
    this.ops.getSettings().subscribe((r) => {
      this.storeSettings = { ...this.storeSettings, ...r.settings };
    });
  }

  saveStoreSettings(): void {
    this.ops.saveSettings(this.storeSettings).subscribe(() => {
      this.savedMsg.set('Saved ✓');
      setTimeout(() => this.savedMsg.set(''), 2000);
    });
  }
}
