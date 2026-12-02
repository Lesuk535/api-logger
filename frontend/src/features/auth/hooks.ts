import { ApiError } from "@/lib/api";
import { useMutation, useQuery, useQueryClient } from "@tanstack/react-query";
import { authKeys, fetchCurrentUser, login, type CurrentUser } from "./api";
import { session, useToken } from "./session";

export type Session =
  | { status: "loading" }
  | { status: "guest" }
  | { status: "authenticated"; user: CurrentUser }
  | { status: "unavailable"; retry: () => void };

const MAX_RETRIES = 2;

function isClientError(error: unknown): boolean {
  return error instanceof ApiError && error.status < 500;
}

export function useSession(): Session {
  const token = useToken();
  const currentUser = useQuery({
    queryKey: authKeys.currentUser(),
    queryFn: () => fetchCurrentUser(),
    enabled: token !== null,
    staleTime: Infinity,
    retry: (failures, error) => !isClientError(error) && failures < MAX_RETRIES,
  });

  if (token === null) {
    return { status: "guest" };
  }
  if (currentUser.data) {
    return { status: "authenticated", user: currentUser.data };
  }
  if (currentUser.isError) {
    return isClientError(currentUser.error)
      ? { status: "guest" }
      : { status: "unavailable", retry: () => void currentUser.refetch() };
  }

  return { status: "loading" };
}

export interface Credentials {
  email: string;
  password: string;
  remember: boolean;
}

export function useLogin() {
  const queryClient = useQueryClient();

  return useMutation({
    mutationFn: async ({ email, password, remember }: Credentials) => {
      const token = await login(email, password);
      const user = await fetchCurrentUser(token);

      return { token, user, remember };
    },
    onSuccess: ({ token, user, remember }) => {
      queryClient.setQueryData(authKeys.currentUser(), user);
      session.start(token, remember);
    },
  });
}

export function useLogout(): () => void {
  return () => session.end();
}
