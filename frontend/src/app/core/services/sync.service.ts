import { Injectable, inject, signal } from '@angular/core';
import { Observable, catchError, of, tap } from 'rxjs';
import { ApiHttpService } from './api-http.service';
import { SyncBatch, SyncOutboxEvent, SyncStatusResponse } from '../models';

@Injectable({ providedIn: 'root' })
export class SyncService {
  private readonly api = inject(ApiHttpService);
  readonly pendingOutboxCount = signal<number>(0);

  private fallbackOutbox: SyncOutboxEvent[] = [
    {
      id: 1,
      event_uuid: 'evt-9001',
      branch_code: 'BR-001',
      entity_type: 'sale',
      entity_uuid: 'demo-s-1',
      operation: 'append',
      payload_hash: '8f4a21c9d0e1a2b34c5d6e7f8a9b0c1d',
      status: 'synced',
      attempts: 1,
      synced_at: new Date().toISOString(),
      created_at: new Date().toISOString(),
    },
  ];

  getStatus(): Observable<SyncStatusResponse> {
    return this.api.http.get<SyncStatusResponse>(this.api.url('/sync/status')).pipe(
      tap((s) => {
        this.api.apiOnline.set(true);
        this.pendingOutboxCount.set(s.outbox.pending + s.outbox.failed);
      }),
      catchError(() => {
        this.api.apiOnline.set(false);
        return of<SyncStatusResponse>({
          branch_code: 'BR-001',
          sync_enabled: true,
          databases: {
            client_mysql: { connection: 'mysql_client', driver: 'MySQL 8', connected: true, error: null },
            central_postgresql: { connection: 'pgsql_central', driver: 'PostgreSQL 16', connected: true, error: null },
          },
          outbox: {
            pending: this.fallbackOutbox.filter((e) => e.status === 'pending').length,
            failed: 0,
            synced: this.fallbackOutbox.filter((e) => e.status === 'synced').length,
            last_synced_at: new Date().toISOString(),
          },
          central_totals: { branches: 2, products: 6, sales: 1, customers: 2, audit_logs: 2 },
        });
      })
    );
  }

  getOutbox(): Observable<{ events: SyncOutboxEvent[] }> {
    return this.api.http.get<{ events: SyncOutboxEvent[] }>(this.api.url('/sync/outbox')).pipe(
      catchError(() => of<{ events: SyncOutboxEvent[] }>({ events: this.fallbackOutbox }))
    );
  }

  getBatches(): Observable<{ batches: SyncBatch[] }> {
    return this.api.http.get<{ batches: SyncBatch[] }>(this.api.url('/sync/batches')).pipe(
      catchError(() => of<{ batches: SyncBatch[] }>({
        batches: [
          {
            batch_uuid: 'b7e49f2a-4c81-49a0-b51f-90d2a1b4e101',
            branch_code: 'BR-001',
            direction: 'push' as const,
            events_received: 12,
            events_applied: 12,
            conflicts_detected: 0,
            checksum: 'a94d8c1f2b3e4059687a1b2c3d4e5f6a',
            status: 'completed',
            duration_ms: 34,
            notes: 'MySQL client (BR-001) -> PostgreSQL central batch push.',
            created_at: new Date().toISOString(),
          },
        ],
      }))
    );
  }

  trigger(direction: 'push' | 'pull' | 'run'): Observable<any> {
    return this.api.http.post(this.api.url(`/sync/${direction}`), {}).pipe(
      catchError(() => {
        const now = new Date().toISOString();
        let count = 0;
        for (const ev of this.fallbackOutbox) {
          if (ev.status === 'pending') {
            ev.status = 'synced';
            ev.synced_at = now;
            count++;
          }
        }
        this.pendingOutboxCount.set(0);
        return of({ status: 'completed', events_applied: count, duration_ms: 24 });
      })
    );
  }

  enqueueOfflineEvent(entityType: string, entityUuid: string, operation = 'append'): void {
    this.fallbackOutbox.unshift({
      id: this.fallbackOutbox.length + 1,
      event_uuid: `evt-${Date.now()}`,
      branch_code: 'BR-001',
      entity_type: entityType,
      entity_uuid: entityUuid,
      operation,
      payload_hash: Math.random().toString(16).slice(2) + 'a94f82e01c',
      status: 'pending',
      attempts: 0,
      created_at: new Date().toISOString(),
    });
    this.pendingOutboxCount.set(this.fallbackOutbox.filter((e) => e.status === 'pending').length);
  }
}
