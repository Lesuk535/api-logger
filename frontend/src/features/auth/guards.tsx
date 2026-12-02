import { ErrorScreen } from "@/components/shared/error-screen";
import { FullPageSpinner } from "@/components/shared/full-page-spinner";
import { Navigate, Outlet, useLocation, type Location } from "react-router";
import { CurrentUserContext } from "./current-user";
import { useSession, type Session } from "./hooks";

function Pending({ auth }: { auth: Session }) {
  if (auth.status === "unavailable") {
    return (
      <ErrorScreen
        title="Cannot reach the server"
        message="Your session could not be checked. Make sure the API is running, then try again."
        actionLabel="Try again"
        onAction={auth.retry}
      />
    );
  }

  return <FullPageSpinner />;
}

export function RequireAuth() {
  const auth = useSession();
  const location = useLocation();

  if (auth.status === "guest") {
    return <Navigate to="/signin" replace state={{ from: location }} />;
  }
  if (auth.status !== "authenticated") {
    return <Pending auth={auth} />;
  }

  return (
    <CurrentUserContext value={auth.user}>
      <Outlet />
    </CurrentUserContext>
  );
}

export function GuestOnly() {
  const auth = useSession();
  const location = useLocation();

  if (auth.status === "authenticated") {
    const from = (location.state as { from?: Location } | null)?.from;

    return (
      <Navigate to={from ? `${from.pathname}${from.search}` : "/"} replace />
    );
  }
  if (auth.status !== "guest") {
    return <Pending auth={auth} />;
  }

  return <Outlet />;
}
