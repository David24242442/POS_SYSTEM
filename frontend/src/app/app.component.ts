import { Component, HostListener, inject, signal } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink, RouterLinkActive, RouterOutlet } from '@angular/router';
import { ApiHttpService, SyncService, ThemeService } from './core/services';
import { ZyraCommandDrawerComponent } from './shared/components/zyra-command-drawer/zyra-command-drawer.component';

@Component({
  selector: 'zyra-root',
  standalone: true,
  imports: [CommonModule, RouterOutlet, RouterLink, RouterLinkActive, ZyraCommandDrawerComponent],
  templateUrl: './app.component.html',
  styleUrl: './app.component.scss',
})
export class AppComponent {
  readonly theme = inject(ThemeService);
  readonly api = inject(ApiHttpService);
  readonly sync = inject(SyncService);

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
