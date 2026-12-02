import { authMiddleware, session } from "@/features/auth";
import { api } from "@/lib/api";
import "@testing-library/jest-dom/vitest";
import { cleanup } from "@testing-library/react";
import { afterAll, afterEach, beforeAll } from "vitest";
import { server } from "./server";

api.use(authMiddleware);

beforeAll(() => server.listen({ onUnhandledFrame: "error" }));
afterEach(() => {
  cleanup();
  server.resetHandlers();
  session.end();
});
afterAll(() => server.close());
