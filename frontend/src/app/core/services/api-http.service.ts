import { Injectable, inject, signal } from '@angular/core';
import { HttpClient } from '@angular/common/http';
import { Observable, tap, timeout } from 'rxjs';
import { environment } from '../../../environments/environment';

@Injectable({ providedIn: 'root' })
export class ApiHttpService {
  readonly http = inject(HttpClient);
  readonly baseUrl = environment.apiUrl;
  readonly apiOnline = signal<boolean>(true);

  url(path: string): string {
    return `${this.baseUrl}${path.startsWith('/') ? path : '/' + path}`;
  }

  get<T>(path: string): Observable<T> {
    return this.http.get<T>(this.url(path)).pipe(
      timeout(4000),
      tap({
        next: () => this.apiOnline.set(true),
        error: () => this.apiOnline.set(false),
      })
    );
  }

  post<T>(path: string, body: unknown = {}): Observable<T> {
    return this.http.post<T>(this.url(path), body).pipe(
      timeout(8000),
      tap({
        next: () => this.apiOnline.set(true),
        error: () => this.apiOnline.set(false),
      })
    );
  }

  put<T>(path: string, body: unknown = {}): Observable<T> {
    return this.http.put<T>(this.url(path), body).pipe(
      timeout(5000),
      tap({
        next: () => this.apiOnline.set(true),
        error: () => this.apiOnline.set(false),
      })
    );
  }

  patch<T>(path: string, body: unknown = {}): Observable<T> {
    return this.http.patch<T>(this.url(path), body).pipe(
      timeout(5000),
      tap({
        next: () => this.apiOnline.set(true),
        error: () => this.apiOnline.set(false),
      })
    );
  }

  delete<T>(path: string): Observable<T> {
    return this.http.delete<T>(this.url(path)).pipe(
      timeout(5000),
      tap({
        next: () => this.apiOnline.set(true),
        error: () => this.apiOnline.set(false),
      })
    );
  }
}
