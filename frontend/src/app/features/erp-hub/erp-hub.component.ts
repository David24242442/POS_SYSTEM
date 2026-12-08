import { Component, OnInit, computed, inject } from '@angular/core';
import { CommonModule } from '@angular/common';
import { RouterLink } from '@angular/router';
import { ApprovalService, AuthService, SyncService } from '../../core/services';
import { ERP_MODULES, ErpModuleDefinition } from '../../core/models';

@Component({
  selector: 'zyra-erp-hub',
  standalone: true,
  imports: [CommonModule, RouterLink],
  templateUrl: './erp-hub.component.html',
  styleUrl: './erp-hub.component.scss',
})
export class ErpHubComponent implements OnInit {
  readonly auth = inject(AuthService);
  readonly approvals = inject(ApprovalService);
  readonly sync = inject(SyncService);

  // Strictly show ONLY modules this user has accessibility rights for
  readonly allowedModules = computed<ErpModuleDefinition[]>(() =>
    ERP_MODULES.filter((mod) => this.auth.canAccessModule(mod.key))
  );

  ngOnInit(): void {
    if (this.auth.canAccessModule('approvals')) {
      this.approvals.getApprovals('pending').subscribe();
    }
    if (this.auth.canAccessModule('sync')) {
      this.sync.getStatus().subscribe();
    }
  }
}
