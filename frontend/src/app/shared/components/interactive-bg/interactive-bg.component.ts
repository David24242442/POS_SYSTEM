import {
  AfterViewInit,
  Component,
  ElementRef,
  Input,
  NgZone,
  OnDestroy,
  ViewChild,
  inject,
} from '@angular/core';
import { CommonModule } from '@angular/common';

interface Particle {
  x: number;
  y: number;
  vx: number;
  vy: number;
  r: number;
  color: string;
}

@Component({
  selector: 'adom-interactive-bg',
  standalone: true,
  imports: [CommonModule],
  templateUrl: './interactive-bg.component.html',
  styleUrl: './interactive-bg.component.scss',
})
export class InteractiveBgComponent implements AfterViewInit, OnDestroy {
  @ViewChild('bgCanvas', { static: true }) canvasRef!: ElementRef<HTMLCanvasElement>;
  @Input() intensity: 'auth' | 'subtle' = 'subtle';

  private readonly zone = inject(NgZone);
  private rafId = 0;
  private lastFrame = 0;
  private particles: Particle[] = [];
  private width = 0;
  private height = 0;
  private mouseX = -9999;
  private mouseY = -9999;
  private smoothX = -9999;
  private smoothY = -9999;

  private readonly palette = ['#0D2137', '#E9AB2D', '#157A75', '#C94B2A'];

  private readonly onMouseMove = (e: MouseEvent): void => {
    this.mouseX = e.clientX;
    this.mouseY = e.clientY;
  };

  private readonly onMouseLeave = (): void => {
    this.mouseX = -9999;
    this.mouseY = -9999;
  };

  private readonly onResize = (): void => {
    this.resizeCanvas();
  };

  ngAfterViewInit(): void {
    this.zone.runOutsideAngular(() => {
      this.resizeCanvas();
      this.seedParticles();
      window.addEventListener('mousemove', this.onMouseMove, { passive: true });
      window.addEventListener('mouseleave', this.onMouseLeave, { passive: true });
      window.addEventListener('resize', this.onResize, { passive: true });
      this.rafId = requestAnimationFrame(this.loop);
    });
  }

  ngOnDestroy(): void {
    cancelAnimationFrame(this.rafId);
    window.removeEventListener('mousemove', this.onMouseMove);
    window.removeEventListener('mouseleave', this.onMouseLeave);
    window.removeEventListener('resize', this.onResize);
  }

  private resizeCanvas(): void {
    const canvas = this.canvasRef.nativeElement;
    // Cap DPR at 1 for ultra-low GPU memory and crisp silky performance
    this.width = window.innerWidth;
    this.height = window.innerHeight;
    canvas.width = this.width;
    canvas.height = this.height;
  }

  private seedParticles(): void {
    const count = this.intensity === 'auth' ? 32 : 20;
    this.particles = Array.from({ length: count }, (_, i) => ({
      x: Math.random() * this.width,
      y: Math.random() * this.height,
      vx: (Math.random() - 0.5) * 0.4,
      vy: (Math.random() - 0.5) * 0.4,
      r: 2 + Math.random() * 2,
      color: this.palette[i % this.palette.length],
    }));
  }

  private loop = (now: number): void => {
    this.rafId = requestAnimationFrame(this.loop);
    // Pause when browser tab is hidden & throttle smoothly to ~30fps
    if (document.hidden || now - this.lastFrame < 33) return;
    this.lastFrame = now;

    const canvas = this.canvasRef.nativeElement;
    const ctx = canvas.getContext('2d');
    if (!ctx) return;

    ctx.clearRect(0, 0, this.width, this.height);

    if (this.mouseX > -1000) {
      if (this.smoothX < -1000) {
        this.smoothX = this.mouseX;
        this.smoothY = this.mouseY;
      } else {
        this.smoothX += (this.mouseX - this.smoothX) * 0.18;
        this.smoothY += (this.mouseY - this.smoothY) * 0.18;
      }

      const auraRadius = this.intensity === 'auth' ? 250 : 200;
      const grad = ctx.createRadialGradient(this.smoothX, this.smoothY, 0, this.smoothX, this.smoothY, auraRadius);
      if (this.intensity === 'auth') {
        grad.addColorStop(0, 'rgba(233, 171, 45, 0.20)');
        grad.addColorStop(0.5, 'rgba(21, 122, 117, 0.11)');
        grad.addColorStop(1, 'rgba(245, 247, 251, 0)');
      } else {
        grad.addColorStop(0, 'rgba(21, 122, 117, 0.10)');
        grad.addColorStop(0.55, 'rgba(233, 171, 45, 0.05)');
        grad.addColorStop(1, 'rgba(245, 247, 251, 0)');
      }
      ctx.fillStyle = grad;
      ctx.fillRect(this.smoothX - auraRadius, this.smoothY - auraRadius, auraRadius * 2, auraRadius * 2);
    }

    const linkDist = this.intensity === 'auth' ? 135 : 110;
    const cursorRadius = this.intensity === 'auth' ? 175 : 140;

    for (let i = 0; i < this.particles.length; i++) {
      const p = this.particles[i];
      p.x += p.vx;
      p.y += p.vy;

      if (p.x < 0 || p.x > this.width) p.vx *= -1;
      if (p.y < 0 || p.y > this.height) p.vy *= -1;

      if (this.smoothX > -1000) {
        const dx = this.smoothX - p.x;
        const dy = this.smoothY - p.y;
        const dist = Math.hypot(dx, dy);
        if (dist > 18 && dist < cursorRadius) {
          const pull = (1 - dist / cursorRadius) * 0.03;
          p.x += dx * pull;
          p.y += dy * pull;

          ctx.beginPath();
          ctx.moveTo(p.x, p.y);
          ctx.lineTo(this.smoothX, this.smoothY);
          ctx.strokeStyle = `rgba(21, 122, 117, ${(1 - dist / cursorRadius) * (this.intensity === 'auth' ? 0.25 : 0.14)})`;
          ctx.lineWidth = 1;
          ctx.stroke();
        }
      }

      for (let j = i + 1; j < this.particles.length; j++) {
        const q = this.particles[j];
        const dx = p.x - q.x;
        const dy = p.y - q.y;
        if (Math.abs(dx) > linkDist || Math.abs(dy) > linkDist) continue;
        const dist = Math.hypot(dx, dy);
        if (dist < linkDist) {
          ctx.beginPath();
          ctx.moveTo(p.x, p.y);
          ctx.lineTo(q.x, q.y);
          ctx.strokeStyle = `rgba(13, 33, 55, ${(1 - dist / linkDist) * (this.intensity === 'auth' ? 0.1 : 0.05)})`;
          ctx.lineWidth = 0.8;
          ctx.stroke();
        }
      }

      ctx.beginPath();
      ctx.arc(p.x, p.y, p.r, 0, Math.PI * 2);
      ctx.fillStyle = p.color;
      ctx.globalAlpha = this.intensity === 'auth' ? 0.4 : 0.2;
      ctx.fill();
      ctx.globalAlpha = 1;
    }
  };
}
