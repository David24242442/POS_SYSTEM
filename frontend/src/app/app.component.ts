import { Component, HostListener, OnInit, computed, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import {
  NavigationCancel,
  NavigationEnd,
  NavigationError,
  NavigationStart,
  Router,
  RouterLink,
  RouterLinkActive,
  RouterOutlet,
} from '@angular/router';
import { ApiHttpService, ApprovalService, AuthService, SyncService, ThemeService } from './core/services';
import { resolveModuleByUrl } from './core/models';
import { ZyraCommandDrawerComponent } from './shared/components/zyra-command-drawer/zyra-command-drawer.component';
import { InteractiveBgComponent } from './shared/components/interactive-bg/interactive-bg.component';
import { SplashLoaderComponent } from './shared/components/splash-loader/splash-loader.component';

@Component({
  selector: 'zyra-root',
  standalone: true,
  imports: [
    CommonModule,
    RouterOutlet,
    RouterLink,
    RouterLinkActive,
    ZyraCommandDrawerComponent,
    InteractiveBgComponent,
    SplashLoaderComponent,
  ],
  templateUrl: './app.component.html',
  styleUrl: './app.component.scss',
})
export class AppComponent implements OnInit {
  readonly theme = inject(ThemeService);
  readonly api = inject(ApiHttpService);
  readonly sync = inject(SyncService);
  readonly auth = inject(AuthService);
  readonly approvals = inject(ApprovalService);
  private readonly router = inject(Router);

  readonly commandOpen = signal(false);
  readonly mobileMenu = signal(false);
  readonly sidebarCollapsed = signal(localStorage.getItem('adom_sidebar_collapsed') === '1');
  readonly currentUrl = signal(this.router.url);
  readonly bootSplash = signal(true);
  readonly routeLoading = signal(false);

  private routeLoaderTimer: ReturnType<typeof setTimeout> | null = null;

  readonly isAuthPage = computed(() => {
    const url = this.currentUrl();
    return url.startsWith('/login') || url.startsWith('/register');
  });

  readonly isErpHome = computed(() => {
    const clean = this.currentUrl().split('?')[0].split('#')[0];
    return clean === '/' || clean === '' || clean === '/erp';
  });

  readonly activeModule = computed(() => resolveModuleByUrl(this.currentUrl()));

  readonly showSplash = computed(
    () => this.bootSplash() || this.auth.splashLoading() || this.routeLoading()
  );

  constructor() {
    this.router.events.subscribe((e) => {
      if (e instanceof NavigationStart) {
        if (this.routeLoaderTimer) clearTimeout(this.routeLoaderTimer);
        // Only show page loader if navigation actually takes > 140ms (zero lag for instant tab switches)
        this.routeLoaderTimer = setTimeout(() => this.routeLoading.set(true), 140);
      } else if (e instanceof NavigationEnd) {
        if (this.routeLoaderTimer) clearTimeout(this.routeLoaderTimer);
        this.currentUrl.set(e.urlAfterRedirects);
        this.routeLoading.set(false);
      } else if (e instanceof NavigationCancel || e instanceof NavigationError) {
        if (this.routeLoaderTimer) clearTimeout(this.routeLoaderTimer);
        this.routeLoading.set(false);
      }
    });
  }

  ngOnInit(): void {
    setTimeout(() => this.bootSplash.set(false), 550);
  }

  toggleSidebarCollapse(): void {
    this.sidebarCollapsed.update((v) => {
      const next = !v;
      localStorage.setItem('adom_sidebar_collapsed', next ? '1' : '0');
      return next;
    });
  }

  @HostListener('window:keydown', ['$event'])
  onKeydown(event: KeyboardEvent): void {
    if (!this.isAuthPage() && (event.ctrlKey || event.metaKey) && event.key.toLowerCase() === 'k') {
      event.preventDefault();
      this.commandOpen.update((v) => !v);
    }
  }

  signOut(): void {
    this.auth.logout();
    this.router.navigateByUrl('/login');
  }
}
