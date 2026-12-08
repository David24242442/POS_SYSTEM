import { HttpInterceptorFn } from '@angular/common/http';

export const authInterceptor: HttpInterceptorFn = (req, next) => {
  const token = localStorage.getItem('zyra_token');
  const headers: Record<string, string> = {
    Accept: 'application/json',
  };

  // Only attach Bearer header for real backend Sanctum tokens (avoid 401s from offline/demo tokens)
  if (token && !token.startsWith('adom-session-') && !token.startsWith('demo-sanctum-')) {
    headers['Authorization'] = `Bearer ${token}`;
  }

  // Always attach active user identity headers so submissions carry exact Name, Designation & Shift
  try {
    const rawUser = localStorage.getItem('zyra_user');
    if (rawUser) {
      const user = JSON.parse(rawUser) as { id?: number; email?: string };
      if (user?.id) {
        headers['X-Adom-User-Id'] = String(user.id);
      }
      if (user?.email) {
        headers['X-Adom-User-Email'] = String(user.email);
      }
    }
  } catch {
    // Ignore malformed localStorage payload
  }

  return next(req.clone({ setHeaders: headers }));
};
