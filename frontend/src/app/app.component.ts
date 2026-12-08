import { Component, HostListener, OnInit, computed, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { NavigationEnd, Router, RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { filter } from 'rxjs';
import { ApiHttpService, ApprovalService, AuthService, SyncService, ThemeService } from './core/services';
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
  readonly currentUrl = signal(this.router.url);
  readonly bootSplash = signal(true);

  readonly isAuthPage = computed(() => {
    const url = this.currentUrl();
    return url.startsWith('/login') || url.startsWith('/register');
  });

  readonly showSplash = computed(() => this.bootSplash() || this.auth.splashLoading());

  constructor() {
    this.router.events
      .pipe(filter((e): e is NavigationEnd => e instanceof NavigationEnd))
      .subscribe((e) => this.currentUrl.set(e.urlAfterRedirects));
  }

  ngOnInit(): void {
    setTimeout(() => this.bootSplash.set(false), 900);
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
