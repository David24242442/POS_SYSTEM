import { Component, Input } from '@angular/core';
import { CommonModule } from '@angular/common';

@Component({
  selector: 'adom-splash-loader',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './splash-loader.component.html',
  styleUrl: './splash-loader.component.scss',
})
export class SplashLoaderComponent {
  @Input() visible = false;
  @Input() message = 'Loading workspace…';
}
