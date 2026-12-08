import { Component, Input } from '@angular/core';
import { CommonModule } from '@angular/common';

@Component({
  selector: 'adom-spinner',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './adom-spinner.component.html',
  styleUrl: './adom-spinner.component.scss',
})
export class AdomSpinnerComponent {
  @Input() size: 'sm' | 'md' | 'lg' = 'md';
  @Input() label = '';
  @Input() inline = false;
}
