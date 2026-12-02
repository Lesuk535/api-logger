import { createContext, useContext } from "react";
import type { CurrentUser } from "./api";

export const CurrentUserContext = createContext<CurrentUser | null>(null);

export function useCurrentUser(): CurrentUser {
  const user = useContext(CurrentUserContext);
  if (user === null) {
    throw new Error("useCurrentUser() is only available under <RequireAuth>.");
  }

  return user;
}
