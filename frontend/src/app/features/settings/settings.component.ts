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
