import { describe, expect, it, vi } from "vitest";
import { session } from "./session";

describe("session", () => {
  it("keeps a remembered token in localStorage", () => {
    session.start("jwt", true);

    expect(localStorage.getItem("api-logger.token")).toBe("jwt");
    expect(sessionStorage.getItem("api-logger.token")).toBeNull();
    expect(session.token()).toBe("jwt");
  });

  it("keeps a token for this tab only in sessionStorage", () => {
    session.start("jwt", false);

    expect(sessionStorage.getItem("api-logger.token")).toBe("jwt");
    expect(localStorage.getItem("api-logger.token")).toBeNull();
  });

  it("forgets the token everywhere and tells subscribers", () => {
    session.start("jwt", true);
    const listener = vi.fn();
    const unsubscribe = session.subscribe(listener);

    session.end();
    unsubscribe();

    expect(session.token()).toBeNull();
    expect(localStorage.getItem("api-logger.token")).toBeNull();
    expect(listener).toHaveBeenCalledTimes(1);
  });
});
