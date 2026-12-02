import { authMiddleware } from "@/features/auth";
import { api } from "@/lib/api";
import { StrictMode } from "react";
import { createRoot } from "react-dom/client";
import { BrowserRouter } from "react-router";
import "../index.css";
import { AppProviders } from "./providers";
import { createQueryClient } from "./query-client";
import { AppRoutes } from "./routes";

api.use(authMiddleware);

createRoot(document.getElementById("root")!).render(
  <StrictMode>
    <BrowserRouter>
      <AppProviders queryClient={createQueryClient()}>
        <AppRoutes />
      </AppProviders>
    </BrowserRouter>
  </StrictMode>,
);
