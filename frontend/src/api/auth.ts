import { ensureCsrfToken } from '../auth/session';
import { parseJsonOrThrow, type ApiError } from './problems';

export interface BuyerSession {
  buyerId: string;
  email: string;
}

async function postAuth(path: string, body: object): Promise<BuyerSession> {
  const token = await ensureCsrfToken();
  const response = await fetch(path, {
    method: 'POST',
    credentials: 'include',
    headers: {
      Accept: 'application/json',
      'Content-Type': 'application/json',
      'X-CSRF-Token': token,
    },
    body: JSON.stringify(body),
  });
  return parseJsonOrThrow<BuyerSession>(response);
}

export function registerBuyer(email: string, password: string): Promise<BuyerSession> {
  return postAuth('/api/v1/auth/register', { email, password });
}

export function loginBuyer(email: string, password: string): Promise<BuyerSession> {
  return postAuth('/api/v1/auth/login', { email, password });
}

export async function logoutBuyer(): Promise<void> {
  const token = await ensureCsrfToken();
  const response = await fetch('/api/v1/auth/logout', {
    method: 'POST',
    credentials: 'include',
    headers: { 'X-CSRF-Token': token },
  });
  if (!response.ok && response.status !== 204) {
    await parseJsonOrThrow(response);
  }
}

export async function fetchBuyerSession(): Promise<BuyerSession | null> {
  const response = await fetch('/api/v1/auth/session', {
    credentials: 'include',
    headers: { Accept: 'application/json' },
  });
  if (response.status === 204) {
    return null;
  }
  return parseJsonOrThrow<BuyerSession>(response);
}

export async function requestPasswordReset(email: string): Promise<void> {
  const token = await ensureCsrfToken();
  const response = await fetch('/api/v1/auth/password-reset/request', {
    method: 'POST',
    credentials: 'include',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-Token': token,
    },
    body: JSON.stringify({ email }),
  });
  if (!response.ok && response.status !== 204) {
    await parseJsonOrThrow(response);
  }
}

export async function confirmPasswordReset(resetToken: string, password: string): Promise<void> {
  const token = await ensureCsrfToken();
  const response = await fetch('/api/v1/auth/password-reset/confirm', {
    method: 'POST',
    credentials: 'include',
    headers: {
      'Content-Type': 'application/json',
      'X-CSRF-Token': token,
    },
    body: JSON.stringify({ token: resetToken, password }),
  });
  if (!response.ok && response.status !== 204) {
    await parseJsonOrThrow(response);
  }
}

export type { ApiError };