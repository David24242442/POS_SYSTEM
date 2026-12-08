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
      <!-- Sidebar -->
      <aside class="sidebar" [class.mobile-open]="mobileMenu()">
        <div class="brand-lockup">
          <div class="brand-mark">Z</div>
          <div>
            <div class="brand-name">Zyra POS</div>
            <div class="brand-sub">MySQL ⇄ PostgreSQL</div>
          </div>
        </div>

        <nav class="nav-list">
          <div class="nav-section">Sell</div>
          <a routerLink="/dashboard" routerLinkActive="active" (click)="mobileMenu.set(false)">
            <span class="nav-icon">◫</span> Control Room
          </a>
          <a routerLink="/pos" routerLinkActive="active" (click)="mobileMenu.set(false)">
            <span class="nav-icon">▣</span> POS Terminal
          </a>
          <a routerLink="/floor" routerLinkActive="active" (click)="mobileMenu.set(false)">
            <span class="nav-icon">⊞</span> {{ theme.verticalMeta().floorLabel }}
          </a>

          <div class="nav-section">Manage</div>
          <a routerLink="/inventory" routerLinkActive="active" (click)="mobileMenu.set(false)">
            <span class="nav-icon">◧</span> Inventory &amp; Variants
          </a>
          <a routerLink="/customers" routerLinkActive="active" (click)="mobileMenu.set(false)">
            <span class="nav-icon">◎</span> Customers &amp; Khata
          </a>
          <a routerLink="/reports" routerLinkActive="active" (click)="mobileMenu.set(false)">
            <span class="nav-icon">▤</span> Reports &amp; Audit
          </a>

          <div class="nav-section">Infrastructure</div>
          <a routerLink="/sync" routerLinkActive="active" (click)="mobileMenu.set(false)">
            <span class="nav-icon">⇄</span> Sync Hub
            @if (api.pendingOutboxCount() > 0) {
              <span class="badge badge-warning" style="margin-left:auto;">{{ api.pendingOutboxCount() }}</span>
            }
          </a>
          <a routerLink="/settings" routerLinkActive="active" (click)="mobileMenu.set(false)">
            <span class="nav-icon">⚙</span> Settings &amp; Theme
          </a>
        </nav>

        <div class="sidebar-footer">
          <div class="db-pill">
            <span class="dot" [class.online]="api.apiOnline()"></span>
            <div>
              <strong>Client: MySQL 8</strong>
              <small>Central: PostgreSQL 16</small>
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

          <div class="topbar-right">
            <button class="command-trigger" (click)="commandOpen.set(true)">
              <span>⌘ Zyra Command</span>
              <kbd>Ctrl K</kbd>
            </button>
            <button class="btn btn-secondary btn-sm" (click)="theme.toggleDarkMode()" [title]="theme.darkMode() ? 'Switch to Light Mode' : 'Switch to Warm Dark Mode'">
              {{ theme.darkMode() ? '☀ Light' : '☾ Dark' }}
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
    .app-shell {
      display: grid;
      grid-template-columns: 248px 1fr;
      min-height: 100vh;
    }
    .sidebar {
      background: var(--bg-surface);
      border-right: 1px solid var(--bg-border);
      display: flex;
      flex-direction: column;
      padding: 18px 14px;
      position: sticky;
      top: 0;
      height: 100vh;
    }
    .brand-lockup {
      display: flex;
      align-items: center;
      gap: 12px;
      padding: 4px 8px 18px;
      border-bottom: 1px solid var(--bg-border);
      margin-bottom: 12px;
    }
    .brand-mark {
      width: 36px;
      height: 36px;
      border-radius: 11px;
      background: rgb(var(--brand-600));
      color: #fff;
      font-family: var(--font-heading);
      font-weight: 800;
      font-size: 1.15rem;
      display: grid;
      place-items: center;
    }
    .brand-name { font-family: var(--font-heading); font-weight: 700; font-size: 1rem; }
    .brand-sub { font-size: 0.7rem; color: var(--text-secondary); }
    .nav-list {
      flex: 1;
      display: flex;
      flex-direction: column;
      gap: 3px;
      overflow-y: auto;
    }
    .nav-section {
      font-size: 0.68rem;
      font-weight: 700;
      text-transform: uppercase;
      letter-spacing: 0.08em;
      color: var(--text-muted);
      padding: 12px 10px 4px;
    }
    .nav-list a {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 9px 12px;
      border-radius: 10px;
      color: var(--text-secondary);
      text-decoration: none;
      font-size: 0.875rem;
      font-weight: 500;
      transition: all 0.16s var(--ease-ios);
      &:hover {
        background: var(--bg-subtle);
        color: var(--text-primary);
      }
      &.active {
        background: rgba(var(--brand-500), 0.14);
        color: rgb(var(--brand-600));
        font-weight: 600;
      }
    }
    .nav-icon { font-size: 1rem; width: 18px; text-align: center; }
    .sidebar-footer {
      padding-top: 12px;
      border-top: 1px solid var(--bg-border);
    }
    .db-pill {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 10px;
      border-radius: 12px;
      background: var(--bg-base);
      font-size: 0.75rem;
      strong { display: block; color: var(--text-primary); }
      small { color: var(--text-secondary); }
    }
    .dot {
      width: 9px;
      height: 9px;
      border-radius: 50%;
      background: #f59e0b;
      &.online { background: #10b981; }
    }
    .main-col {
      display: flex;
      flex-direction: column;
      min-width: 0;
    }
    .topbar {
      height: 62px;
      background: var(--bg-surface);
      border-bottom: 1px solid var(--bg-border);
      padding: 0 24px;
      display: flex;
      align-items: center;
      justify-content: space-between;
      gap: 12px;
      position: sticky;
      top: 0;
      z-index: 40;
    }
    .topbar-left, .topbar-right {
      display: flex;
      align-items: center;
      gap: 10px;
    }
    .branch-tag { font-size: 0.82rem; color: var(--text-secondary); font-weight: 500; }
    .command-trigger {
      display: flex;
      align-items: center;
      gap: 10px;
      padding: 7px 12px;
      border-radius: 10px;
      border: 1px solid var(--bg-border);
      background: var(--bg-base);
      color: var(--text-primary);
      font-size: 0.82rem;
      font-weight: 600;
      cursor: pointer;
      kbd {
        font-size: 0.7rem;
        padding: 2px 6px;
        border-radius: 6px;
        background: var(--bg-surface);
        border: 1px solid var(--bg-border);
        color: var(--text-secondary);
      }
      &:hover { border-color: rgb(var(--brand-500)); }
    }
    .content-area {
      padding: 24px;
      max-width: 1480px;
      width: 100%;
      margin: 0 auto;
    }
    .mobile-toggle { display: none; }
    @media (max-width: 960px) {
      .app-shell { grid-template-columns: 1fr; }
      .sidebar {
        position: fixed;
        left: -260px;
        z-index: 60;
        width: 248px;
        transition: left 0.22s var(--ease-ios);
        &.mobile-open { left: 0; }
      }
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
