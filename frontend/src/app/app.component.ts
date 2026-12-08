import { Component, HostListener, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { ThemeService } from './core/services/theme.service';
import { PosApiService } from './core/services/pos-api.service';
import { ZyraCommandDrawerComponent } from './shared/components/zyra-command-drawer/zyra-command-drawer.component';

@Component({
  selector: 'zyra-root',
  standalone: true,
  imports: [CommonModule, RouterOutlet, RouterLink, RouterLinkActive, ZyraCommandDrawerComponent],
  template: `
    <div class="app-shell">
      <!-- White & Light Purple Multi-Tab Sidebar -->
      <aside class="sidebar" [class.mobile-open]="mobileMenu()">
        <div class="brand-lockup">
          <div class="brand-mark">Z</div>
          <div>
            <div class="brand-name">Zyra POS</div>
            <div class="brand-sub">White &amp; Purple · Dual-DB</div>
          </div>
        </div>

        <nav class="nav-list">
          <div class="nav-section">Overview</div>
          <a routerLink="/dashboard" routerLinkActive="active" (click)="mobileMenu.set(false)"><span>◫</span> Dashboard</a>
          <button class="nav-btn" (click)="commandOpen.set(true); mobileMenu.set(false)"><span>✦</span> Zyra Command AI</button>

          <div class="nav-section">Sell</div>
          <a routerLink="/pos" routerLinkActive="active" (click)="mobileMenu.set(false)"><span>▣</span> POS Terminal</a>
          <a routerLink="/invoices" routerLinkActive="active" (click)="mobileMenu.set(false)"><span>▤</span> Invoices &amp; Returns</a>
          <a routerLink="/floor" routerLinkActive="active" (click)="mobileMenu.set(false)"><span>⊞</span> {{ theme.verticalMeta().floorLabel }}</a>
          <a routerLink="/online-store" routerLinkActive="active" (click)="mobileMenu.set(false)"><span>◈</span> Online Store</a>
          <a routerLink="/delivery" routerLinkActive="active" (click)="mobileMenu.set(false)"><span>➤</span> Delivery &amp; Riders</a>

          <div class="nav-section">Catalog &amp; Stock</div>
          <a routerLink="/inventory" routerLinkActive="active" (click)="mobileMenu.set(false)"><span>◧</span> Inventory &amp; Variants</a>
          <a routerLink="/purchases" routerLinkActive="active" (click)="mobileMenu.set(false)"><span>⬒</span> Purchases &amp; Suppliers</a>

          <div class="nav-section">People &amp; CRM</div>
          <a routerLink="/customers" routerLinkActive="active" (click)="mobileMenu.set(false)"><span>◎</span> Customers &amp; Khata</a>
          <a routerLink="/staff-hr" routerLinkActive="active" (click)="mobileMenu.set(false)"><span>◉</span> Staff, Roles &amp; HR</a>

          <div class="nav-section">Finance &amp; Sync</div>
          <a routerLink="/accounting" routerLinkActive="active" (click)="mobileMenu.set(false)"><span>◩</span> Accounting &amp; Expenses</a>
          <a routerLink="/reports" routerLinkActive="active" (click)="mobileMenu.set(false)"><span>▥</span> Reports &amp; Audit</a>
          <a routerLink="/sync" routerLinkActive="active" (click)="mobileMenu.set(false)">
            <span>⇄</span> MySQL ⇄ PostgreSQL
            @if (api.pendingOutboxCount() > 0) {
              <span class="badge badge-warning" style="margin-left:auto;">{{ api.pendingOutboxCount() }}</span>
            }
          </a>
          <a routerLink="/settings" routerLinkActive="active" (click)="mobileMenu.set(false)"><span>⚙</span> Branches &amp; Settings</a>
        </nav>

        <div class="sidebar-footer">
          <div class="db-pill">
            <span class="dot" [class.online]="api.apiOnline()"></span>
            <div>
              <strong>MySQL 8 Client</strong>
              <small>Syncs → PostgreSQL 16</small>
            </div>
          </div>
        </div>
      </aside>

      <!-- Main Column -->
      <div class="main-col">
        <header class="topbar">
          <div class="topbar-left">
            <button class="btn btn-secondary btn-sm mobile-toggle" (click)="mobileMenu.set(!mobileMenu())">☰</button>
            <span class="badge badge-brand">{{ theme.verticalMeta().label }}</span>
            <span class="branch-tag">BR-001 · Flagship Counter</span>
          </div>

          <!-- Top Quick-Access Tab Strip -->
          <div class="top-tabs">
            <a routerLink="/dashboard" routerLinkActive="active">Overview</a>
            <a routerLink="/pos" routerLinkActive="active">POS</a>
            <a routerLink="/inventory" routerLinkActive="active">Inventory</a>
            <a routerLink="/customers" routerLinkActive="active">Customers</a>
            <a routerLink="/online-store" routerLinkActive="active">Storefront</a>
            <a routerLink="/staff-hr" routerLinkActive="active">HR</a>
            <a routerLink="/sync" routerLinkActive="active">DB Sync</a>
          </div>

          <div class="topbar-right">
            <button class="command-trigger" (click)="commandOpen.set(true)">
              <span>✦ Zyra Command</span>
              <kbd>Ctrl K</kbd>
            </button>
          </div>
        </header>

        <main class="content-area">
          <router-outlet></router-outlet>
        </main>
      </div>
    </div>

    <zyra-command-drawer [open]="commandOpen()" (close)="commandOpen.set(false)"></zyra-command-drawer>
  `,
  styles: [`
    .app-shell { display: grid; grid-template-columns: 252px 1fr; min-height: 100vh; }
    .sidebar {
      background: #ffffff;
      border-right: 1px solid var(--bg-border);
      display: flex;
      flex-direction: column;
      padding: 16px 12px;
      position: sticky;
      top: 0;
      height: 100vh;
    }
    .brand-lockup {
      display: flex;
      align-items: center;
      gap: 11px;
      padding: 4px 8px 14px;
      border-bottom: 1px solid var(--bg-border);
      margin-bottom: 8px;
    }
    .brand-mark {
      width: 36px; height: 36px; border-radius: 11px;
      background: linear-gradient(135deg, rgb(var(--brand-500)), rgb(var(--brand-700)));
      color: #fff; font-family: var(--font-heading); font-weight: 800; font-size: 1.1rem;
      display: grid; place-items: center;
    }
    .brand-name { font-family: var(--font-heading); font-weight: 700; font-size: 1rem; color: var(--text-primary); }
    .brand-sub { font-size: 0.7rem; color: var(--text-secondary); }
    .nav-list { flex: 1; display: flex; flex-direction: column; gap: 2px; overflow-y: auto; }
    .nav-section {
      font-size: 0.67rem; font-weight: 700; text-transform: uppercase;
      letter-spacing: 0.08em; color: rgb(var(--brand-500)); padding: 10px 10px 3px;
    }
    .nav-list a, .nav-btn {
      display: flex; align-items: center; gap: 9px; padding: 8px 11px; border-radius: 10px;
      color: var(--text-secondary); text-decoration: none; font-size: 0.84rem; font-weight: 500;
      border: none; background: transparent; width: 100%; text-align: left; cursor: pointer;
      transition: all 0.15s var(--ease-ios);
      &:hover { background: rgb(var(--brand-50)); color: rgb(var(--brand-700)); }
      &.active { background: rgb(var(--brand-100)); color: rgb(var(--brand-700)); font-weight: 600; }
    }
    .sidebar-footer { padding-top: 10px; border-top: 1px solid var(--bg-border); }
    .db-pill {
      display: flex; align-items: center; gap: 10px; padding: 9px 10px;
      border-radius: 12px; background: rgb(var(--brand-50)); border: 1px solid var(--bg-border);
      font-size: 0.74rem;
      strong { display: block; color: var(--text-primary); }
      small { color: var(--text-secondary); }
    }
    .dot { width: 9px; height: 9px; border-radius: 50%; background: #f59e0b; &.online { background: #10b981; } }
    .main-col { display: flex; flex-direction: column; min-width: 0; }
    .topbar {
      min-height: 60px; background: #ffffff; border-bottom: 1px solid var(--bg-border);
      padding: 8px 20px; display: flex; align-items: center; justify-content: space-between;
      gap: 12px; position: sticky; top: 0; z-index: 40; flex-wrap: wrap;
    }
    .topbar-left, .topbar-right { display: flex; align-items: center; gap: 10px; }
    .branch-tag { font-size: 0.8rem; color: var(--text-secondary); font-weight: 500; }
    .top-tabs {
      display: flex; align-items: center; gap: 4px; padding: 4px;
      background: rgb(var(--brand-50)); border: 1px solid var(--bg-border); border-radius: 11px;
      a {
        padding: 5px 11px; border-radius: 8px; text-decoration: none;
        font-size: 0.78rem; font-weight: 600; color: var(--text-secondary);
        &.active { background: #ffffff; color: rgb(var(--brand-700)); box-shadow: 0 1px 3px rgba(109, 40, 217, 0.12); }
      }
    }
    .command-trigger {
      display: flex; align-items: center; gap: 8px; padding: 7px 12px; border-radius: 10px;
      border: 1px solid rgb(var(--brand-200)); background: rgb(var(--brand-50));
      color: rgb(var(--brand-700)); font-size: 0.8rem; font-weight: 600; cursor: pointer;
      kbd { font-size: 0.68rem; padding: 2px 5px; border-radius: 6px; background: #ffffff; border: 1px solid var(--bg-border); color: var(--text-secondary); }
      &:hover { background: rgb(var(--brand-100)); }
    }
    .content-area { padding: 22px; max-width: 1480px; width: 100%; margin: 0 auto; }
    .mobile-toggle { display: none; }
    @media (max-width: 1100px) { .top-tabs { display: none; } }
    @media (max-width: 960px) {
      .app-shell { grid-template-columns: 1fr; }
      .sidebar { position: fixed; left: -265px; z-index: 60; width: 252px; transition: left 0.22s var(--ease-ios); &.mobile-open { left: 0; } }
      .mobile-toggle { display: inline-flex; }
      .branch-tag { display: none; }
    }
  `],
})
export class AppComponent {
  readonly theme = inject(ThemeService);
  readonly api = inject(PosApiService);

  readonly commandOpen = signal(false);
  readonly mobileMenu = signal(false);

  @HostListener('window:keydown', ['$event'])
  onKeydown(event: KeyboardEvent): void {
    if ((event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
      event.preventDefault();
      this.commandOpen.update((v) => !v);
    }
  }
}
