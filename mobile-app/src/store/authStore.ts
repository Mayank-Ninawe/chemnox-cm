import * as SecureStore from 'expo-secure-store';
import { Platform } from 'react-native';
import { create } from 'zustand';
import type { User } from '../types';

const TOKEN_KEY = 'chemnox.token';
const USER_KEY = 'chemnox.user';
const BASE_URL_KEY = 'chemnox.apiBaseUrl';
const DEFAULT_API_BASE_URL = process.env.EXPO_PUBLIC_API_BASE_URL || 'https://chemnox.in/new/public';

type LoginPayload = {
  token: string;
  user: User;
};

type AuthState = {
  token: string | null;
  user: User | null;
  apiBaseUrl: string;
  hydrated: boolean;
  hydrate: () => Promise<void>;
  signIn: (params: { email: string; password: string; apiBaseUrl: string }) => Promise<void>;
  signOut: () => Promise<void>;
};

function normalizeBaseUrl(value: string) {
  let normalized = (value || DEFAULT_API_BASE_URL).trim().replace(/\/$/, '');

  if (normalized.endsWith('/api/v1')) {
    normalized = normalized.slice(0, -'/api/v1'.length);
  }

  return normalized || DEFAULT_API_BASE_URL;
}

function apiUrl(baseUrl: string, path: string) {
  return `${normalizeBaseUrl(baseUrl)}/api/v1${path}`;
}

const storage = {
  async getItem(key: string) {
    if (Platform.OS === 'web') {
      return globalThis.localStorage?.getItem(key) ?? null;
    }

    return SecureStore.getItemAsync(key);
  },
  async setItem(key: string, value: string) {
    if (Platform.OS === 'web') {
      globalThis.localStorage?.setItem(key, value);
      return;
    }

    await SecureStore.setItemAsync(key, value);
  },
  async deleteItem(key: string) {
    if (Platform.OS === 'web') {
      globalThis.localStorage?.removeItem(key);
      return;
    }

    await SecureStore.deleteItemAsync(key);
  },
};

export const useAuthStore = create<AuthState>((set, get) => ({
  token: null,
  user: null,
  apiBaseUrl: DEFAULT_API_BASE_URL,
  hydrated: false,
  hydrate: async () => {
    try {
      const [token, userJson, storedBaseUrl] = await Promise.all([
        storage.getItem(TOKEN_KEY),
        storage.getItem(USER_KEY),
        storage.getItem(BASE_URL_KEY),
      ]);

      set({
        token,
        user: userJson ? JSON.parse(userJson) as User : null,
        apiBaseUrl: normalizeBaseUrl(storedBaseUrl ?? DEFAULT_API_BASE_URL),
        hydrated: true,
      });
    } catch {
      set({ token: null, user: null, apiBaseUrl: DEFAULT_API_BASE_URL, hydrated: true });
    }
  },
  signIn: async ({ email, password, apiBaseUrl }) => {
    const normalizedBaseUrl = normalizeBaseUrl(apiBaseUrl);
    const loginUrl = apiUrl(normalizedBaseUrl, '/auth/login');
    const body = new URLSearchParams({ email, password });

    let response: Response;

    try {
      response = await fetch(loginUrl, {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          'Content-Type': 'application/x-www-form-urlencoded;charset=UTF-8',
        },
        body: body.toString(),
      });
    } catch (error) {
      throw new Error(`Could not reach API: ${loginUrl}`);
    }

    const contentType = response.headers.get('content-type') ?? '';
    const payload = contentType.includes('application/json')
      ? await response.json()
      : { message: await response.text() };

    if (!response.ok) {
      throw new Error(payload?.message ?? `Login failed at ${loginUrl}`);
    }

    const login = payload as LoginPayload;
    await Promise.all([
      storage.setItem(TOKEN_KEY, login.token),
      storage.setItem(USER_KEY, JSON.stringify(login.user)),
      storage.setItem(BASE_URL_KEY, normalizedBaseUrl),
    ]);

    set({ token: login.token, user: login.user, apiBaseUrl: normalizedBaseUrl });
  },
  signOut: async () => {
    const token = get().token;
    const apiBaseUrl = get().apiBaseUrl;

    if (token) {
      fetch(apiUrl(apiBaseUrl, '/auth/logout'), {
        method: 'POST',
        headers: {
          Accept: 'application/json',
          Authorization: `Bearer ${token}`,
        },
      }).catch(() => undefined);
    }

    await Promise.all([
      storage.deleteItem(TOKEN_KEY),
      storage.deleteItem(USER_KEY),
    ]);

    set({ token: null, user: null });
  },
}));


