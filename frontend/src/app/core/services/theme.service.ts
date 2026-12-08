import { Injectable, signal, effect } from '@angular/core';
import { BrandPreset, VerticalKey } from '../models/pos.models';

export interface VerticalMeta {
  key: VerticalKey;
  label: string;
  floorLabel: string;
  unitSingular: string;
  tagline: string;
}

export const VERTICAL_CATALOG: Record<VerticalKey, VerticalMeta> = {
  retail: {
    key: 'retail',
    label: 'Retail Store',
    floorLabel: 'Restaurant & Floor',
    unitSingular: 'Counter',
    tagline: 'Barcode scanning, variant matrices & loyalty wallets',
  },
  restaurant: {
    key: 'restaurant',
    label: 'Restaurant & Cafe',
    floorLabel: 'Restaurant & Floor',
    unitSingular: 'Table',
    tagline: 'Live table timers, split bills & kitchen tickets',
  },
  pharmacy: {
    key: 'pharmacy',
    label: 'Pharmacy & Clinic',
    floorLabel: 'Dispensing Floor',
    unitSingular: 'Counter',
    tagline: 'Batch/lot tracking, expiry alerts & tamper-evident logs',
  },
  salon: {
    key: 'salon',
    label: 'Salon & Wellness',
    floorLabel: 'Salon Chairs',
    unitSingular: 'Chair',
    tagline: 'Chair timers, service billing & stylist commissions',
  },
};

@Injectable({ providedIn: 'root' })
export class ThemeService {
  readonly brandPreset = signal<BrandPreset>(
    (localStorage.getItem('zyra_preset') as BrandPreset) || 'zyra-purple'
  );
  readonly vertical = signal<VerticalKey>(
    (localStorage.getItem('zyra_vertical') as VerticalKey) || 'retail'
  );

  constructor() {
    effect(() => {
      const preset = this.brandPreset();
      document.documentElement.setAttribute('data-preset', preset);
      localStorage.setItem('zyra_preset', preset);
    });

    effect(() => {
      localStorage.setItem('zyra_vertical', this.vertical());
    });
  }

  setPreset(preset: BrandPreset): void {
    this.brandPreset.set(preset);
  }

  setVertical(v: VerticalKey): void {
    this.vertical.set(v);
  }

  verticalMeta(): VerticalMeta {
    return VERTICAL_CATALOG[this.vertical()];
  }
}
