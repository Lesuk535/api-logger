import { Button } from "@/components/ui/button";
import { useCurrentUser, useLogout } from "@/features/auth";

export default function HomePage() {
  const user = useCurrentUser();
  const logout = useLogout();

  return (
    <div className="flex min-h-screen items-center justify-center p-6 dark:bg-gray-900">
      <title>APILogger</title>
      <div className="w-full max-w-md rounded-2xl border border-gray-200 bg-white p-6 dark:border-gray-800 dark:bg-white/3">
        <p className="mb-1 text-sm text-gray-500 dark:text-gray-400">
          Signed in as
        </p>
        <p className="mb-6 text-title-sm font-semibold text-gray-800 dark:text-white/90">
          {user.email}
        </p>
        <Button variant="outline" onClick={logout}>
          Sign out
        </Button>
      </div>
    </div>
  );
}
