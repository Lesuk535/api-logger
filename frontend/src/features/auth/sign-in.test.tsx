import { loginReturns, meFails, meReturnsUser, user } from "@/test/api";
import { renderApp } from "@/test/render-app";
import { server } from "@/test/server";
import { screen } from "@testing-library/react";
import userEvent from "@testing-library/user-event";
import { describe, expect, it } from "vitest";
import { session } from "./session";

async function signIn(email: string, password: string) {
  const ui = userEvent.setup();
  await ui.type(await screen.findByLabelText(/email/i), email);
  await ui.type(screen.getByLabelText(/^password/i), password);
  await ui.click(screen.getByRole("button", { name: "Sign In" }));
}

describe("sign in", () => {
  it("sends a guest to the sign-in page", async () => {
    renderApp("/");

    expect(
      await screen.findByRole("heading", { name: "Sign In" }),
    ).toBeInTheDocument();
  });

  it("signs in and shows who is signed in", async () => {
    server.use(loginReturns(200, { token: "jwt" }), meReturnsUser());
    renderApp("/signin");

    await signIn(user.email, "secret-password");

    expect(await screen.findByText(user.email)).toBeInTheDocument();
    expect(sessionStorage.getItem("api-logger.token")).toBe("jwt");
  });

  it("shows the server's message for wrong credentials", async () => {
    server.use(
      loginReturns(401, { status: 401, detail: "Invalid credentials." }),
    );
    renderApp("/signin");

    await signIn(user.email, "wrong-password");

    expect(await screen.findByRole("alert")).toHaveTextContent(
      "Invalid credentials.",
    );
    expect(session.token()).toBeNull();
  });

  it("shows the rate-limit message", async () => {
    server.use(
      loginReturns(
        429,
        {
          status: 429,
          detail: "Too many failed login attempts. Try again in 42 seconds.",
        },
        { "Retry-After": "42" },
      ),
    );
    renderApp("/signin");

    await signIn(user.email, "wrong-password");

    expect(await screen.findByRole("alert")).toHaveTextContent("42 seconds");
  });

  it("puts violations next to their fields", async () => {
    server.use(
      loginReturns(422, {
        status: 422,
        detail: "password: This value should not be blank.",
        violations: [
          {
            propertyPath: "password",
            message: "This value should not be blank.",
          },
        ],
      }),
    );
    renderApp("/signin");

    await signIn(user.email, " ");

    expect(
      await screen.findByText("This value should not be blank."),
    ).toBeInTheDocument();
    expect(screen.queryByText(/^password:/)).not.toBeInTheDocument();
  });

  it("restores the session from a stored token and signs out", async () => {
    session.start("jwt", true);
    server.use(meReturnsUser());
    renderApp("/");

    await userEvent.click(
      await screen.findByRole("button", { name: "Sign out" }),
    );

    expect(
      await screen.findByRole("heading", { name: "Sign In" }),
    ).toBeInTheDocument();
    expect(localStorage.getItem("api-logger.token")).toBeNull();
  });

  it("signs out when the API rejects the stored token", async () => {
    session.start("expired", true);
    server.use(meReturnsUser());
    renderApp("/");

    expect(
      await screen.findByRole("heading", { name: "Sign In" }),
    ).toBeInTheDocument();
    expect(session.token()).toBeNull();
  });

  it("keeps the session and offers a retry when the API is down", async () => {
    session.start("jwt", true);
    server.use(meFails(503));
    renderApp("/");

    const retry = await screen.findByRole("button", { name: "Try again" });
    expect(screen.getByText("Cannot reach the server")).toBeInTheDocument();
    expect(session.token()).toBe("jwt");

    server.use(meReturnsUser());
    await userEvent.click(retry);

    expect(await screen.findByText(user.email)).toBeInTheDocument();
  });
});
