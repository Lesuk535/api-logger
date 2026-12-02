import { GuestOnly, RequireAuth, SignInPage } from "@/features/auth";
import { HomePage } from "@/features/home";
import AuthLayout from "@/layouts/auth-layout";
import { Navigate, Route, Routes } from "react-router";

export function AppRoutes() {
  return (
    <Routes>
      <Route element={<RequireAuth />}>
        <Route index element={<HomePage />} />
      </Route>

      <Route element={<GuestOnly />}>
        <Route element={<AuthLayout />}>
          <Route path="/signin" element={<SignInPage />} />
        </Route>
      </Route>

      <Route path="*" element={<Navigate to="/" replace />} />
    </Routes>
  );
}
