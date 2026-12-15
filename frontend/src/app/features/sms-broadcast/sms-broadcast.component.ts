import { Component, OnInit, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { FormsModule } from '@angular/forms';
import { BusinessModulesService, SmsBroadcastCampaign } from '../../core/services';
import { AdomSpinnerComponent } from '../../shared/components/adom-spinner/adom-spinner.component';

@Component({
  selector: 'zyra-sms-broadcast',
  standalone: true,
  imports: [CommonModule, FormsModule, AdomSpinnerComponent],
  templateUrl: './sms-broadcast.component.html',
  styleUrl: './sms-broadcast.component.scss',
})
export class SmsBroadcastComponent implements OnInit {
  private readonly biz = inject(BusinessModulesService);

  readonly loading = signal(false);
  readonly sending = signal(false);
  readonly feedback = signal('');
  readonly campaigns = signal<SmsBroadcastCampaign[]>([]);
  readonly counts = signal({ all: 0, vip: 0, gold: 0, credit_due: 0 });

  audience: 'all' | 'vip' | 'gold' | 'credit_due' = 'all';
  message = '';

  readonly templates = [
    { label: 'Weekend Promo', text: 'Hello {name}! Enjoy 10% off all items this weekend at Signature. Show this SMS at checkout.' },
    { label: 'New Arrivals', text: 'Hi {name}, fresh stock just arrived at Signature! Visit us today for exclusive offers.' },
    { label: 'Credit Reminder', text: 'Dear {name}, friendly reminder of your open account balance at Signature. Thank you for your patronage!' },
  ];

  ngOnInit(): void {
    this.load();
  }

  load(): void {
    this.loading.set(true);
    this.biz.getSmsBroadcasts().subscribe({
      next: (r) => {
        this.campaigns.set(r.campaigns);
        this.counts.set(r.audience_counts);
        this.loading.set(false);
      },
      error: () => this.loading.set(false),
    });
  }

  applyTemplate(text: string): void {
    this.message = text;
  }

  smsParts(): number {
    return Math.max(1, Math.ceil((this.message.length || 1) / 160));
  }

  sendCampaign(): void {
    if (!this.message.trim()) return;
    this.sending.set(true);
    this.biz.sendSmsBroadcast(this.audience, this.message.trim()).subscribe({
      next: (res) => {
        this.sending.set(false);
        this.message = '';
        this.feedback.set(res.message);
        this.load();
      },
      error: () => this.sending.set(false),
    });
  }
}
