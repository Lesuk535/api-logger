import type { Middleware } from "openapi-fetch";
import { useSyncExternalStore } from "react";

const KEY = "api-logger.token";
const listeners = new Set<() => void>();

function read(): string | null {
  return localStorage.getItem(KEY) ?? sessionStorage.getItem(KEY);
}

let current = read();

function update(token: string | null): void {
  if (token === current) {
    return;
  }
  current = token;
  listeners.forEach((listener) => listener());
}

export const session = {
  token(): string | null {
    return current;
  },
  start(token: string, remember: boolean): void {
    localStorage.removeItem(KEY);
    sessionStorage.removeItem(KEY);
    (remember ? localStorage : sessionStorage).setItem(KEY, token);
    update(token);
  },
  end(): void {
    localStorage.removeItem(KEY);
    sessionStorage.removeItem(KEY);
    update(null);
  },
  subscribe(listener: () => void): () => void {
    listeners.add(listener);

    return () => listeners.delete(listener);
  },
};

globalThis.addEventListener?.("storage", (event) => {
  if (event.key === KEY || event.key === null) {
    update(read());
  }
});

export function useToken(): string | null {
  return useSyncExternalStore(session.subscribe, session.token);
}

export const authMiddleware: Middleware = {
  onRequest({ request }) {
    const token = session.token();
    if (token !== null && !request.headers.has("Authorization")) {
      request.headers.set("Authorization", `Bearer ${token}`);
    }

    return request;
  },
  onResponse({ request, response }) {
    const token = session.token();
    if (
      response.status === 401 &&
      token !== null &&
      request.headers.get("Authorization") === `Bearer ${token}`
    ) {
      session.end();
    }

    return response;
  },
};
