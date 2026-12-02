import {
  api,
  MediaType,
  resource,
  unwrap,
  type components,
  type Resource,
} from "@/lib/api";

export type CurrentUser = Resource<components["schemas"]["User"]>;

export const authKeys = {
  all: ["auth"] as const,
  currentUser: () => [...authKeys.all, "current-user"] as const,
};

export async function login(email: string, password: string): Promise<string> {
  const { token } = unwrap(
    await api.POST("/api/auth/login", {
      headers: { Accept: MediaType.Json },
      body: { email, password },
    }),
  );

  return token;
}

export async function fetchCurrentUser(token?: string): Promise<CurrentUser> {
  return resource(
    unwrap(
      await api.GET("/api/auth/me", {
        headers: token ? { Authorization: `Bearer ${token}` } : {},
      }),
    ),
  );
}
