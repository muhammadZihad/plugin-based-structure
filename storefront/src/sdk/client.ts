export const API_BASE =
  (typeof process !== 'undefined' && process.env.NEXT_PUBLIC_API_BASE) || 'http://localhost:8000';

function getToken(): string | null {
  if (typeof window === 'undefined') return null;
  return window.localStorage.getItem('storefront.token');
}

export const apiClient = {
  async get<T = unknown>(path: string): Promise<T> {
    const r = await fetch(API_BASE + path, {
      headers: authHeaders(),
      cache: 'no-store',
    });
    return handle<T>(r);
  },
  async post<T = unknown>(path: string, body: unknown): Promise<T> {
    const r = await fetch(API_BASE + path, {
      method: 'POST',
      headers: { 'Content-Type': 'application/json', Accept: 'application/json', ...authHeaders() },
      body: JSON.stringify(body),
    });
    return handle<T>(r);
  },
  setToken(token: string) {
    if (typeof window !== 'undefined') window.localStorage.setItem('storefront.token', token);
  },
  clearToken() {
    if (typeof window !== 'undefined') window.localStorage.removeItem('storefront.token');
  },
};

function authHeaders(): Record<string, string> {
  const t = getToken();
  return t ? { Authorization: `Bearer ${t}` } : {};
}

async function handle<T>(r: Response): Promise<T> {
  const text = await r.text();
  const data = text ? JSON.parse(text) : ({} as T);
  if (!r.ok) {
    const err = (data as { message?: string }).message || `HTTP ${r.status}`;
    throw new Error(err);
  }
  return data as T;
}
